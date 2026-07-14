/**
 * Admin course editor — "Modules & Content" Vue island entry point.
 *
 * Mounts the ModulesManager SFC onto #course-modules-app, seeded with the JSON
 * payload the server embedded in #course-modules-data (built by
 * Modules\Course\Services\CourseModulesPayload). Built by Vite
 * (@vitejs/plugin-vue) and loaded via @vite() in the course show page.
 *
 * This tab was migrated off Livewire; the other course-editor tabs (reels /
 * students / assessments) are still Livewire for now, so this island coexists
 * with Livewire on the same page — it owns only the #course-modules-app subtree.
 */
import { createApp } from 'vue';
import ModulesManager from './ModulesManager.vue';

const mountEl = document.getElementById('course-modules-app');
if (mountEl) {
    const dataEl = document.getElementById('course-modules-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[course-modules] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(ModulesManager, { initial }).mount(mountEl);
    }
}
