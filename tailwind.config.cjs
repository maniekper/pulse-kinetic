/** @type {import('tailwindcss').Config} */
module.exports = {
    // Ścieżki skanowane przez Tailwind pod kątem użytych klas (w tym własne pliki CSS)
    content: [
        "./assets/**/*.js",
        "./assets/**/*.css",
        "./templates/**/*.html.twig",
    ],

    // Tryb ciemny sterowany klasą .dark na elemencie nadrzędnym
    darkMode: "class",

    theme: {
        extend: {
            colors: {
                // --- Kolory główne / motyw dynamiczny (CSS variables) ---
                primary: "var(--theme-main)",
                "primary-dim": "var(--theme-dim)",
                "primary-container": "var(--theme-main)",
                "on-primary-container": "var(--theme-text)",

                // --- Powierzchnie (hierarchia od najciemniejszej do najjaśniejszej) ---
                "surface-container-lowest": "#000000",
                surface: "#0e0e0e",
                "surface-container-low": "#131313",
                "surface-container": "#1a1919",
                "surface-container-high": "#201f1f",
                "surface-container-highest": "#262626",

                // --- Teksty i obramowania ---
                "on-surface": "#ffffff",
                "on-surface-variant": "#adaaaa",
                outline: "#767575",
                "outline-variant": "#484847",

                // --- Stany semantyczne ---
                "error-container": "#b92902",
            },
            fontFamily: {
                // Typografia robocza i nagłówkowa Pulse Kinetic
                headline: ["Space Grotesk", "sans-serif"],
                body: ["Manrope", "sans-serif"],
                label: ["Manrope", "sans-serif"],
            },
        },
    },

    // Wtyczki Tailwind (formularze + container queries)
    plugins: [
        require("@tailwindcss/forms"),
        require("@tailwindcss/container-queries"),
    ],
};
