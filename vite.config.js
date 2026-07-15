import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app-frontend.css',
                'resources/js/app-frontend.js',

                'resources/sass/app-backend.scss',
                'resources/js/app-backend.js',

                // Student portal — Vue content viewer (SFC build).
                'resources/js/portal/content/main.js',

                // Admin course editor — "Modules & Content" Vue island (SFC build).
                'resources/js/backend/course-modules/main.js',

                // Admin course editor — "Reels" Vue island (SFC build).
                'resources/js/backend/course-reels/main.js',

                // Admin course editor — "Enrolled Students" Vue island (SFC build).
                'resources/js/backend/course-enrollments/main.js',

                // Admin course editor — "Assessment Tests" Vue island (SFC build).
                'resources/js/backend/course-assessments/main.js',
            ],
            refresh: [
                'app/View/Components/**',
                'lang/**',
                'resources/lang/**',
                'resources/views/**',
                'resources/routes/**',
                'routes/**',
                'Modules/**/Resources/lang/**',
                'Modules/**/Resources/views/**/*.blade.php',
            ],
        }),
        vue(),
    ],
});
