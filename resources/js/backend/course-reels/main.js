/**
 * Admin course editor — "Reels" Vue island entry point.
 *
 * Mounts the ReelsManager SFC onto #course-reels-app, seeded with the JSON
 * payload the server embedded in #course-reels-data (built by
 * Modules\Course\Services\CourseReelsPayload). Coexists with the still-Livewire
 * tabs on the same page — it owns only the #course-reels-app subtree.
 */
import { createApp } from 'vue';
import ReelsManager from './ReelsManager.vue';

const mountEl = document.getElementById('course-reels-app');
if (mountEl) {
    const dataEl = document.getElementById('course-reels-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[course-reels] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(ReelsManager, { initial }).mount(mountEl);
    }
}
