/**
 * Admin — "Assessment Test retakes" Vue island entry point.
 *
 * Mounts RetakesManager onto #quiz-retakes-app, seeded with the JSON payload the
 * server embedded in #quiz-retakes-data (QuizRetakesController::index).
 */
import { createApp } from 'vue';
import RetakesManager from './RetakesManager.vue';

const mountEl = document.getElementById('quiz-retakes-app');
if (mountEl) {
    const dataEl = document.getElementById('quiz-retakes-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[quiz-retakes] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(RetakesManager, { initial }).mount(mountEl);
    }
}
