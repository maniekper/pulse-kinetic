export function initAssistedPreviews() {
    const mainEl = document.querySelector("main[data-user-weight]");
    const userWeight = mainEl
        ? parseFloat(mainEl.dataset.userWeight || "")
        : NaN;

    function updateAssistedPreviews() {
        document
            .querySelectorAll('.exercise-block[data-load-type="assisted"]')
            .forEach((block) => {
                const machineId = block.dataset.machineId;
                const previewEl = document.getElementById(
                    `assisted-preview-${machineId}`,
                );
                if (!previewEl || Number.isNaN(userWeight) || userWeight <= 0) {
                    return;
                }

                const activeInput =
                    block.querySelector(
                        ".set-row.kinetic-stripe .weight-input",
                    ) || block.querySelector(".weight-input");
                if (!activeInput || activeInput.value === "") {
                    previewEl.textContent = `${userWeight} kg`;
                    previewEl.classList.remove("text-error-container");
                    return;
                }

                const entered = parseFloat(
                    String(activeInput.value).replace(",", "."),
                );
                if (Number.isNaN(entered)) {
                    previewEl.textContent = "—";
                    return;
                }

                const unit = block.dataset.unit === "lbs" ? "lbs" : "kg";
                const weightInKg =
                    unit === "lbs" ? entered * 0.45359237 : entered;

                if (weightInKg >= userWeight) {
                    previewEl.textContent = "za duża asysta";
                    previewEl.classList.add("text-error-container");
                } else {
                    const effectiveKg = Math.max(0, userWeight - weightInKg);
                    const displayVal =
                        unit === "lbs"
                            ? (effectiveKg / 0.45359237).toFixed(1)
                            : effectiveKg.toFixed(1);
                    previewEl.textContent = `${displayVal.replace(/\.0$/, "")} ${unit}`;
                    previewEl.classList.remove("text-error-container");
                }
            });
    }

    document.addEventListener("DOMContentLoaded", updateAssistedPreviews);
    document.addEventListener("input", (e) => {
        if (e.target?.classList?.contains("weight-input")) {
            updateAssistedPreviews();
        }
    });
    document.addEventListener("click", (e) => {
        if (
            e.target?.closest(
                '.exercise-block[data-load-type="assisted"] button',
            )
        ) {
            setTimeout(updateAssistedPreviews, 0);
        }
    });
}
