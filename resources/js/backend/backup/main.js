/**
 * Admin — Backup Manager Vue island entry point.
 *
 * Mounts BackupManager onto #backup-app, seeded with the JSON payload the
 * server embedded in #backup-data (BackupController::index).
 */
import { createApp } from 'vue';
import BackupManager from './BackupManager.vue';

const mountEl = document.getElementById('backup-app');
if (mountEl) {
    const dataEl = document.getElementById('backup-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[backup] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(BackupManager, { initial }).mount(mountEl);
    }
}
