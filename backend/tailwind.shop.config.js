/**
 * Config Tailwind untuk halaman toko, admin, login & register
 * (pengganti Tailwind Play CDN). Tetap Tailwind v3 seperti CDN, dan
 * sengaja TANPA @tailwindcss/forms supaya tampilan input tidak berubah.
 * Halaman Breeze (layouts/guest) tetap pakai tailwind.config.js.
 *
 * Warna token mengacu ke CSS variable di resources/css/shop.css.
 * shortcut: token pakai var() sehingga modifier opacity (bg-ink/50) tidak jalan; ubah ke format rgb channel kalau butuh.
 */
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                montserrat: ['Montserrat', 'sans-serif'],
                inter: ['Inter', 'sans-serif'],
            },
            colors: {
                ink: { DEFAULT: 'var(--color-ink)', soft: 'var(--color-ink-soft)' },
                muted: 'var(--color-muted)',
                subtle: 'var(--color-subtle)',
                line: { DEFAULT: 'var(--color-line)', strong: 'var(--color-line-strong)' },
                canvas: 'var(--color-canvas)',
                surface: { DEFAULT: 'var(--color-surface)', muted: 'var(--color-surface-muted)' },
                success: 'var(--color-success)',
                warning: 'var(--color-warning)',
                danger: 'var(--color-danger)',
                info: 'var(--color-info)',
            },
        },
    },

    plugins: [],
};
