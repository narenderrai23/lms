/**
 * Admin course editor — "Enrolled Students" Vue island entry point.
 *
 * Mounts the EnrollmentsManager SFC onto #course-enrollments-app, seeded with the
 * JSON payload the server embedded in #course-enrollments-data (built by
 * Modules\Course\Services\CourseEnrollmentsPayload). Coexists with the remaining
 * Livewire tabs — it owns only the #course-enrollments-app subtree.
 */
import { createApp } from 'vue';
import EnrollmentsManager from './EnrollmentsManager.vue';

const mountEl = document.getElementById('course-enrollments-app');
if (mountEl) {
    const dataEl = document.getElementById('course-enrollments-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[course-enrollments] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(EnrollmentsManager, { initial }).mount(mountEl);
    }
}
