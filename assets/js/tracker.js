// assets/js/tracker.js

let timerRunning = false;
let currentExIndex = 0;
let restInterval = null;
let globalTimerInterval = null;
let workoutStartTimestamp = 0;
let currentRestSeconds = 0;
let maxRestSeconds = 0;
let restEndTimestamp = 0;
const circumference = 552.92;
let isIntentionalExit = false;
let isMobileRestMinimized = false;
let wakeLockSentinel = null;

const KG_TO_LBS = 2.2046226218;
const LBS_TO_KG = 0.45359237;
const PUSHUP_BODYWEIGHT_RATIO = 0.65;

function getServerStartedAtMs() {
    const mainEl = document.getElementById("workout-session-app");
    if (!mainEl) return 0;
    const raw = Number(mainEl.dataset.startedAt || 0);
    return Number.isFinite(raw) && raw > 0 ? raw : 0;
}

function collectSetsDraft() {
    return Array.from(document.querySelectorAll(".set-row")).map((row) => {
        const setId = Number(row.getAttribute("data-set-id") || 0);
        const isCompleted = row.classList.contains("bg-surface-container-low");
        const weightInput = document.getElementById("weight-" + setId);
        const repsInput = document.getElementById("reps-" + setId);
        const completedWeightEl = row.querySelector(
            ".completed-weight-display",
        );
        const completedRepsEl = !isCompleted
            ? null
            : row.querySelector("div:nth-child(3) > div");

        const weight = isCompleted
            ? parseFloat(
                  completedWeightEl?.getAttribute("data-weight-kg") || "0",
              ) || 0
            : getWeightInKg(weightInput);
        const reps = isCompleted
            ? parseInt(completedRepsEl?.textContent || "0", 10) || 0
            : parseInt(repsInput?.value || "0", 10) || 0;

        return { setId, isCompleted, weight, reps };
    });
}

function persistWorkoutDraft() {
    if (typeof window.pkSaveWorkoutDraft !== "function") return;
    const restEndsAt = restEndTimestamp > Date.now() ? restEndTimestamp : null;
    const startMs =
        workoutStartTimestamp || getServerStartedAtMs() || Date.now();
    window.pkSaveWorkoutDraft(collectSetsDraft(), restEndsAt, startMs);
}

/**
 * Zwraca masę ciała użytkownika (w KG) z atrybutu data-user-weight na <main>,
 * lub null, jeśli nie jest ustawiona.
 */
function getUserBodyWeightKg() {
    const mainEl = document.querySelector("main[data-user-weight]");
    if (!mainEl) return null;
    const raw = parseFloat(
        String(mainEl.getAttribute("data-user-weight") || "").replace(",", "."),
    );
    return Number.isFinite(raw) && raw > 0 ? raw : null;
}

/**
 * Zwraca tryb obciążenia dla danego bloku ćwiczenia.
 */
function getBlockLoadType(block) {
    if (!block) return "standard";
    return block.getAttribute("data-load-type") || "standard";
}

function isBodyweightLikeLoadType(loadType) {
    return loadType === "bodyweight" || loadType === "pushup";
}

/**
 * Wpisuje domyślne 0 dla trybów bodyweight/pushup, jeśli input ciężaru jest pusty.
 */
function ensureBodyweightZeroDefaults() {
    document.querySelectorAll(".exercise-block").forEach((block) => {
        const loadType = getBlockLoadType(block);
        if (!isBodyweightLikeLoadType(loadType)) return;

        block.querySelectorAll(".weight-input").forEach((input) => {
            if (input.disabled) return;
            if (String(input.value || "").trim() === "") {
                input.value = "0";
                input.setAttribute("data-weight-kg", "0");
            }
        });
    });
}

/**
 * Przelicza ciężar wpisany (w KG) na ciężar efektywny do tonażu / objętości.
 */
function calculateEffectiveWeightKg(
    loadType,
    weightKg,
    userBodyWeightKg = null,
) {
    const safeWeight = Number.isFinite(weightKg) ? Math.max(0, weightKg) : 0;

    switch (loadType) {
        case "assisted":
            if (!userBodyWeightKg || userBodyWeightKg <= 0) {
                return 0;
            }
            return Math.max(0, userBodyWeightKg - safeWeight);
        case "bodyweight":
            return safeWeight > 0 ? safeWeight : 0;
        case "pushup":
            if (userBodyWeightKg && userBodyWeightKg > 0) {
                return (
                    Math.round(
                        (userBodyWeightKg * PUSHUP_BODYWEIGHT_RATIO +
                            safeWeight) *
                            10,
                    ) / 10
                );
            }
            return safeWeight > 0 ? safeWeight : 0;
        case "dumbbell_pair":
        case "unilateral":
            return safeWeight * 2;
        default:
            return safeWeight;
    }
}

async function requestScreenWakeLock() {
    if (!("wakeLock" in navigator) || document.hidden) {
        return;
    }

    try {
        if (wakeLockSentinel && !wakeLockSentinel.released) {
            return;
        }
        wakeLockSentinel = await navigator.wakeLock.request("screen");
        wakeLockSentinel.addEventListener("release", () => {
            wakeLockSentinel = null;
        });
    } catch (e) {}
}

async function releaseScreenWakeLock() {
    if (wakeLockSentinel && !wakeLockSentinel.released) {
        try {
            await wakeLockSentinel.release();
        } catch (e) {}
    }
    wakeLockSentinel = null;
}

function formatWeightDisplay(val) {
    const rounded = Math.round(val * 100) / 100;
    return Number.isInteger(rounded) ? String(rounded) : String(rounded);
}

function formatLbsDisplay(lbsVal, step = 1) {
    if (!Number.isFinite(lbsVal) || lbsVal <= 0) return "0";
    const rounded = Math.round(lbsVal / step) * step;
    return Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(1);
}

function formatWeightForUnit(weightKg, unit) {
    if (!Number.isFinite(weightKg) || weightKg < 0) return "";
    if (weightKg === 0) return "0";
    if (unit === "lbs") {
        return formatLbsDisplay(weightKg * KG_TO_LBS, 1);
    }
    return formatWeightDisplay(weightKg);
}

function getWeightInKg(inputEl) {
    if (!inputEl) return 0;
    const raw = parseFloat(String(inputEl.value || "").replace(",", "."));
    if (!Number.isFinite(raw) || raw < 0) return 0;

    const block = inputEl.closest(".exercise-block");
    const unit = block ? block.getAttribute("data-unit") || "kg" : "kg";
    const kg = unit === "lbs" ? raw * LBS_TO_KG : raw;
    return Math.round(kg * 100) / 100;
}

