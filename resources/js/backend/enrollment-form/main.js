/**
 * Admin "Enroll a student" form — Vue island entry point.
 *
 * Mounts EnrollForm onto #enrollment-form-app, seeded with the JSON payload the
 * server embedded in #enrollment-form-data (EnrollmentsController::createFormPayload).
 */
import { createApp } from 'vue';
import EnrollForm from './EnrollForm.vue';

const mountEl = document.getElementById('enrollment-form-app');
if (mountEl) {
    const dataEl = document.getElementById('enrollment-form-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[enrollment-form] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(EnrollForm, { initial }).mount(mountEl);
    }
}
