import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                google('Inter', {
                    weights: [100, 200, 300, 400, 500, 600, 700, 800, 900],
                    styles: ['normal', 'italic'],
                    display: 'swap',
                    preload: [
                        { weight: 400 },
                        { weight: 700 }
                    ],
                    fallbacks: ['system-ui', 'sans-serif'],
                    optimizedFallbacks: false
                }),
                google('Comfortaa', {
                    weights: [300, 400, 500, 600, 700],
                    styles: ['normal', 'italic'],
                    display: 'swap',
                    preload: [
                        { weight: 600 },
                    ],
                    fallbacks: ['system-ui', 'sans-serif'],
                    optimizedFallbacks: false
                })
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