function formatRemainingTime(totalSeconds) {
    const safeSec = Math.max(0, Math.round(totalSeconds));
    const mins = Math.floor(safeSec / 60);
    const secs = safeSec % 60;
    return `${String(mins).padStart(2, "0")}:${String(secs).padStart(2, "0")}`;
}

function updateExerciseRemainingTime() {
    const targetEl = document.getElementById("exerciseRemainingTime");
    if (!targetEl) return;

    const blocks = Array.from(
        document.querySelectorAll("#exercisesContainer .exercise-block"),
    );

    if (blocks.length === 0) {
        targetEl.textContent = "~00:00";
        return;
    }

    let remainingTotalSeconds = 0;
    let totalRemainingSets = 0;
    let unfinishedBlocksCount = 0;

    blocks.forEach((block) => {
        const restSeconds =
            parseInt(block.getAttribute("data-rest-time") || "90", 10) || 90;
        const setRows = Array.from(block.querySelectorAll(".set-row"));
        const remainingRows = setRows.filter(
            (row) => !row.classList.contains("bg-surface-container-low"),
        );

        if (remainingRows.length === 0) {
            return;
        }

        unfinishedBlocksCount++;
        totalRemainingSets += remainingRows.length;

        let blockWorkSeconds = 0;
        remainingRows.forEach((row) => {
            const repsInput = row.querySelector('input[id^="reps-"]');
            const rawReps = repsInput
                ? parseInt(
                      repsInput.value ||
                          row.getAttribute("data-target-reps") ||
                          "10",
                      10,
                  )
                : parseInt(row.getAttribute("data-target-reps") || "10", 10);
            const safeReps =
                Number.isFinite(rawReps) && rawReps > 0 ? rawReps : 10;
            blockWorkSeconds += safeReps * 4;
        });

        const restsInBlock =
            Math.max(0, remainingRows.length - 1) * restSeconds;
        remainingTotalSeconds += blockWorkSeconds + restsInBlock;
    });

    if (totalRemainingSets === 0) {
        targetEl.textContent = "UKOŃCZONO";
        return;
    }

    const transitionsSeconds = Math.max(0, unfinishedBlocksCount - 1) * 60;
    remainingTotalSeconds += transitionsSeconds;

    targetEl.textContent = `~${formatRemainingTime(remainingTotalSeconds)} DO KOŃCA`;
}

async function lockPortraitOrientation() {
    if (window.innerWidth >= 1024) return;
    try {
        const docEl = document.documentElement;
        if (!document.fullscreenElement && docEl.requestFullscreen) {
            await docEl.requestFullscreen({ navigationUI: "hide" });
        }
    } catch (e) {}

    try {
        if (
            typeof screen !== "undefined" &&
            screen.orientation &&
            typeof screen.orientation.lock === "function"
        ) {
            await screen.orientation.lock("portrait");
        }
    } catch (e) {}
}

function resolveDumbbellStepKg(currentWeightKg, system = "us_2_5kg") {
    const isEu = system === "eu_2kg";
    return isEu ? 2.0 : 2.5;
}

function getEffectiveStepKg(block, currentWeightKg = 0) {
    if (!block) return 2.5;

    const hasCustomStep = block.getAttribute("data-has-custom-step") === "1";
    const savedStep = parseFloat(
        block.getAttribute("data-increment-step") || "0",
    );

    if (hasCustomStep && Number.isFinite(savedStep) && savedStep > 0) {
        return savedStep;
    }

    const eqType = block.getAttribute("data-equipment-type") || "stack_heavy";

    if (eqType === "dumbbell") {
        const system = block.getAttribute("data-dumbbell-system") || "us_2_5kg";
        return resolveDumbbellStepKg(currentWeightKg, system);
    }

    if (eqType === "plate" || eqType === "cable") {
        return Number.isFinite(savedStep) && savedStep > 0 ? savedStep : 2.5;
    }

    if (eqType === "stack_small") {
        if (Number.isFinite(savedStep) && savedStep > 0 && savedStep !== 2.5) {
            return savedStep;
        }
        return currentWeightKg > 0 && currentWeightKg <= 20.0 ? 2.5 : 5.0;
    }

    return Number.isFinite(savedStep) && savedStep > 0 ? savedStep : 5.0;
}

function getStepInDisplayUnit(block, currentWeightKg = 0) {
    const unit = block ? block.getAttribute("data-unit") || "kg" : "kg";
    const hasCustomStep =
        block && block.getAttribute("data-has-custom-step") === "1";

    if (unit === "lbs" && !hasCustomStep) {
        const eqType = block
            ? block.getAttribute("data-equipment-type") || "stack_heavy"
            : "stack_heavy";
        if (eqType === "dumbbell" || eqType === "plate" || eqType === "cable") {
            return 5;
        }
        if (eqType === "stack_small") {
            const currentLbs = currentWeightKg * KG_TO_LBS;
            return currentLbs > 0 && currentLbs <= 45 ? 5 : 10;
        }
        return 10;
    }

    const stepKg = getEffectiveStepKg(block, currentWeightKg);
    return unit === "lbs"
        ? Math.max(1, Math.round(stepKg * KG_TO_LBS))
        : stepKg;
}

window.setExerciseUnit = function (btnEl, targetUnit) {
    const block = btnEl.closest(".exercise-block");
    if (!block) return;

    const currentUnit = block.getAttribute("data-unit") || "kg";
    if (currentUnit === targetUnit) return;

    block.setAttribute("data-unit", targetUnit);

    block.querySelectorAll("[data-unit-toggle]").forEach((btn) => {
        const isActive = btn.getAttribute("data-unit-toggle") === targetUnit;
        btn.classList.toggle("bg-primary-container", isActive);
        btn.classList.toggle("text-on-primary-container", isActive);
        btn.classList.toggle("font-black", isActive);
        btn.classList.toggle("text-outline", !isActive);
        btn.classList.toggle("font-bold", !isActive);
    });

    block.querySelectorAll(".weight-input").forEach((input) => {
        const storedKg = parseFloat(input.getAttribute("data-weight-kg") || "");
        if (Number.isFinite(storedKg) && storedKg >= 0 && input.value !== "") {
            input.value = formatWeightForUnit(storedKg, targetUnit);
        }
    });

    block.querySelectorAll(".completed-weight-display").forEach((el) => {
        const storedKg = parseFloat(el.getAttribute("data-weight-kg") || "");
        if (Number.isFinite(storedKg) && storedKg >= 0) {
            el.innerText = formatWeightForUnit(storedKg, targetUnit);
        }
    });
};

