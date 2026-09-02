<script setup>
/**
 * Backup Manager — Vue island (migrated from Livewire BackupManager).
 *
 * Replaces wire:poll with a plain setInterval that hits /admin/backups/status
 * every 5 s while a backup job is running. Create and Delete call their own
 * JSON endpoints. Download is still a plain <a href> (binary stream).
 *
 * Bootstrap 5 + Tabler Icons — matching the rest of the backend UI.
 */
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { request } from '../lib/api.js';

const props = defineProps({
    initial: { type: Object, required: true },
});

const L          = props.initial.labels;
const canCreate  = ref(props.initial.canCreate);
const canDelete  = ref(props.initial.canDelete);
const demoMode   = props.initial.demoMode;

const backups    = ref(props.initial.backups ?? []);
const running    = ref(props.initial.running ?? false);
const lastResult = ref(props.initial.lastResult ?? null);

// Which kind of backup to run: full | database | files (see RunBackupJob::TYPES).
const types       = props.initial.types ?? [];
const backupType  = ref(props.initial.defaultType ?? 'full');
const runningType = ref(props.initial.runningType ?? null);

const notice     = ref(null);
const error      = ref(null);
const creating   = ref(false);
const deletingFile = ref(null);   // file_name of the row being deleted

// ── URL helpers ──────────────────────────────────────────────────────────────

function urlFor(template, fileName) {
    return template.replace('__FILE__', encodeURIComponent(fileName));
}

// ── Polling (replaces wire:poll.5s) ──────────────────────────────────────────

let pollTimer = null;

function startPolling() {
    if (pollTimer) return;
    pollTimer = setInterval(pollStatus, 5000);
}

function stopPolling() {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

async function pollStatus() {
    try {
        const data = await request(props.initial.urls.status, { method: 'GET' });
        running.value     = data.running;
        runningType.value = data.runningType ?? null;
        lastResult.value  = data.lastResult;
        backups.value     = data.backups ?? backups.value;

        if (!data.running) stopPolling();
    } catch (e) {
        // Silently ignore transient poll failures — the interval will retry.
    }
}

// Watch running state: start/stop the interval automatically.
import { watch } from 'vue';

watch(running, (val) => {
    if (val) startPolling();
    else     stopPolling();
}, { immediate: true });

onUnmounted(stopPolling);

// ── Actions ──────────────────────────────────────────────────────────────────

async function createBackup() {
    notice.value = null;
    error.value  = null;
    creating.value = true;

    try {
        const data = await request(props.initial.urls.store, {
            method: 'POST',
            body: { type: backupType.value },
        });
        notice.value      = data.notice ?? null;
        error.value       = data.error  ?? null;
        runningType.value = data.runningType ?? backupType.value;
        running.value     = true;        // optimistic — start spinner + polling
    } catch (e) {
        error.value = e.data?.error ?? e.message;
    } finally {
        creating.value = false;
    }
}

async function deleteBackup(fileName) {
    if (!window.confirm(L.confirm_delete)) return;

    notice.value = null;
    error.value  = null;
    deletingFile.value = fileName;

    try {
        const data = await request(urlFor(props.initial.urls.destroy, fileName), { method: 'DELETE' });
        notice.value  = data.notice  ?? null;
        backups.value = data.backups ?? backups.value;
    } catch (e) {
        error.value = e.data?.error ?? e.message;
    } finally {
        deletingFile.value = null;
    }
}

// ── Computed helpers ─────────────────────────────────────────────────────────

const createDisabled = computed(() => running.value || creating.value || demoMode);

/** Label of the type currently running, or null when we don't know it. */
const runningLabel = computed(() => {
    const match = types.find((t) => t.value === runningType.value);
    return match ? match.label : null;
});

/** Progress text — names the running kind when we know it. */
const inProgressText = computed(() =>
    runningLabel.value && L.in_progress_typed
        ? L.in_progress_typed.replace(':type', runningLabel.value)
        : L.in_progress
);
</script>

<template>
    <div>
        <!-- Success notice -->
        <div v-if="notice"
             class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2"
             role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = null" aria-label="Close"></button>
        </div>

        <!-- Error notice -->
        <div v-if="error"
             class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 py-2"
             role="alert">
            <i class="ti ti-alert-triangle"></i>
            <div>{{ error }}</div>
            <button type="button" class="btn-close" @click="error = null" aria-label="Close"></button>
        </div>

        <div class="card">
            <!-- Card header -->
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0 d-flex align-items-center">
                    <i class="ti ti-archive me-2"></i>{{ L.title }}
                </h5>

                <div v-if="canCreate" class="d-flex align-items-center gap-2">
                    <label for="backup-type" class="visually-hidden">{{ L.type }}</label>
                    <select id="backup-type"
                            v-model="backupType"
                            class="form-select form-select-sm w-auto"
                            :disabled="createDisabled"
                            :title="L.type"
                            :aria-label="L.type">
                        <option v-for="t in types" :key="t.value" :value="t.value">{{ t.label }}</option>
                    </select>

                    <button type="button"
                            class="btn btn-primary d-flex align-items-center"
                            :disabled="createDisabled"
                            @click="createBackup">
                        <template v-if="creating">
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                            {{ L.queuing }}
                        </template>
                        <template v-else>
                            <i class="ti ti-circle-plus me-2"></i>{{ L.create }}
                        </template>
                    </button>
                </div>
            </div>

            <div class="card-body">
                <!-- Running banner (replaces wire:poll block) -->
                <div v-if="running"
                     class="alert alert-info d-flex align-items-center gap-2"
                     role="status">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <div>{{ inProgressText }}</div>
                </div>

                <!-- Last-result banner -->
                <div v-else-if="lastResult"
                     class="alert d-flex align-items-center gap-2"
                     :class="lastResult.ok ? 'alert-success' : 'alert-danger'"
                     role="status">
                    <i class="ti" :class="lastResult.ok ? 'ti-circle-check' : 'ti-alert-triangle'"></i>
                    <div>
                        {{ lastResult.message }}
                        <small class="text-muted">— {{ lastResult.at }}</small>
                    </div>
                </div>

                <!-- Backup table -->
                <div class="row mt-2">
                    <div class="col">
                        <div v-if="backups.length" class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ L.file }}</th>
                                        <th>{{ L.size }}</th>
                                        <th>{{ L.date }}</th>
                                        <th>{{ L.age }}</th>
                                        <th class="text-end">{{ L.action }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(backup, index) in backups" :key="backup.file_name">
                                        <td>{{ index + 1 }}</td>
                                        <td>{{ backup.file_name }}</td>
                                        <td>{{ backup.file_size }}</td>
                                        <td>{{ backup.date_created }}</td>
                                        <td>{{ backup.date_ago }}</td>
                                        <td class="text-end">
                                            <a :href="urlFor(initial.urls.download, backup.file_name)"
                                               class="btn btn-primary btn-sm m-1"
                                               :title="L.download">
                                                <i class="ti ti-cloud-download"></i>&nbsp;{{ L.download }}
                                            </a>

                                            <button v-if="canDelete"
                                                    type="button"
                                                    class="btn btn-danger btn-sm m-1"
                                                    :disabled="deletingFile === backup.file_name"
                                                    :title="L.delete"
                                                    @click="deleteBackup(backup.file_name)">
                                                <span v-if="deletingFile === backup.file_name"
                                                      class="spinner-border spinner-border-sm me-1"
                                                      role="status" aria-hidden="true"></span>
                                                <i v-else class="ti ti-trash"></i>&nbsp;{{ L.delete }}
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-else class="text-center py-4">
                            <p class="mb-0">{{ L.no_backups }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
