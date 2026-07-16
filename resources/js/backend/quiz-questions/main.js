/**
 * Admin — quiz "question bank" Vue island entry point.
 *
 * Mounts QuestionsManager onto #quiz-questions-app, seeded with the JSON payload
 * the server embedded in #quiz-questions-data (QuizQuestionsController::index).
 */
import { createApp } from 'vue';
import QuestionsManager from './QuestionsManager.vue';

const mountEl = document.getElementById('quiz-questions-app');
if (mountEl) {
    const dataEl = document.getElementById('quiz-questions-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[quiz-questions] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(QuestionsManager, { initial }).mount(mountEl);
    }
}