window.adjustWeightValue = function (inputId, direction) {
    const input = document.getElementById(inputId);
    if (!input || input.disabled) return;

    const block = input.closest(".exercise-block");
    const unit = block ? block.getAttribute("data-unit") || "kg" : "kg";
    const currentKg = getWeightInKg(input);
    const stepInCurrentUnit = getStepInDisplayUnit(block, currentKg);

    let currentDisplayVal =
        parseFloat(String(input.value || "").replace(",", ".")) || 0;
    let nextDisplayVal = Math.max(
        0,
        currentDisplayVal + direction * stepInCurrentUnit,
    );

    if (unit === "lbs") {
        nextDisplayVal = Math.round(nextDisplayVal);
        input.value = String(nextDisplayVal);
    } else {
        input.value = formatWeightDisplay(nextDisplayVal);
    }

    const nextKg = unit === "lbs" ? nextDisplayVal * LBS_TO_KG : nextDisplayVal;
    input.setAttribute(
        "data-weight-kg",
        String(Math.round(nextKg * 100) / 100),
    );

    if (block) {
        detectAndSyncIncrementStep(block);
    }
};

function detectAndSyncIncrementStep(block) {
    if (!block) return;

    const weightsKg = [];
    const rows = Array.from(block.querySelectorAll(".set-row"));

    rows.forEach((row) => {
        const completedEl = row.querySelector(".completed-weight-display");
        if (completedEl) {
            const kg = parseFloat(
                completedEl.getAttribute("data-weight-kg") || "",
            );
            if (Number.isFinite(kg) && kg > 0) {
                weightsKg.push(kg);
                return;
            }
        }

        const input = row.querySelector(".weight-input");
        if (input) {
            const kg = getWeightInKg(input);
            if (kg > 0) {
                input.setAttribute("data-weight-kg", String(kg));
                weightsKg.push(kg);
            }
        }
    });

    const uniqueOrdered = [];
    weightsKg.forEach((w) => {
        if (
            uniqueOrdered.length === 0 ||
            uniqueOrdered[uniqueOrdered.length - 1] !== w
        ) {
            uniqueOrdered.push(w);
        }
    });

    if (uniqueOrdered.length < 2) return;

    const prevW = uniqueOrdered[uniqueOrdered.length - 2];
    const lastW = uniqueOrdered[uniqueOrdered.length - 1];
    const diffKg = Math.round(Math.abs(lastW - prevW) * 100) / 100;

    if (diffKg <= 0 || diffKg > 100) return;

    const currentSavedStep = parseFloat(
        block.getAttribute("data-increment-step") || "0",
    );
    const alreadyCustom = block.getAttribute("data-has-custom-step") === "1";

    if (alreadyCustom && Math.abs(currentSavedStep - diffKg) < 0.01) return;

    block.setAttribute("data-increment-step", String(diffKg));
    block.setAttribute("data-has-custom-step", "1");

    const machineId = block.getAttribute("data-machine-id");
    if (!machineId) return;

    fetch(`/tracker/machine/${machineId}/increment-step`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ step_kg: diffKg }),
    }).catch(() => {});
}

function hideMobileCoachBox() {
    const mobileCoachBox = document.getElementById("mobileCoachBox");
    if (mobileCoachBox) {
        mobileCoachBox.classList.add("hidden");
    }
}

window.minimizeMobileRestOverlay = function () {
    isMobileRestMinimized = true;
    const mobileOverlay = document.getElementById("mobileRestOverlay");
    const miniBar = document.getElementById("mobileRestMiniBar");

    if (mobileOverlay) {
        mobileOverlay.classList.add("hidden");
        mobileOverlay.classList.remove("flex");
    }
    if (
        miniBar &&
        window.innerWidth < 1024 &&
        (currentRestSeconds > 0 || restEndTimestamp > Date.now())
    ) {
        miniBar.classList.remove("hidden");
    }
};

window.expandMobileRestOverlay = function () {
    isMobileRestMinimized = false;
    const mobileOverlay = document.getElementById("mobileRestOverlay");
    const miniBar = document.getElementById("mobileRestMiniBar");

    if (miniBar) {
        miniBar.classList.add("hidden");
    }
    if (
        mobileOverlay &&
        window.innerWidth < 1024 &&
        (currentRestSeconds > 0 || restEndTimestamp > Date.now())
    ) {
        mobileOverlay.classList.remove("hidden");
        mobileOverlay.classList.add("flex");
    }
};

function isBlockUnfinished(block) {
    if (!block) return false;
    const allSets = block.querySelectorAll(".set-row").length;
    if (allSets === 0) return false;
    const doneSets = block.querySelectorAll(
        ".set-row.bg-surface-container-low",
    ).length;
    return doneSets < allSets;
}

window.startWorkoutSession = function () {
    lockPortraitOrientation();
    requestScreenWakeLock();
    ensureBodyweightZeroDefaults();

    const overlay = document.getElementById("readyOverlay");
    if (overlay) {
        overlay.style.opacity = "0";
        setTimeout(() => {
            overlay.style.display = "none";
            if (!timerRunning) {
                timerRunning = true;
                startGlobalTimer();
            }
        }, 500);
    } else if (!timerRunning) {
        timerRunning = true;
        startGlobalTimer();
    }

    const blocks = Array.from(document.querySelectorAll(".exercise-block"));
    const firstUnfinished = blocks.findIndex(isBlockUnfinished);
    showExercise(firstUnfinished !== -1 ? firstUnfinished : 0);
};

window.navigateUnfinishedExercise = function (direction) {
    const blocks = Array.from(document.querySelectorAll(".exercise-block"));
    if (blocks.length === 0) return;

    const step = direction < 0 ? -1 : 1;
    let targetIndex = -1;

    for (let offset = 1; offset < blocks.length; offset++) {
        const candidateIdx = currentExIndex + step * offset;
        if (candidateIdx < 0 || candidateIdx >= blocks.length) {
            break;
        }
        if (isBlockUnfinished(blocks[candidateIdx])) {
            targetIndex = candidateIdx;
            break;
        }
    }

    if (targetIndex === -1) {
        window.showCustomAlert(
            "Brak kolejnych nieukończonych ćwiczeń w tym kierunku.",
        );
        return;
    }

    if (restEndTimestamp > Date.now() || currentRestSeconds > 0) {
        window.minimizeMobileRestOverlay();
        syncRestFromClock();
    }

    showExercise(targetIndex);
};

window.navigateExercise = function (direction) {
    window.navigateUnfinishedExercise(direction);
};

