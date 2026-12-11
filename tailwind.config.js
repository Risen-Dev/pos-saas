import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";

const tone = (name) => `rgb(var(--gp-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./resources/js/**/*.js",
        "./app/Http/Controllers/**/*.php",
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.vue",
        "./resources/js/**/*.jsx",
    ],

    theme: {
        extend: {
            // === TYPOGRAPHY ===
            // Satu keluarga huruf: Geist untuk UI & judul, Geist Mono (angka tabular) untuk nominal.
            fontFamily: {
                heading: ["Geist", ...defaultTheme.fontFamily.sans],
                sans: ["Geist", ...defaultTheme.fontFamily.sans],
                body: ["Geist", ...defaultTheme.fontFamily.sans],
                // Nominal & SKU memakai Geist dengan angka tabular (lihat .font-mono di app.css).
                mono: ["Geist", ...defaultTheme.fontFamily.sans],
            },

            // === COLOR TOKENS ===
            // Sumber tunggal ada di resources/css/app.css (:root --gp-*).
            // Nama lama (pos-*, primary-*, ink-*, surface-*, border-*) dipertahankan
            // sebagai alias agar seluruh view ikut palet baru tanpa ganti kelas.
            colors: {
                brand: {
                    forest: tone("forest"),
                    "forest-hover": tone("forest-hover"),
                    lime: tone("lime"),
                    "lime-soft": tone("lime-soft"),
                },
                pos: {
                    canvas: tone("canvas"),
                    surface: tone("surface"),
                    primary: tone("forest"),
                    "primary-hover": tone("forest-hover"),
                    "primary-soft": tone("green-50"),
                    "primary-soft-hover": tone("green-100"),
                    "primary-strong": tone("forest"),
                    ink: tone("ink"),
                    "ink-strong": tone("ink"),
                    muted: tone("muted"),
                    label: tone("muted"),
                    hover: tone("surface-hover"),
                    border: tone("line"),
                    "border-soft": tone("line"),
                    "border-hover": tone("line-strong"),
                    focus: tone("green-600"),
                    "warning-soft": tone("warning-soft"),
                    "warning-ink": tone("warning-ink"),
                    "danger-soft": tone("danger-soft"),
                    "danger-ink": tone("danger-ink"),
                },
                primary: {
                    900: tone("forest"),
                    700: tone("forest-hover"),
                    600: tone("green-600"),
                    500: tone("green-500"),
                    100: tone("green-100"),
                    50: tone("green-50"),
                },
                accent: {
                    700: tone("warning-ink"),
                    500: tone("warning"),
                    100: tone("warning-soft"),
                },
                ink: {
                    900: tone("ink"),
                    700: tone("ink-soft"),
                    500: tone("muted"),
                    300: tone("line-strong"),
                    400: tone("subtle"),
                },
                surface: {
                    0: tone("surface"),
                    100: tone("canvas"),
                },
                border: {
                    DEFAULT: tone("line"),
                    200: tone("line"),
                },
                semantic: {
                    success: tone("green-500"),
                    warning: tone("warning"),
                    danger: tone("danger"),
                    info: tone("info"),
                },
            },

            // === SPACING BASE UNIT 4px ===
            spacing: {
                1: "4px",
                2: "8px",
                3: "12px",
                4: "16px",
                5: "20px",
                6: "24px",
                8: "32px",
                10: "40px",
                12: "48px",
                16: "64px",
                20: "80px",
                24: "96px",
            },

            // === BORDER RADIUS ===
            borderRadius: {
                sm: "8px", // Input, badge kecil
                md: "12px", // Button, card kecil
                lg: "18px", // Card utama, modal
                xl: "20px", // Kartu besar
                "2xl": "24px", // Panel hero
                full: "999px", // Pill, FAB, Avatar
            },

            // === BOX SHADOW ===
            boxShadow: {
                sm: "0 1px 2px rgb(var(--gp-ink) / 0.05)",
                md: "0 10px 24px -12px rgb(var(--gp-forest) / 0.28)",
                lg: "0 24px 48px -20px rgb(var(--gp-forest) / 0.35)",
            },

            // === BREAKPOINTS ===
            screens: {
                sm: "360px", // Mobile
                md: "768px", // Tablet
                lg: "1024px", // Laptop
                xl: "1440px", // Desktop
            },

            // === CONTAINER MAX-WIDTHS ===
            maxWidth: {
                tablet: "720px",
                laptop: "1080px",
                desktop: "1680px",
                "content-desktop": "1060px",
                "modal-sm": "480px",
                "modal-lg": "720px",
            },
        },
    },

    plugins: [forms],
};
