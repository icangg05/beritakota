import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Frontend publik (Blade biasa)
                'resources/css/app.css',
                'resources/js/app.js',
                // Ikon Font Awesome saja, untuk halaman galat 5xx (layouts/darurat) yang tidak memuat app.js
                'resources/js/ikon.js',
                // Panel admin (Livewire)
                'resources/css/admin.css',
                'resources/js/admin.js',
            ],
            refresh: true,
            // Font (Exo 2, Instrument Serif) di-host sendiri di public/fonts dan dimuat lewat @font-face
            // di app.css / admin.css, tanpa request ke layanan font luar saat halaman dibuka.
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