window.skipOccupiedMachine = function () {
    const blocks = document.querySelectorAll(".exercise-block");
    const currentBlock = blocks[currentExIndex];

    const isStarted =
        currentBlock.querySelectorAll(".set-row.opacity-50").length > 0;
    if (isStarted) {
        window.showCustomAlert(
            "Nie możesz pominąć ćwiczenia, które już zacząłeś realizować!",
        );
        return;
    }

    let nextUnstartedIndex = -1;

    for (let i = currentExIndex + 1; i < blocks.length; i++) {
        if (blocks[i].querySelectorAll(".set-row.opacity-50").length === 0) {
            nextUnstartedIndex = i;
            break;
        }
    }

    if (nextUnstartedIndex === -1) {
        for (let i = 0; i < currentExIndex; i++) {
            if (
                blocks[i].querySelectorAll(".set-row.opacity-50").length === 0
            ) {
                nextUnstartedIndex = i;
                break;
            }
        }
    }

    if (nextUnstartedIndex !== -1 && nextUnstartedIndex !== currentExIndex) {
        window.skipRestTime();
        currentBlock.style.opacity = "0";
        setTimeout(() => {
            currentBlock.style.opacity = "1";
            showExercise(nextUnstartedIndex);
        }, 300);
    } else {
        window.showCustomAlert(
            "To jedyne niezaczęte ćwiczenie, jakie pozostało.",
        );
    }
};

function normalizeMuscleName(name) {
    if (!name) return "";

    const normalized = name
        .trim()
        .toLowerCase()
        .replace(/\s*-\s*/g, "-")
        .replace(/[()]/g, "")
        .replace(/\s+/g, "-");

    const aliases = {
        "prosty-brzucha": "prosty-brzuch",
        "skośne-brzucha": "skośne-brzuch",
    };

    return aliases[normalized] ?? normalized;
}

function showExercise(index) {
    const blocks = Array.from(document.querySelectorAll(".exercise-block"));
    if (index < 0 || index >= blocks.length) return;
    currentExIndex = index;

    ensureBodyweightZeroDefaults();

    const activeBlockRestTime =
        blocks[index].getAttribute("data-rest-time") || 120;
    const targetDataEl = document.getElementById("targetRestTimeData");
    if (targetDataEl)
        targetDataEl.setAttribute("data-time", activeBlockRestTime);

    if (restEndTimestamp <= Date.now()) {
        maxRestSeconds = parseInt(activeBlockRestTime, 10) || 120;
    }

    const unfinishedCount = blocks.filter(isBlockUnfinished).length;

    blocks.forEach((block, i) => {
        block.style.display = i === index ? "block" : "none";

        const prevBtn = block.querySelector(".prev-ex-btn");
        const nextBtn = block.querySelector(".next-ex-btn");
        const label = block.querySelector(".current-ex-label");

        const hasUnfinishedBefore = blocks.slice(0, i).some(isBlockUnfinished);
        const hasUnfinishedAfter = blocks.slice(i + 1).some(isBlockUnfinished);

        if (prevBtn)
            prevBtn.style.visibility = hasUnfinishedBefore
                ? "visible"
                : "hidden";
        if (nextBtn)
            nextBtn.style.visibility = hasUnfinishedAfter
                ? "visible"
                : "hidden";

        if (label) {
            const currentUnfinishedPos = blocks
                .slice(0, i + 1)
                .filter(isBlockUnfinished).length;
            label.innerText =
                unfinishedCount > 0
                    ? `POZOSTAŁO: ${currentUnfinishedPos} Z ${unfinishedCount}`
                    : `ĆWICZENIE ${i + 1} Z ${blocks.length}`;
        }
    });

    const queueItems = document.querySelectorAll(".queue-item");
    queueItems.forEach((item, i) => {
        const icon = item.querySelector(".queue-icon");
        const number = item.querySelector(".queue-number");
        const isDone = blocks[i] ? !isBlockUnfinished(blocks[i]) : false;

        if (i === index) {
            item.classList.add(
                "border-primary-container",
                "bg-surface-container-high",
            );
            if (number) number.classList.add("text-primary-container");
            if (icon) {
                icon.innerText = isDone ? "check_circle" : "fitness_center";
                icon.classList.add("text-primary-container");
            }
        } else {
            item.classList.remove(
                "border-primary-container",
                "bg-surface-container-high",
            );
            if (number) number.classList.remove("text-primary-container");
            if (icon) {
                icon.innerText = isDone ? "check_circle" : "hourglass_empty";
                icon.classList.toggle("text-primary-container", isDone);
            }
        }
    });

    const activeBlock = blocks[index];
    const rawPrimary = (activeBlock.getAttribute("data-primary-muscles") || "")
        .split(",")
        .map((m) => m.trim())
        .filter(Boolean);
    const rawSecondary = (
        activeBlock.getAttribute("data-secondary-muscles") || ""
    )
        .split(",")
        .map((m) => m.trim())
        .filter(Boolean);

    document
        .querySelectorAll(".muscle-active-primary, .muscle-active-secondary")
        .forEach((el) => {
            el.classList.remove(
                "muscle-active-primary",
                "muscle-active-secondary",
            );
        });

    const labelsContainer = document.getElementById("anatomyLabels");
    if (labelsContainer) labelsContainer.innerHTML = "";

    const highlight = (muscleName, activeClass) => {
        const slug = normalizeMuscleName(muscleName);
        if (!slug) return;

        const selector = "." + CSS.escape("muscle-" + slug);
        document.querySelectorAll(selector).forEach((el) => {
            el.classList.add(activeClass);
        });
    };

    rawSecondary.forEach((m) => highlight(m, "muscle-active-secondary"));
    rawPrimary.forEach((m) => highlight(m, "muscle-active-primary"));

    if (labelsContainer) {
        rawPrimary.forEach((m) => {
            labelsContainer.innerHTML += `<span class="bg-primary-container/20 border border-primary-container text-primary-container px-2 py-1 font-headline font-bold text-[9px] uppercase tracking-widest">${m}</span>`;
        });
        rawSecondary.forEach((m) => {
            labelsContainer.innerHTML += `<span class="bg-surface-container-highest border border-outline-variant/30 text-outline px-2 py-1 font-headline font-bold text-[9px] uppercase tracking-widest">${m}</span>`;
        });
    }

    updateActiveStateVisuals();
    updateExerciseRemainingTime();
}

window.adjustValue = function (inputId, delta) {
    const input = document.getElementById(inputId);
    if (!input || input.disabled) return;
    let val = parseFloat(input.value) || 0;
    val += delta;
    if (val < 0) val = 0;
    input.value = val % 1 === 0 ? val : val.toFixed(1);
    updateExerciseRemainingTime();
};

let totalSets = 0;
let completedSets = 0;
let currentVolume = 0;

