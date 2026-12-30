import {
    defineConfig
} from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/chat.js',
                'resources/js/teacher-chat.js',
                'resources/js/sphere.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    test: {
        include: ['resources/js/**/*.test.js'],
    },
    server: {
        cors: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
