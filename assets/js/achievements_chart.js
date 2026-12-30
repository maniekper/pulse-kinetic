import Chart from "chart.js/auto";

document.addEventListener("DOMContentLoaded", () => {
    const select = document.getElementById("strengthMachineSelect");
    const canvas = document.getElementById("strengthChart");
    const emptyMsg = document.getElementById("strengthChartEmpty");
    const dateAxisBar = document.getElementById("strengthDateAxisBar");
    const latestDateLabel = document.getElementById("strengthLatestDateLabel");
    const changedBtn = document.getElementById("strengthChangedOnlyBtn");
    const allBtn = document.getElementById("strengthAllSessionsBtn");

    if (!select || !canvas) {
        return;
    }

    let chartInstance = null;
    let currentData = null;
    let onlyChanged = true;

    const getThemeColor = () => {
        const val = getComputedStyle(document.documentElement)
            .getPropertyValue("--theme-main")
            .trim();
        return val || "#d1fc00";
    };

    const hexToRgba = (hex, alpha) => {
        const clean = hex.replace("#", "").trim();
        if (clean.length !== 6) {
            return `rgba(209, 252, 0, ${alpha})`;
        }
        const r = parseInt(clean.substring(0, 2), 16);
        const g = parseInt(clean.substring(2, 4), 16);
        const b = parseInt(clean.substring(4, 6), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    };

    const updateFilterButtons = () => {
        const activeClasses = [
            "bg-primary-container",
            "text-[#111111]",
            "border-primary-container",
            "font-black",
        ];
        const inactiveClasses = [
            "bg-[#1a1a1a]",
            "text-[#767575]",
            "border-white/10",
            "font-bold",
        ];

        [
            [changedBtn, onlyChanged],
            [allBtn, !onlyChanged],
        ].forEach(([btn, isActive]) => {
            if (!btn) return;
            btn.classList.remove(...activeClasses, ...inactiveClasses);
            btn.classList.add(...(isActive ? activeClasses : inactiveClasses));
        });
    };

    const applySelectFilter = () => {
        const options = Array.from(select.options);
        let firstVisible = null;

        options.forEach((opt) => {
            const changed = opt.dataset.hasChanged === "1";
            const visible = !onlyChanged || changed;
            opt.hidden = !visible;
            opt.disabled = !visible;
            if (visible && !firstVisible) {
                firstVisible = opt;
            }
        });

        if (!firstVisible) {
            currentData = null;
            renderChart();
            return;
        }

        const currentOpt = select.selectedOptions[0];
        if (!currentOpt || currentOpt.hidden) {
            select.value = firstVisible.value;
        }

        loadMachineData(select.value);
    };

    const updateDateAxisSummary = () => {
        if (!dateAxisBar || !latestDateLabel) return;
        const dates = currentData?.dates || [];
        const sessionCount = Number(
            currentData?.sessionCount || dates.length || 0,
        );

        if (dates.length === 0) {
            dateAxisBar.classList.add("hidden");
            return;
        }

        dateAxisBar.classList.remove("hidden");
        const firstDate = dates[0];
        const lastDate = dates[dates.length - 1];
        const rangeText =
            dates.length > 1 ? `${firstDate} — ${lastDate}` : firstDate;
        const modeTag = currentData?.isAssisted ? " · ASYSTA (EFEKTYWNY)" : "";
        latestDateLabel.textContent = `${sessionCount} ${sessionCount === 1 ? "SESJA" : "SESJI"} · ${rangeText}${modeTag}`;
    };

    const renderChart = () => {
        if (
            !currentData ||
            !currentData.labels ||
            currentData.labels.length < 2
        ) {
            if (chartInstance) {
                chartInstance.destroy();
                chartInstance = null;
            }
            canvas.classList.add("hidden");
            if (emptyMsg) emptyMsg.classList.remove("hidden");
            updateDateAxisSummary();
            return;
        }

        canvas.classList.remove("hidden");
        if (emptyMsg) emptyMsg.classList.add("hidden");
        updateDateAxisSummary();

        const color = getThemeColor();
        const actualValues = currentData.weight || [];
        const estimatedValues = currentData.estimatedWeight || [];

        if (chartInstance) {
            chartInstance.destroy();
        }

        const ctx = canvas.getContext("2d");
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, hexToRgba(color, 0.3));
        gradient.addColorStop(1, hexToRgba(color, 0.0));

        chartInstance = new Chart(ctx, {
            type: "line",
            data: {
                labels: currentData.labels,
                datasets: [
                    {
                        label: "Bieżący ciężar (kg)",
                        data: actualValues,
                        borderColor: color,
                        backgroundColor: gradient,
                        borderWidth: 3.5,
                        pointBackgroundColor: color,
                        pointBorderColor: "#111111",
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        fill: true,
                        tension: 0.25,
                        order: 1,
                    },
                    {
                        label: "Szacowany ciężar (kg)",
                        data: estimatedValues,
                        borderColor: "#ef4444",
                        backgroundColor: "rgba(239, 68, 68, 0.08)",
                        borderWidth: 2,
                        borderDash: [6, 5],
                        pointBackgroundColor: "#111111",
                        pointBorderColor: "#ef4444",
                        pointBorderWidth: 2,
                        pointRadius: 3.5,
                        pointHoverRadius: 5,
                        fill: false,
                        tension: 0.2,
                        order: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: "index",
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: "#111111",
                        borderColor: "rgba(255,255,255,0.15)",
                        borderWidth: 1,
                        titleColor: "#ffffff",
                        bodyColor: "#e5e5e5",
                        padding: 12,
                        callbacks: {
                            title: (items) => {
                                const label = items[0]?.label || "";
                                return label ? `Sesja: ${label}` : "";
                            },
                            label: (context) =>
                                ` ${context.dataset.label}: ${context.parsed.y} kg`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { color: "rgba(255,255,255,0.06)" },
                        border: {
                            display: true,
                            color: "rgba(255,255,255,0.22)",
                            width: 1.5,
                        },
                        ticks: {
                            color: "#d4d4d4",
                            font: {
                                family: "Space Grotesk, sans-serif",
                                weight: "700",
                                size: 11,
                            },
                        },
                        title: {
                            display: true,
                            text: "SESJE TRENINGOWE (NR · DATA)",
                            color: "#9e9e9e",
                            font: {
                                family: "Space Grotesk, sans-serif",
                                weight: "700",
                                size: 11,
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: "rgba(255,255,255,0.06)" },
                        border: {
                            display: true,
                            color: "rgba(255,255,255,0.18)",
                            width: 1,
                        },
                        ticks: {
                            color: "#9e9e9e",
                            font: { size: 11 },
                            callback: (val) => `${val} kg`,
                        },
                    },
                },
            },
        });
    };

    const loadMachineData = async (machineId) => {
        if (!machineId) return;
        const urlTemplate = select.dataset.urlTemplate;
        const url = urlTemplate.replace("__ID__", machineId);

        try {
            const res = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (!res.ok) return;
            currentData = await res.json();
            renderChart();
        } catch (err) {
            console.error("Błąd ładowania danych wykresu:", err);
        }
    };

    select.addEventListener("change", (e) => {
        loadMachineData(e.target.value);
    });

    changedBtn?.addEventListener("click", () => {
        onlyChanged = true;
        updateFilterButtons();
        applySelectFilter();
    });

    allBtn?.addEventListener("click", () => {
        onlyChanged = false;
        updateFilterButtons();
        applySelectFilter();
    });

    updateFilterButtons();
    applySelectFilter();
});

document.addEventListener("DOMContentLoaded", () => {
    const recordLimitBtns = document.querySelectorAll(".records-limit-btn");
    const recordRows = document.querySelectorAll("[data-record-row]");

    if (recordLimitBtns.length === 0 || recordRows.length === 0) {
        return;
    }

    const activeClasses = [
        "bg-primary-container",
        "text-[#111111]",
        "border-primary-container",
        "font-black",
    ];
    const inactiveClasses = [
        "bg-[#1a1a1a]",
        "text-[#767575]",
        "border-white/10",
        "font-bold",
    ];

    const applyRecordsLimit = (limit) => {
        recordRows.forEach((row) => {
            const idx = Number(row.dataset.recordIndex || 0);
            row.classList.toggle("hidden", idx > limit);
        });

        recordLimitBtns.forEach((btn) => {
            const isActive = Number(btn.dataset.recordsLimit) === limit;
            btn.classList.remove(...activeClasses, ...inactiveClasses);
            btn.classList.add(...(isActive ? activeClasses : inactiveClasses));
        });
    };

    recordLimitBtns.forEach((btn) => {
        btn.addEventListener("click", () => {
            applyRecordsLimit(Number(btn.dataset.recordsLimit || 3));
        });
    });

    applyRecordsLimit(3);
});