function recalculateInitialStats() {
    const userBodyWeightKg = getUserBodyWeightKg();
    totalSets = document.querySelectorAll(".set-row").length;
    completedSets = document.querySelectorAll(
        ".set-row.bg-surface-container-low",
    ).length;
    currentVolume = 0;

    document
        .querySelectorAll(".set-row.bg-surface-container-low")
        .forEach((row) => {
            const block = row.closest(".exercise-block");
            const loadType = getBlockLoadType(block);
            const weightEl =
                row.querySelector(".completed-weight-display") ||
                row.querySelector("div:nth-child(2)");
            const repsDiv = row.querySelector("div:nth-child(3)");
            if (weightEl && repsDiv) {
                const w = parseFloat(
                    weightEl.getAttribute("data-weight-kg") ||
                        weightEl.innerText,
                );
                const r = parseInt(repsDiv.innerText, 10);
                if (!isNaN(w) && !isNaN(r)) {
                    const effectiveWeight = calculateEffectiveWeightKg(
                        loadType,
                        w,
                        userBodyWeightKg,
                    );
                    currentVolume += effectiveWeight * r;
                }
            }
        });

    let elTotal = document.getElementById("totalSetsCounter");
    if (elTotal) elTotal.innerText = totalSets;
}

function updateStats() {
    let elCompleted = document.getElementById("setsCompletedCounter");
    let elVolume = document.getElementById("totalVolumeCounter");
    let progText = document.getElementById("workoutProgressText");
    let progBar = document.getElementById("workoutProgressBar");

    if (elCompleted) elCompleted.innerText = completedSets;
    if (elVolume) elVolume.innerText = Math.round(currentVolume * 100) / 100;

    let progress =
        totalSets > 0 ? Math.round((completedSets / totalSets) * 100) : 0;
    if (progText) progText.innerText = progress + "%";
    if (progBar) progBar.style.width = progress + "%";
    updateActiveStateVisuals();
    updateExerciseRemainingTime();
}

function syncGlobalTimerFromClock() {
    if (!workoutStartTimestamp) return;
    const workoutSeconds = Math.max(
        0,
        Math.floor((Date.now() - workoutStartTimestamp) / 1000),
    );
    const h = Math.floor(workoutSeconds / 3600);
    const m = Math.floor((workoutSeconds % 3600) / 60);
    const s = workoutSeconds % 60;
    let formattedStr = h > 0 ? (h < 10 ? "0" + h : h) + ":" : "";
    formattedStr += (m < 10 ? "0" + m : m) + ":" + (s < 10 ? "0" + s : s);

    const t1 = document.getElementById("globalWorkoutTimer");
    const t2 = document.getElementById("sessionTimerBottom");
    if (t1) t1.innerText = formattedStr;
    if (t2) t2.innerText = formattedStr;
}

function startGlobalTimer() {
    const serverStart = getServerStartedAtMs();
    if (!workoutStartTimestamp) {
        workoutStartTimestamp = serverStart > 0 ? serverStart : Date.now();
    } else if (serverStart > 0) {
        workoutStartTimestamp = Math.min(workoutStartTimestamp, serverStart);
    }
    clearInterval(globalTimerInterval);
    syncGlobalTimerFromClock();
    globalTimerInterval = setInterval(syncGlobalTimerFromClock, 500);
    persistWorkoutDraft();
}

function showStartRestButton() {
    clearInterval(restInterval);
    restEndTimestamp = 0;
    let timerView = document.getElementById("timerView");
    let startRestBtn = document.getElementById("startRestBtn");
    if (timerView) timerView.classList.add("hidden");
    if (startRestBtn) startRestBtn.classList.remove("hidden");
}

window.initiateRest = function () {
    let timerView = document.getElementById("timerView");
    let startRestBtn = document.getElementById("startRestBtn");
    if (startRestBtn) startRestBtn.classList.add("hidden");
    if (timerView) timerView.classList.remove("hidden");

    const targetDataEl = document.getElementById("targetRestTimeData");
    let timeToSet = targetDataEl
        ? parseInt(targetDataEl.getAttribute("data-time"), 10)
        : 120;
    if (isNaN(timeToSet) || timeToSet <= 0) timeToSet = 120;

    startRestTimer(timeToSet);
};

function syncRestFromClock() {
    if (!restEndTimestamp) return;

    const remaining = Math.max(
        0,
        Math.ceil((restEndTimestamp - Date.now()) / 1000),
    );
    currentRestSeconds = remaining;
    updateRestDisplay();

    if (remaining <= 0) {
        restEndTimestamp = 0;
        clearInterval(restInterval);

        const display = document.getElementById("restTimerDisplay");
        if (display) {
            display.innerText = "GOTOWY!";
            display.classList.replace(
                "text-on-surface",
                "text-primary-container",
            );
        }

        const circle = document.getElementById("restTimerCircle");
        if (circle) circle.style.strokeDashoffset = 0;

        const mobileOverlay = document.getElementById("mobileRestOverlay");
        const miniBar = document.getElementById("mobileRestMiniBar");
        if (mobileOverlay) {
            mobileOverlay.classList.add("hidden");
            mobileOverlay.classList.remove("flex");
        }
        if (miniBar) miniBar.classList.add("hidden");

        isMobileRestMinimized = false;
        hideMobileCoachBox();
        persistWorkoutDraft();
    }
}

function startRestTimer(duration) {
    clearInterval(restInterval);
    const safeDuration = Math.max(1, Math.round(duration));
    currentRestSeconds = safeDuration;
    maxRestSeconds =
        safeDuration > maxRestSeconds ? safeDuration : maxRestSeconds;
    restEndTimestamp = Date.now() + safeDuration * 1000;

    const mobileOverlay = document.getElementById("mobileRestOverlay");
    const miniBar = document.getElementById("mobileRestMiniBar");
    if (window.innerWidth < 1024) {
        if (isMobileRestMinimized) {
            if (mobileOverlay) {
                mobileOverlay.classList.add("hidden");
                mobileOverlay.classList.remove("flex");
            }
            if (miniBar) miniBar.classList.remove("hidden");
        } else {
            if (miniBar) miniBar.classList.add("hidden");
            if (mobileOverlay) {
                mobileOverlay.classList.remove("hidden");
                mobileOverlay.classList.add("flex");
            }
        }
    }

    const display = document.getElementById("restTimerDisplay");
    if (display) {
        display.classList.replace("text-outline", "text-on-surface");
        display.classList.replace("text-primary-container", "text-on-surface");
    }

    syncRestFromClock();
    restInterval = setInterval(syncRestFromClock, 250);
    persistWorkoutDraft();
}

function updateRestDisplay() {
    const display = document.getElementById("restTimerDisplay");
    const mobileDisplay = document.getElementById("mobileRestTimerDisplay");
    const mobileMiniDisplay = document.getElementById("mobileMiniTimerDisplay");

    let m = Math.floor(currentRestSeconds / 60);
    let s = currentRestSeconds % 60;
    let formattedStr = (m < 10 ? "0" + m : m) + ":" + (s < 10 ? "0" + s : s);

    if (display) display.innerText = formattedStr;
    if (mobileDisplay) mobileDisplay.innerText = formattedStr;
    if (mobileMiniDisplay) mobileMiniDisplay.innerText = formattedStr;

    let fraction = maxRestSeconds > 0 ? currentRestSeconds / maxRestSeconds : 0;
    if (fraction > 1) fraction = 1;
    if (fraction < 0) fraction = 0;

    const circle = document.getElementById("restTimerCircle");
    if (circle) circle.style.strokeDashoffset = circumference * (1 - fraction);

    const mobileCircle = document.getElementById("mobileRestTimerCircle");
    const mobileCircumference = 753.98;
    if (mobileCircle)
        mobileCircle.style.strokeDashoffset =
            mobileCircumference * (1 - fraction);
}

