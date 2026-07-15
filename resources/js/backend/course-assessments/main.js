/**
 * Admin course editor — "Assessment Tests" Vue island entry point.
 *
 * Mounts the AssessmentsManager SFC onto #course-assessments-app, seeded with the
 * JSON payload the server embedded in #course-assessments-data (built by
 * Modules\Course\Services\CourseAssessmentsPayload). Coexists with any remaining
 * Livewire on the page — it owns only the #course-assessments-app subtree.
 */
import { createApp } from 'vue';
import AssessmentsManager from './AssessmentsManager.vue';

const mountEl = document.getElementById('course-assessments-app');
if (mountEl) {
    const dataEl = document.getElementById('course-assessments-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[course-assessments] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(AssessmentsManager, { initial }).mount(mountEl);
    }
}
