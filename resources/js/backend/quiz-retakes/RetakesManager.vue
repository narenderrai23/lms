<script setup>
/**
 * Assessment Test retakes — admin manager (migrated off the Livewire
 * course.admin-retakes-manager component).
 *
 * One row per student who could retake a test; "Manage" expands an inline panel
 * to grant a retake or revoke a pending one. Bootstrap 5 markup, matching the
 * Blade view this replaced.
 *
 * The server still owns authorization: `canEdit` only hides the controls, and
 * QuizRetakesController re-checks `edit_courses` on every grant/revoke.
 */
import { ref, reactive, computed, watch } from 'vue';
import { request } from '../lib/api.js';

const props = defineProps({
    initial: { type: Object, required: true },
});

const L = props.initial.labels;
const canEdit = props.initial.canEdit;

const rows = ref(props.initial.rows || []);
const search = ref('');
const notice = ref(null);
const loading = ref(false);

// Inline manage panel — one student open at a time.
const managingStudentId = ref(null);
const managed = ref(null);          // { quizzes, grants }
const managedLoading = ref(false);

const form = reactive({ quiz_id: '', note: '' });
const errors = reactive({});
const granting = ref(false);

const empty = computed(() => rows.value.length === 0);

function url(template, id) {
    return template.replace('__ID__', String(id));
}

function clearErrors() {
    for (const k of Object.keys(errors)) delete errors[k];
}

// ── Live search ───────────────────────────────────────────────────────────
// Debounced to match the original wire:model.live.debounce.400ms. A newer
// keystroke must win even if an older request resolves later, hence the token.
let searchTimer = null;
let searchToken = 0;

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(async () => {
        const token = ++searchToken;
        loading.value = true;
        try {
            const q = encodeURIComponent(search.value);
            const data = await request(`${props.initial.urls.rows}?q=${q}`, { method: 'GET' });
            if (token !== searchToken) return;   // a later keystroke already won
            rows.value = data.rows || [];
            // The open panel may have been filtered away.
            if (managingStudentId.value && !rows.value.some((r) => r.id === managingStudentId.value)) {
                closeManage();
            }
        } catch (e) {
            // Leave the last good rows on screen rather than blanking the table.
        } finally {
            if (token === searchToken) loading.value = false;
        }
    }, 400);
});

// ── Manage panel ──────────────────────────────────────────────────────────
async function manage(studentId) {
    form.quiz_id = '';
    form.note = '';
    clearErrors();
    managingStudentId.value = studentId;
    managed.value = null;
    managedLoading.value = true;
    try {
        managed.value = await request(url(props.initial.urls.managed, studentId), { method: 'GET' });
    } catch (e) {
        managingStudentId.value = null;
    } finally {
        managedLoading.value = false;
    }
}

function closeManage() {
    managingStudentId.value = null;
    managed.value = null;
    form.quiz_id = '';
    form.note = '';
    clearErrors();
}

async function refreshRows() {
    const q = encodeURIComponent(search.value);
    const data = await request(`${props.initial.urls.rows}?q=${q}`, { method: 'GET' });
    rows.value = data.rows || [];
}

async function grant() {
    if (!managingStudentId.value) return;
    clearErrors();
    granting.value = true;
    try {
        const data = await request(props.initial.urls.grant, {
            body: {
                student_id: managingStudentId.value,
                quiz_id: form.quiz_id,
                note: form.note || null,
            },
        });
        notice.value = data.notice;
        form.quiz_id = '';
        form.note = '';
        // Counts and history both moved.
        await Promise.all([refreshRows(), manageRefresh()]);
    } catch (e) {
        Object.assign(errors, e.errors || {});
        if (!e.errors || !Object.keys(e.errors).length) notice.value = null;
    } finally {
        granting.value = false;
    }
}

async function manageRefresh() {
    if (!managingStudentId.value) return;
    managed.value = await request(url(props.initial.urls.managed, managingStudentId.value), { method: 'GET' });
}

async function revoke(grantId) {
    if (!window.confirm(L.confirm_revoke_retake)) return;
    try {
        const data = await request(url(props.initial.urls.revoke, grantId), { method: 'DELETE' });
        notice.value = data.notice;
        await Promise.all([refreshRows(), manageRefresh()]);
    } catch (e) {
        notice.value = null;
    }
}

function firstError(field) {
    const e = errors[field];
    return Array.isArray(e) ? e[0] : e || null;
}
</script>