window.addRestTime = function (seconds) {
    const startBtn = document.getElementById("startRestBtn");
    const isRestHidden = startBtn && !startBtn.classList.contains("hidden");

    if (isRestHidden || restEndTimestamp <= 0) {
        let timerView = document.getElementById("timerView");
        if (startBtn) startRestBtn.classList.add("hidden");
        if (timerView) timerView.classList.remove("hidden");
        maxRestSeconds = Math.max(maxRestSeconds, seconds);
        startRestTimer(seconds);
        return;
    }

    const remainingNow = Math.max(
        0,
        Math.ceil((restEndTimestamp - Date.now()) / 1000),
    );
    const newTotal = remainingNow + seconds;
    maxRestSeconds = Math.max(maxRestSeconds, newTotal);
    startRestTimer(newTotal);
};

window.skipRestTime = function () {
    const mobileOverlay = document.getElementById("mobileRestOverlay");
    const miniBar = document.getElementById("mobileRestMiniBar");
    if (mobileOverlay) {
        mobileOverlay.classList.remove("flex");
        mobileOverlay.classList.add("hidden");
    }
    if (miniBar) {
        miniBar.classList.add("hidden");
    }

    isMobileRestMinimized = false;
    hideMobileCoachBox();
    clearInterval(restInterval);
    restEndTimestamp = 0;
    currentRestSeconds = 0;

    try {
        const circle = document.getElementById("restTimerCircle");
        if (circle) circle.style.strokeDashoffset = 0;
    } catch (e) {}

    try {
        const mobileCircle = document.getElementById("mobileRestTimerCircle");
        if (mobileCircle) mobileCircle.style.strokeDashoffset = 0;
    } catch (e) {}

    showStartRestButton();
    persistWorkoutDraft();
};

function syncSequentialSetLocks() {
    document.querySelectorAll(".exercise-block").forEach((block) => {
        const rows = Array.from(block.querySelectorAll(".set-row"));
        let activeRowFound = false;

        rows.forEach((row) => {
            const isCompleted = row.classList.contains(
                "bg-surface-container-low",
            );
            const isUnlocked = !isCompleted && !activeRowFound;

            if (!isCompleted && !activeRowFound) {
                activeRowFound = true;
            }

            row.classList.toggle("opacity-40", !isCompleted && !isUnlocked);

            row.querySelectorAll("input, button").forEach((el) => {
                if (el.tagName === "INPUT" || el.tagName === "BUTTON") {
                    el.disabled = !isUnlocked;
                }
            });
        });
    });

    ensureBodyweightZeroDefaults();
}

function updateActiveStateVisuals() {
    let rows = document.querySelectorAll(".set-row");
    let foundActive = false;
    rows.forEach((row) => {
        row.classList.remove("kinetic-stripe", "bg-surface-container-high");
        let numberDiv = row.querySelector(".set-number");
        if (numberDiv) numberDiv.classList.remove("text-primary-container");

        if (
            !row.classList.contains("bg-surface-container-low") &&
            !foundActive
        ) {
            row.classList.add("kinetic-stripe", "bg-surface-container-high");
            if (numberDiv) numberDiv.classList.add("text-primary-container");
            foundActive = true;
        }
    });

    syncSequentialSetLocks();
}

