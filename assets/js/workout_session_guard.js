(() => {
    const root = document.getElementById("workout-session-app");
    if (!root) return;

    const sessionId = Number(root.dataset.sessionId);
    const dbUpdatedAt = Number(root.dataset.dbUpdatedAt || 0);
    const csrfToken = root.dataset.csrfToken || "";
    const syncUrl = root.dataset.syncUrl || "/api/workout/session/sync";
    const storageKey = `pk_workout_draft_${sessionId}`;
    const lastActiveKey = "pk_last_active_workout_session";

    let isFinishing = false;

    function readDraft() {
        try {
            const raw = localStorage.getItem(storageKey);
            return raw ? JSON.parse(raw) : null;
        } catch (_) {
            return null;
        }
    }

    function writeDraft(state) {
        try {
            localStorage.setItem(storageKey, JSON.stringify(state));
        } catch (_) {}
    }

    function cleanupStaleDrafts() {
        try {
            const prefix = "pk_workout_draft_";
            const keysToRemove = [];

            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (key && key.startsWith(prefix) && key !== storageKey) {
                    keysToRemove.push(key);
                }
            }

            keysToRemove.forEach((key) => localStorage.removeItem(key));
        } catch (_) {}
    }

    function buildPayload(sets, restEndsAt = null) {
        return {
            sessionId,
            updatedAt: Date.now(),
            restEndsAt,
            sets,
        };
    }

    // Zapamiętaj bieżącą sesję i usuń stare szkice z poprzednich treningów
    if (sessionId > 0) {
        try {
            localStorage.setItem(lastActiveKey, String(sessionId));
        } catch (_) {}
        cleanupStaleDrafts();
    }

    // 1. Scalanie przy wejściu: jeśli szkic w localStorage jest nowszy niż DB, podmień i wyślij sync
    const draft = readDraft();
    if (draft && Number(draft.updatedAt || 0) > dbUpdatedAt) {
        window.dispatchEvent(
            new CustomEvent("pk:restore-draft", { detail: draft }),
        );
        syncNow(draft, false);
    }

    // 2. Zapis lokalny wywoływany przez Twój kod przy każdej zmianie serii/timera
    window.pkSaveWorkoutDraft = (sets, restEndsAt = null) => {
        const payload = buildPayload(sets, restEndsAt);
        writeDraft(payload);
        return payload;
    };

    // 3. Czyszczenie po potwierdzonym zakończeniu treningu
    window.pkClearWorkoutDraft = () => {
        isFinishing = true;
        try {
            localStorage.removeItem(storageKey);
            if (localStorage.getItem(lastActiveKey) === String(sessionId)) {
                localStorage.removeItem(lastActiveKey);
            }
            cleanupStaleDrafts();
        } catch (_) {}
    };

    function syncNow(payload, useKeepalive = false) {
        if (!payload || isFinishing || !navigator.onLine) return;

        fetch(syncUrl, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify(payload),
            credentials: "same-origin",
            keepalive: useKeepalive,
        })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (data && data.ok && data.serverUpdatedAt) {
                    const current = readDraft();
                    if (current) {
                        current.lastSyncedAt = data.serverUpdatedAt;
                        writeDraft(current);
                    }
                }
            })
            .catch(() => {});
    }

    // 4. Awaryjny zrzut przy schowaniu karty lub zamknięciu telefonu
    function emergencyFlush() {
        if (isFinishing) return;
        const current = readDraft();
        if (current) {
            syncNow(current, true);
        }
    }

    document.addEventListener("visibilitychange", () => {
        if (document.visibilityState === "hidden") {
            emergencyFlush();
        }
    });

    window.addEventListener("pagehide", emergencyFlush);
})();
