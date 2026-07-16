/**
 * Admin — per-module "Course FAQ" Vue island entry point.
 *
 * Mounts FaqManager onto #module-faq-app, seeded with the JSON payload the
 * server embedded in #module-faq-data (ModuleFaqManagerController::index).
 */
import { createApp } from 'vue';
import FaqManager from './FaqManager.vue';

const mountEl = document.getElementById('module-faq-app');
if (mountEl) {
    const dataEl = document.getElementById('module-faq-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[module-faq] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(FaqManager, { initial }).mount(mountEl);
    }
}