window.saveSet = function (setId, btnElement) {
    const weightInput = document.getElementById("weight-" + setId);
    const repsInput = document.getElementById("reps-" + setId);

    if (!weightInput || !repsInput) return;

    const block = weightInput.closest(".exercise-block");
    const loadType = getBlockLoadType(block);
    const isBodyweightLike = isBodyweightLikeLoadType(loadType);
    const userBodyWeightKg = getUserBodyWeightKg();

    if (isBodyweightLike && String(weightInput.value || "").trim() === "") {
        weightInput.value = "0";
        weightInput.setAttribute("data-weight-kg", "0");
    }

    if (block) {
        detectAndSyncIncrementStep(block);
    }

    const rawWeightStr = String(weightInput.value || "")
        .replace(",", ".")
        .trim();
    const repsNum = parseInt(String(repsInput.value || "").trim(), 10);
    const weight = getWeightInKg(weightInput);
    const reps = repsInput.value;

    const row = document.getElementById("set-row-" + setId);
    const targetReps = row
        ? parseInt(row.getAttribute("data-target-reps"), 10)
        : 10;

    const isWeightInvalid =
        rawWeightStr === "" ||
        !Number.isFinite(weight) ||
        weight < 0 ||
        (!isBodyweightLike && weight <= 0);

    const isRepsInvalid = !Number.isFinite(repsNum) || repsNum <= 0;

    if (isWeightInvalid || isRepsInvalid) {
        window.showCustomAlert(
            isBodyweightLike
                ? "Wprowadź ilość powtórzeń (ciężar dodatkowy może wynosić 0 kg)."
                : "Wprowadź ciężar i ilość powtórzeń.",
        );
        return;
    }

    if (
        loadType === "assisted" &&
        userBodyWeightKg &&
        weight >= userBodyWeightKg
    ) {
        window.showCustomAlert(
            `Asysta (${formatWeightDisplay(weight)} kg) nie może być równa lub większa niż Twoja masa ciała (${formatWeightDisplay(userBodyWeightKg)} kg).`,
        );
        return;
    }

    const originalBtnHtml = btnElement.innerHTML;
    btnElement.innerHTML = "...";
    btnElement.disabled = true;

    fetch("/tracker/set/complete/" + setId, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            weight: weight,
            reps: reps,
            target_reps: targetReps,
        }),
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                const row = document.getElementById("set-row-" + setId);
                if (row) {
                    const col2 = row.querySelector("div:nth-child(2)");
                    const col3 = row.querySelector("div:nth-child(3)");
                    const actionCont = row.querySelector(
                        ".set-action-container",
                    );
                    const currentUnit =
                        row
                            .closest(".exercise-block")
                            ?.getAttribute("data-unit") || "kg";
                    const displaySavedWeight = formatWeightForUnit(
                        weight,
                        currentUnit,
                    );

                    if (col2)
                        col2.innerHTML = `<div class="bg-surface-container-highest py-2.5 text-center font-headline font-black text-xl text-on-surface completed-weight-display" data-weight-kg="${weight}">${displaySavedWeight}</div>`;
                    if (col3)
                        col3.innerHTML = `<div class="bg-surface-container-highest py-2.5 text-center font-headline font-black text-xl text-on-surface">${reps}</div>`;
                    if (actionCont)
                        actionCont.innerHTML =
                            '<span class="material-symbols-outlined text-primary-container">check_circle</span>';

                    row.classList.remove(
                        "kinetic-stripe",
                        "bg-surface-container-high",
                    );
                    row.classList.add("opacity-50", "bg-surface-container-low");

                    let numberDiv = row.querySelector(".set-number");
                    if (numberDiv) {
                        numberDiv.classList.remove("text-primary-container");
                        numberDiv.classList.add("text-on-surface");
                    }
                }

                syncSequentialSetLocks();

                let restTimeSeconds = 120;
                hideMobileCoachBox();

                if (data.analysis) {
                    restTimeSeconds = data.analysis.rest_seconds;

                    const targetDataEl =
                        document.getElementById("targetRestTimeData");
                    if (targetDataEl) {
                        targetDataEl.setAttribute("data-time", restTimeSeconds);
                    }
                    maxRestSeconds =
                        restTimeSeconds > maxRestSeconds
                            ? restTimeSeconds
                            : maxRestSeconds;

                    const currentExerciseBlock = document.querySelector(
                        '.exercise-block[style="display: block;"]',
                    );
                    const machineId = currentExerciseBlock
                        ? currentExerciseBlock.getAttribute("data-machine-id")
                        : null;

                    if (machineId) {
                        const coachBox = document.getElementById(
                            "coach-message-box-" + machineId,
                        );
                        const coachText = document.getElementById(
                            "coach-message-text-" + machineId,
                        );

                        if (coachBox && coachText) {
                            coachText.innerText = data.analysis.message;
                            coachBox.classList.remove("hidden");
                            setTimeout(() => {
                                coachBox.classList.remove(
                                    "translate-y-[-10px]",
                                    "opacity-0",
                                );
                            }, 50);
                        }
                    }

                    const mobileCoachBox =
                        document.getElementById("mobileCoachBox");
                    const mobileCoachText =
                        document.getElementById("mobileCoachText");
                    const mobileNextWeightText = document.getElementById(
                        "mobileNextWeightText",
                    );

                    if (mobileCoachBox && mobileCoachText) {
                        mobileCoachText.innerText = data.analysis.message || "";
                        mobileCoachBox.classList.toggle(
                            "hidden",
                            !data.analysis.message,
                        );

                        if (mobileNextWeightText) {
                            if (
                                data.analysis.next_weight !== undefined &&
                                data.analysis.next_weight !== null &&
                                data.analysis.next_weight !== ""
                            ) {
                                const nextKgVal = parseFloat(
                                    data.analysis.next_weight,
                                );
                                const activeUnit =
                                    currentExerciseBlock?.getAttribute(
                                        "data-unit",
                                    ) || "kg";
                                const displayNext = formatWeightForUnit(
                                    nextKgVal,
                                    activeUnit,
                                );
                                const unitLabel =
                                    activeUnit === "lbs" ? "LBS" : "KG";
                                mobileNextWeightText.innerText = `SUGEROWANY NASTĘPNY CIĘŻAR: ${displayNext} ${unitLabel}`;
                                mobileNextWeightText.classList.remove("hidden");
                            } else {
                                mobileNextWeightText.classList.add("hidden");
                            }
                        }
                    }

                    const currentRow = document.getElementById(
                        "set-row-" + setId,
                    );
                    if (currentRow) {
                        const nextRow = currentRow.nextElementSibling;
                        if (nextRow && nextRow.classList.contains("set-row")) {
                            const nextSetId =
                                nextRow.getAttribute("data-set-id");
                            const nextWeightInput = document.getElementById(
                                "weight-" + nextSetId,
                            );
                            if (nextWeightInput && !nextWeightInput.disabled) {
                                const nextKg = parseFloat(
                                    data.analysis.next_weight,
                                );
                                const unit =
                                    nextWeightInput
                                        .closest(".exercise-block")
                                        ?.getAttribute("data-unit") || "kg";
                                nextWeightInput.setAttribute(
                                    "data-weight-kg",
                                    String(nextKg),
                                );
                                nextWeightInput.value = formatWeightForUnit(
                                    nextKg,
                                    unit,
                                );
                            }
                        }
                    }
                }

                completedSets++;
                const effectiveWeight = calculateEffectiveWeightKg(
                    loadType,
                    parseFloat(weight),
                    userBodyWeightKg,
                );
                currentVolume += effectiveWeight * repsNum;
                updateStats();
                showExercise(currentExIndex);
                persistWorkoutDraft();

                if (completedSets >= totalSets) {
                    setTimeout(() => {
                        window.skipRestTime();
                        window.submitWorkoutForm();
                    }, 1000);
                } else {
                    const blocks = document.querySelectorAll(".exercise-block");
                    const currentBlock = blocks[currentExIndex];
                    const isExerciseFinished =
                        currentBlock && !isBlockUnfinished(currentBlock);

                    isMobileRestMinimized = Boolean(isExerciseFinished);

                    let timerView = document.getElementById("timerView");
                    let startRestBtn = document.getElementById("startRestBtn");
                    if (startRestBtn) startRestBtn.classList.add("hidden");
                    if (timerView) timerView.classList.remove("hidden");

                    startRestTimer(restTimeSeconds);

                    if (isExerciseFinished) {
                        setTimeout(() => {
                            goToNextIncompleteExercise();
                        }, 800);
                    }
                }
            } else {
                window.showCustomAlert(
                    "Wystąpił błąd zapisu serii w bazie danych.",
                );
                btnElement.innerHTML = originalBtnHtml;
                btnElement.disabled = false;
            }
        })
        .catch(() => {
            window.showCustomAlert(
                "Błąd połączenia z serwerem. Spróbuj ponownie.",
            );
            btnElement.innerHTML = originalBtnHtml;
            btnElement.disabled = false;
        });
};

window.showCustomAlert = function (message) {
    const msgEl = document.getElementById("customAlertMessage");
    const modal = document.getElementById("customAlertModal");
    if (msgEl) msgEl.innerText = message;
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
};

window.closeCustomAlert = function () {
    const modal = document.getElementById("customAlertModal");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
};

window.finishWorkout = function () {
    const modal = document.getElementById("customConfirmModal");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
};

window.closeCustomConfirm = function () {
    const modal = document.getElementById("customConfirmModal");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
};

