/**
 * Admin — "Content Coverage Report" Vue island entry point.
 *
 * Mounts the CoverageReport SFC onto #content-coverage-app, seeded with the JSON
 * payload the server embedded in #content-coverage-data (built by
 * Modules\Course\Http\Controllers\Backend\ContentCoverageReportController).
 *
 * The payload carries the entire report, so every filter is applied in the
 * browser and nothing round-trips.
 */
import { createApp } from 'vue';
import CoverageReport from './CoverageReport.vue';

const mountEl = document.getElementById('content-coverage-app');
if (mountEl) {
    const dataEl = document.getElementById('content-coverage-data');
    let initial = null;
    try {
        initial = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('[content-coverage] failed to parse initial payload', e);
    }
    if (initial) {
        createApp(CoverageReport, { initial }).mount(mountEl);
    }
}
