import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
export default defineConfig({
    plugins: [
        laravel({
            // Every entry here must be @vite()'d by a Blade view — Vite has no
            // other way to reach the browser. Anything else just bloats the build.
            input: [
                'resources/sass/app-backend.scss',

                // Student portal — Vue content viewer (SFC build).
                'resources/js/portal/content/main.js',

                // Student portal — "Complete your profile" prompt Vue island (SFC build).
                'resources/js/portal/complete-profile/main.js',

                // Admin course editor — "Modules & Content" Vue island (SFC build).
                'resources/js/backend/course-modules/main.js',

                // Admin course editor — "Reels" Vue island (SFC build).
                'resources/js/backend/course-reels/main.js',

                // Admin course editor — "Enrolled Students" Vue island (SFC build).
                'resources/js/backend/course-enrollments/main.js',

                // Admin course editor — "Assessment Tests" Vue island (SFC build).
                'resources/js/backend/course-assessments/main.js',

                // Admin — "Enroll a student" form Vue island (SFC build).
                'resources/js/backend/enrollment-form/main.js',

                // Admin — "Assessment Test retakes" Vue island (SFC build).
                'resources/js/backend/quiz-retakes/main.js',

                // Admin — quiz "question bank" Vue island (SFC build).
                'resources/js/backend/quiz-questions/main.js',

                // Admin — per-module "Course FAQ" Vue island (SFC build).
                'resources/js/backend/module-faq/main.js',

                // Admin — Backup manager Vue island (migrated from Livewire).
                'resources/js/backend/backup/main.js',

                // Admin — "Content Coverage Report" Vue island (SFC build).
                'resources/js/backend/content-coverage/main.js',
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