window.submitWorkoutForm = function () {
    isIntentionalExit = true;
    releaseScreenWakeLock();
    if (typeof window.pkClearWorkoutDraft === "function") {
        window.pkClearWorkoutDraft();
    }

    const finishUrlEl = document.getElementById("trackerFinishUrl");
    const finishAction = finishUrlEl
        ? finishUrlEl.value
        : window.location.href + "/finish";

    const form = document.createElement("form");
    form.method = "POST";
    form.action = finishAction;
    document.body.appendChild(form);
    form.submit();
};

function goToNextIncompleteExercise() {
    const blocks = Array.from(document.querySelectorAll(".exercise-block"));
    let nextIndex = -1;

    for (let i = currentExIndex + 1; i < blocks.length; i++) {
        if (isBlockUnfinished(blocks[i])) {
            nextIndex = i;
            break;
        }
    }

    if (nextIndex === -1) {
        for (let i = 0; i < currentExIndex; i++) {
            if (isBlockUnfinished(blocks[i])) {
                nextIndex = i;
                break;
            }
        }
    }

    if (nextIndex !== -1 && nextIndex !== currentExIndex) {
        const currentBlock = blocks[currentExIndex];
        currentBlock.style.opacity = "0";
        setTimeout(() => {
            currentBlock.style.opacity = "1";
            showExercise(nextIndex);
        }, 300);
    }
}

function restoreRestFromDraft(draft) {
    if (!draft) return;

    const serverStart = getServerStartedAtMs();
    const draftStart = Number(draft.startedAt || 0);
    if (draftStart > 0) {
        workoutStartTimestamp =
            serverStart > 0 ? Math.min(serverStart, draftStart) : draftStart;
    } else if (serverStart > 0) {
        workoutStartTimestamp = serverStart;
    }

    if (timerRunning) {
        syncGlobalTimerFromClock();
    }

    const savedRestEndsAt = Number(draft.restEndsAt || 0);
    if (savedRestEndsAt > Date.now()) {
        const remainingSec = Math.ceil((savedRestEndsAt - Date.now()) / 1000);
        const targetEl = document.getElementById("targetRestTimeData");
        const baseRest = targetEl
            ? parseInt(targetEl.getAttribute("data-time") || "0", 10)
            : 0;

        maxRestSeconds = Math.max(remainingSec, baseRest || remainingSec);

        const startBtn = document.getElementById("startRestBtn");
        const timerView = document.getElementById("timerView");
        if (startBtn) startBtn.classList.add("hidden");
        if (timerView) timerView.classList.remove("hidden");

        startRestTimer(remainingSec);
    } else if (savedRestEndsAt > 0) {
        window.skipRestTime();
    }
}

window.addEventListener("pk:restore-draft", (event) => {
    restoreRestFromDraft(event.detail);
});

document.addEventListener("DOMContentLoaded", () => {
    lockPortraitOrientation();
    ensureBodyweightZeroDefaults();

    const serverStart = getServerStartedAtMs();
    if (serverStart > 0) {
        workoutStartTimestamp = serverStart;
    }

    recalculateInitialStats();
    updateStats();
    syncSequentialSetLocks();
    updateExerciseRemainingTime();

    const overlay = document.getElementById("readyOverlay");
    const isOverlayHidden =
        !overlay ||
        overlay.style.display === "none" ||
        getComputedStyle(overlay).display === "none";

    if (isOverlayHidden && !timerRunning) {
        timerRunning = true;
        startGlobalTimer();
        requestScreenWakeLock();
    }

    if (window.__pkLastDraft && restEndTimestamp <= 0) {
        restoreRestFromDraft(window.__pkLastDraft);
    }

    const ensureWakeLockOnInteraction = () => {
        if (timerRunning && (!wakeLockSentinel || wakeLockSentinel.released)) {
            requestScreenWakeLock();
        }
    };
    document.addEventListener("pointerdown", ensureWakeLockOnInteraction, {
        passive: true,
    });
    document.addEventListener("keydown", ensureWakeLockOnInteraction, {
        passive: true,
    });

    document.addEventListener("visibilitychange", () => {
        if (document.hidden) {
            persistWorkoutDraft();
            return;
        }
        if (timerRunning) {
            requestScreenWakeLock();
            syncGlobalTimerFromClock();
        }
        if (restEndTimestamp > 0) {
            syncRestFromClock();
        }
    });

    window.addEventListener("focus", () => {
        if (timerRunning) {
            requestScreenWakeLock();
            syncGlobalTimerFromClock();
        }
        if (restEndTimestamp > 0) {
            syncRestFromClock();
        }
    });

    document.querySelectorAll(".weight-input").forEach((input) => {
        input.addEventListener("blur", () => {
            const block = input.closest(".exercise-block");
            const loadType = getBlockLoadType(block);
            if (
                isBodyweightLikeLoadType(loadType) &&
                String(input.value || "").trim() === ""
            ) {
                input.value = "0";
                input.setAttribute("data-weight-kg", "0");
            }
        });

        input.addEventListener("change", () => {
            const block = input.closest(".exercise-block");
            const unit = block ? block.getAttribute("data-unit") || "kg" : "kg";
            const kg = getWeightInKg(input);
            input.setAttribute(
                "data-weight-kg",
                Number.isFinite(kg) && kg >= 0 ? String(kg) : "",
            );
            if (unit === "lbs" && kg > 0) {
                input.value = formatWeightForUnit(kg, "lbs");
            }
            if (block) detectAndSyncIncrementStep(block);
        });
    });

    const globalBtn = document.getElementById("globalFinishSetBtn");
    if (globalBtn) {
        globalBtn.addEventListener("click", function () {
            const overlay = document.getElementById("readyOverlay");
            if (
                overlay &&
                overlay.style.display !== "none" &&
                overlay.style.opacity !== "0"
            )
                return;

            const activeRow = document.querySelector(".set-row.kinetic-stripe");
            if (activeRow) {
                const btn = activeRow.querySelector(".save-set-btn");
                if (btn && !btn.disabled)
                    window.saveSet(activeRow.getAttribute("data-set-id"), btn);
            } else {
                window.showCustomAlert(
                    "Trening zakończony! Oczekiwanie na przekierowanie...",
                );
            }
        });
    }

    window.addEventListener("keydown", function (e) {
        if (isIntentionalExit) return;
        const isReloadKey =
            e.key === "F5" ||
            ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "r");
        if (isReloadKey) {
            e.preventDefault();
        }
    });

    window.addEventListener("beforeunload", function (e) {
        if (isIntentionalExit) {
            releaseScreenWakeLock();
            return;
        }
        persistWorkoutDraft();
        e.preventDefault();
        e.returnValue = "";
    });

    document.querySelectorAll("form").forEach((form) => {
        form.addEventListener("submit", () => {
            isIntentionalExit = true;
            releaseScreenWakeLock();
        });
    });
});
