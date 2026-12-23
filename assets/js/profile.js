// assets/js/profile.js
window.toggleDropdown = function (menuId, arrowId) {
    const menu = document.getElementById(menuId);
    const arrow = document.getElementById(arrowId);

    // Zamknij inne otwarte dropdowny
    document.querySelectorAll('[id$="Dropdown"]').forEach((el) => {
        if (el.id !== menuId && !el.classList.contains("hidden")) {
            el.classList.add("hidden");
            el.classList.remove("flex");
            const otherArrow = document.getElementById(
                el.id.replace("Dropdown", "Arrow"),
            );
            if (otherArrow) otherArrow.classList.remove("rotate-180");
        }
    });

    if (menu.classList.contains("hidden")) {
        menu.classList.remove("hidden");
        menu.classList.add("flex");
        arrow.classList.add("rotate-180");
    } else {
        menu.classList.add("hidden");
        menu.classList.remove("flex");
        arrow.classList.remove("rotate-180");
    }
};

window.selectOption = function (inputId, value, textId, text, menuId, arrowId) {
    document.getElementById(inputId).value = value;
    document.getElementById(textId).innerText = text;

    const menu = document.getElementById(menuId);
    const arrow = document.getElementById(arrowId);
    menu.classList.add("hidden");
    menu.classList.remove("flex");
    arrow.classList.remove("rotate-180");
};

// Zamykanie przy kliknięciu na zewnątrz
document.addEventListener("click", function (event) {
    const genderContainer = document.getElementById("genderSelectContainer");
    const goalContainer = document.getElementById("goalSelectContainer");

    if (genderContainer && !genderContainer.contains(event.target)) {
        const menu = document.getElementById("genderDropdown");
        const arrow = document.getElementById("genderArrow");
        if (menu && !menu.classList.contains("hidden")) {
            menu.classList.add("hidden");
            menu.classList.remove("flex");
            arrow.classList.remove("rotate-180");
        }
    }

    if (goalContainer && !goalContainer.contains(event.target)) {
        const menu = document.getElementById("goalDropdown");
        const arrow = document.getElementById("goalArrow");
        if (menu && !menu.classList.contains("hidden")) {
            menu.classList.add("hidden");
            menu.classList.remove("flex");
            arrow.classList.remove("rotate-180");
        }
    }
});

document.addEventListener("DOMContentLoaded", () => {
    // Modal potwierdzenia usunięcia konta
    const modal = document.getElementById("deleteAccountModal");
    const openBtn = document.getElementById("openDeleteAccountModal");
    const closeBtn = document.getElementById("closeDeleteAccountModal");
    const passwordInput = document.getElementById("confirm_password");

    if (modal && openBtn && closeBtn) {
        const openModal = () => {
            modal.classList.remove("hidden");
            modal.classList.add("flex");
            if (passwordInput) {
                passwordInput.focus();
            }
        };

        const closeModal = () => {
            modal.classList.add("hidden");
            modal.classList.remove("flex");
            if (passwordInput) {
                passwordInput.value = "";
            }
        };

        openBtn.addEventListener("click", openModal);
        closeBtn.addEventListener("click", closeModal);

        // Zamknięcie po kliknięciu w ciemne tło
        modal.addEventListener("click", (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });

        // Zamknięcie klawiszem ESC
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && !modal.classList.contains("hidden")) {
                closeModal();
            }
        });
    }

    // Suwak realnego celu wagi
    const box = document.getElementById("targetWeightSliderBox");
    const slider = document.getElementById("targetWeightSlider");
    const input = document.getElementById("targetWeightInput");
    const readout = document.getElementById("targetWeightReadout");
    const badge = document.getElementById("targetWeightBadge");
    const estimate = document.getElementById("targetWeightEstimate");

    if (box && slider && input && readout && badge && estimate) {
        const currentWeight = parseFloat(box.dataset.currentWeight || "0");
        const minVal = parseFloat(slider.min || "35");
        const maxVal = parseFloat(slider.max || "250");
        const rootStyle = getComputedStyle(document.documentElement);
        const themeMain =
            (rootStyle.getPropertyValue("--theme-main") || "").trim() ||
            "#d4ff00";

        function paintTrack(val) {
            const pct =
                maxVal > minVal
                    ? ((val - minVal) / (maxVal - minVal)) * 100
                    : 0;
            const clamped = Math.max(0, Math.min(100, pct));
            slider.style.background = `linear-gradient(to right, ${themeMain} 0%, ${themeMain} ${clamped}%, #262626 ${clamped}%, #262626 100%)`;
        }

        function renderEstimate(target) {
            readout.innerHTML = `${target.toFixed(1)} <span class="text-xs text-primary-container/75">kg</span>`;
            paintTrack(target);

            if (!currentWeight || Number.isNaN(target)) {
                estimate.textContent = "";
                return;
            }

            const diff = +(target - currentWeight).toFixed(1);
            const absDiff = Math.abs(diff);

            if (absDiff < 0.2) {
                badge.textContent = "UTRZYMANIE";
                badge.className =
                    "font-headline font-black text-[10px] uppercase tracking-widest text-white";
                estimate.textContent =
                    "Waga docelowa zbliżona do aktualnej (0.0 kg)";
                return;
            }

            const pct = (absDiff / currentWeight) * 100;
            const isLoss = diff < 0;
            const slowRate = isLoss
                ? Math.max(0.25, currentWeight * 0.005)
                : Math.max(0.15, currentWeight * 0.0025);
            const fastRate = isLoss
                ? Math.min(
                      0.9,
                      Math.max(slowRate + 0.1, currentWeight * 0.0085),
                  )
                : Math.min(
                      0.5,
                      Math.max(slowRate + 0.1, currentWeight * 0.005),
                  );
            const weeksMax = Math.ceil(absDiff / slowRate);
            const weeksMin = Math.ceil(absDiff / fastRate);

            if (isLoss && pct >= 20) {
                badge.textContent = "ETAPOWE (DUŻY DYSTANS)";
                badge.className =
                    "font-headline font-black text-[10px] uppercase tracking-widest text-[#ff7351]";
            } else if (isLoss && pct >= 12) {
                badge.textContent = "WYMAGAJĄCE";
                badge.className =
                    "font-headline font-black text-[10px] uppercase tracking-widest text-amber-400";
            } else {
                badge.textContent = "BEZPIECZNY CEL";
                badge.className =
                    "font-headline font-black text-[10px] uppercase tracking-widest text-primary-container";
            }

            const sign = diff > 0 ? "+" : "";
            estimate.textContent = `${sign}${diff.toFixed(1)} kg · szac. ${weeksMin}–${weeksMax} tyg.`;
        }

        slider.addEventListener("input", () => {
            const val = parseFloat(slider.value);
            input.value = val.toFixed(1);
            renderEstimate(val);
        });

        const initial = parseFloat(input.value || slider.value);
        slider.value = String(initial);
        renderEstimate(initial);
    }
});

export {};
