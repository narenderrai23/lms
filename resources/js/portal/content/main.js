/**
 * Student portal — Vue content viewer entry point.
 *
 * Mounts the ContentPage SFC onto #course-content-app, seeded with the JSON
 * payload the server embedded in #course-content-data. Built by Vite
 * (@vitejs/plugin-vue) and loaded via @vite() in
 * course::portal.courses.content-vue.
 */
import { createApp } from 'vue';
import ContentPage from './ContentPage.vue';

const mountEl = document.getElementById('course-content-app');
if (mountEl) {
    const dataEl = document.getElementById('course-content-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[content-vue] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(ContentPage, { initial }).mount(mountEl);
    }
}
