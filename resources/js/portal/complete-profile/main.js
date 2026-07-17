/**
 * Student portal — "Complete your profile" prompt entry point.
 *
 * Mounts the CompleteProfileModal SFC onto #complete-profile-app, seeded with
 * the JSON payload the server embedded in #complete-profile-data. Built by Vite
 * (@vitejs/plugin-vue) and loaded via @vite() from student::portal.dashboard.
 */
import { createApp } from 'vue';
import CompleteProfileModal from './CompleteProfileModal.vue';

const mountEl = document.getElementById('complete-profile-app');
if (mountEl) {
    const dataEl = document.getElementById('complete-profile-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[complete-profile] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(CompleteProfileModal, { initial }).mount(mountEl);
    }
}