<template>
    <div class="lms-admin-retakes">
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = null" aria-label="Close"></button>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h5 class="mb-0"><i class="ti ti-refresh"></i> {{ L.title }}</h5>
                <div class="ms-auto" style="max-width: 260px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="ti ti-search"></i></span>
                        <input type="text" v-model="search" class="form-control"
                               :placeholder="L.search_students + '…'" autocomplete="off">
                    </div>
                </div>
            </div>

            <div class="card-body">
                <p class="text-muted">
                    <i class="ti ti-info-circle"></i> {{ L.help }}
                </p>

                <div v-if="empty" class="alert alert-light border mb-0">
                    <i class="ti ti-info-circle"></i>
                    {{ search !== '' ? L.no_students_match : L.no_students_with_tests }}
                </div>

                <div v-else class="table-responsive" :style="{ opacity: loading ? 0.6 : 1 }">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ L.student }}</th>
                                <th class="text-center">{{ L.available_tests }}</th>
                                <th class="text-center">{{ L.pending_retakes }}</th>
                                <th class="text-end">{{ L.action }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="row in rows" :key="row.id">
                                <tr :class="{ 'table-active': managingStudentId === row.id }">
                                    <td>
                                        <i class="ti ti-user me-1 text-muted"></i>{{ row.name }}
                                        <small v-if="row.enrollment_number" class="text-muted">({{ row.enrollment_number }})</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">{{ row.tests }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span v-if="row.pending > 0" class="badge bg-warning text-dark">{{ row.pending }}</span>
                                        <span v-else class="text-muted">—</span>
                                    </td>
                                    <td class="text-end">
                                        <button v-if="managingStudentId === row.id" type="button"
                                                class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"
                                                @click="closeManage">
                                            <i class="ti ti-x"></i>{{ L.close }}
                                        </button>
                                        <button v-else type="button"
                                                class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                                                @click="manage(row.id)">
                                            <i class="ti ti-refresh"></i>{{ L.manage_retakes }}
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="managingStudentId === row.id" class="bg-body-tertiary">
                                    <td colspan="4" class="p-3">
                                        <div v-if="managedLoading" class="text-muted small">
                                            <i class="ti ti-loader-2"></i> …
                                        </div>

                                        <template v-else-if="managed">
                                            <form v-if="canEdit" class="row g-2 align-items-end mb-3" @submit.prevent="grant">
                                                <div class="col-12 col-md-6">
                                                    <label class="form-label text-muted mb-1">{{ L.assessment_test }}</label>
                                                    <select v-model="form.quiz_id" class="form-select form-select-sm"
                                                            :class="{ 'is-invalid': firstError('quiz_id') }">
                                                        <option value="">{{ L.select }}…</option>
                                                        <option v-for="q in managed.quizzes" :key="q.id" :value="q.id">{{ q.label }}</option>
                                                    </select>
                                                    <div v-if="firstError('quiz_id')" class="text-danger small">{{ firstError('quiz_id') }}</div>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="form-label text-muted mb-1">{{ L.note }}
                                                        <span class="text-muted">({{ L.optional }})</span></label>
                                                    <input type="text" v-model="form.note" maxlength="255"
                                                           class="form-control form-control-sm" :placeholder="L.retake_note_ph">
                                                </div>
                                                <div class="col-12 col-md-2">
                                                    <button type="submit" :disabled="granting"
                                                            class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                                                        <i class="ti ti-plus"></i>{{ L.grant }}
                                                    </button>
                                                </div>
                                            </form>

                                            <div class="fw-semibold small mb-2">
                                                <i class="ti ti-history"></i> {{ L.retake_history }}
                                            </div>

                                            <div v-if="!managed.grants.length" class="text-muted small">{{ L.no_retakes_for_student }}</div>

                                            <div v-else class="list-group">
                                                <div v-for="g in managed.grants" :key="g.id"
                                                     class="list-group-item d-flex justify-content-between align-items-start gap-2 py-2">
                                                    <div class="min-w-0">
                                                        <div class="fw-semibold">{{ g.quizTitle }}</div>
                                                        <small v-if="g.courseTitle" class="text-muted d-block">{{ g.courseTitle }}</small>
                                                        <small class="text-muted d-block mt-1">
                                                            <span class="badge" :class="g.grantedByType === 'trainer' ? 'bg-info' : 'bg-secondary'">
                                                                {{ g.grantedByType.charAt(0).toUpperCase() + g.grantedByType.slice(1) }}
                                                            </span>
                                                            {{ g.grantedByName }}
                                                            · {{ L.granted_on }}: {{ g.grantedOn }}
                                                        </small>
                                                        <small v-if="g.note" class="d-block mt-1">
                                                            <i class="ti ti-message-2 me-1 text-muted"></i>{{ g.note }}
                                                        </small>
                                                    </div>
                                                    <div class="flex-shrink-0 text-end">
                                                        <span v-if="g.consumed" class="badge bg-success" :title="g.consumedAt">
                                                            <i class="ti ti-check"></i> {{ L.used_badge }}
                                                        </span>
                                                        <template v-else>
                                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle mb-1 d-inline-block">
                                                                <i class="ti ti-clock"></i> {{ L.pending_badge }}
                                                            </span>
                                                            <div v-if="canEdit">
                                                                <button type="button"
                                                                        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                                                        @click="revoke(g.id)">
                                                                    <i class="ti ti-x"></i>{{ L.revoke }}
                                                                </button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
