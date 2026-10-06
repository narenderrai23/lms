<script setup>
/**
 * "Assessment Tests" island — the Vue rewrite of the Livewire AssessmentsManager.
 * Create / edit / delete quizzes (module-scoped or course-level) without a page
 * reload; question-bank management stays on its own page. The add/edit form is a
 * Bootstrap modal. Also opens preselected from the modules tab's per-module
 * "Add Assessment Test" button via the window 'lms:add-assessment' event.
 */
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import { request } from '../lib/api.js';

const props = defineProps({ initial: { type: Object, required: true } });

const urls = props.initial.urls;
const can = props.initial.can || { edit: false };
const modules = props.initial.modules || [];
const assessments = ref(props.initial.assessments || []);
const summary = ref(props.initial.summary || {});
const notice = ref('');

/* ── Modal form ───────────────────────────────────────────────────────── */
const modalEl = ref(null);
let modalInstance = null;

const editingId = ref(null); // null = add
const editingUpdateUrl = ref(null);
const editingOrigModuleId = ref(null);
const saving = ref(false);
const errors = ref({});

const blankForm = () => ({
    title: '',
    module_id: '',
    pass: 70,
    questionCount: null,
    timeLimit: null,
    instructions: '',
    published: true,
    shuffleQ: true,
    shuffleO: true,
});
const form = reactive(blankForm());

function assign(target, src) { Object.keys(src).forEach((k) => { target[k] = src[k]; }); }

// Modules selectable as scope: those without a quiz, plus (on edit) the one the
// edited quiz already occupies.
const moduleOptions = computed(
    () => modules.filter((m) => !m.hasQuiz || m.id === editingOrigModuleId.value),
);

// One course-wise (final) assessment per course; it stays selectable while editing it.
const hasFinal = computed(() => assessments.value.some((a) => a.scope === 'course'));
const editingIsFinal = computed(
    () => editingId.value !== null && assessments.value.some((a) => a.id === editingId.value && a.scope === 'course'),
);

function bsModal() {
    if (!modalInstance && window.bootstrap && modalEl.value) {
        modalInstance = window.bootstrap.Modal.getOrCreateInstance(modalEl.value);
    }
    return modalInstance;
}

function openAdd(moduleId = null) {
    assign(form, blankForm());
    if (moduleId) { form.module_id = moduleId; }
    editingId.value = null;
    editingUpdateUrl.value = null;
    editingOrigModuleId.value = null;
    errors.value = {};
    bsModal()?.show();
}

function openAddFinal() {
    openAdd();
    form.title = 'Final Assessment';
    form.module_id = '';
}

function openEdit(row) {
    assign(form, {
        title: row.title,
        module_id: row.moduleId || '',
        pass: row.passPercentage,
        questionCount: row.questionCount,
        timeLimit: row.timeLimit,
        instructions: row.instructions || '',
        published: row.isPublished,
        shuffleQ: row.shuffleQuestions,
        shuffleO: row.shuffleOptions,
    });
    editingId.value = row.id;
    editingUpdateUrl.value = row.updateUrl;
    editingOrigModuleId.value = row.moduleId || null;
    errors.value = {};
    bsModal()?.show();
}

function applyResult(data) {
    if (data.assessments) { assessments.value = data.assessments; }
    if (data.summary) { summary.value = data.summary; }
    if (data.notice) { notice.value = data.notice; }
}

async function save() {
    saving.value = true;
    errors.value = {};
    const body = {
        title: form.title,
        course_module_id: form.module_id || null,
        instructions: form.instructions || null,
        pass_percentage: form.pass,
        time_limit_minutes: form.timeLimit || null,
        question_count: form.questionCount || null,
        shuffle_questions: form.shuffleQ,
        shuffle_options: form.shuffleO,
        is_published: form.published,
    };
    try {
        const data = editingId.value
            ? await request(editingUpdateUrl.value, { method: 'PUT', body })
            : await request(urls.quizStore, { method: 'POST', body });
        applyResult(data);
        bsModal()?.hide();
    } catch (e) {
        errors.value = e.errors || {};
        if (!e.status) { console.error(e); }
    } finally {
        saving.value = false;
    }
}

async function deleteQuiz(row) {
    if (!window.confirm('Delete this assessment test? This cannot be undone.')) { return; }
    try {
        const data = await request(row.deleteUrl, { method: 'DELETE' });
        applyResult(data);
    } catch (e) {
        console.error(e);
        window.alert('Could not delete the assessment test.');
    }
}

/* ── Cross-tab open (from the modules tab's per-module button) ─────────── */
function onExternalAdd(e) {
    openAdd(e.detail && e.detail.moduleId ? Number(e.detail.moduleId) : null);
}

onMounted(() => {
    if (modalEl.value) {
        // Clear form state whenever the popup is dismissed (×, Cancel, backdrop, Esc).
        modalEl.value.addEventListener('hidden.bs.modal', () => {
            editingId.value = null;
            editingUpdateUrl.value = null;
            editingOrigModuleId.value = null;
            errors.value = {};
        });
    }
    window.addEventListener('lms:add-assessment', onExternalAdd);
});
onBeforeUnmount(() => {
    window.removeEventListener('lms:add-assessment', onExternalAdd);
});
</script>

<template>
    <div class="lms-assessments-manager">
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = ''"></button>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <h5 class="mb-0 d-inline-flex align-items-center gap-2"><i class="ti ti-clipboard-check"></i> Assessment Tests</h5>
                <div class="ms-auto d-flex gap-2">
                    <button v-if="can.edit && !hasFinal" class="btn btn-warning btn-sm" type="button" @click="openAddFinal()"
                            title="One test covering all modules of this course">
                        <i class="ti ti-award"></i> Add Final Assessment (all modules)
                    </button>
                    <button v-if="can.edit" class="btn btn-success btn-sm" type="button" @click="openAdd()">
                        <i class="ti ti-plus"></i> Add Assessment Test
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div v-if="!assessments.length" class="alert alert-info mb-0">
                    <i class="ti ti-info-circle"></i> No assessment tests yet.
                </div>
                <template v-else>
                    <!-- Summary tiles -->
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-lg-3">
                            <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#eef2ff;color:#6366f1;"><i class="ti ti-clipboard-check"></i></span>
                                <span class="lh-sm"><strong class="d-block">{{ summary.testCount }}</strong><small class="text-muted">Assessment tests</small></span>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#ecfeff;color:#06b6d4;"><i class="ti ti-help"></i></span>
                                <span class="lh-sm"><strong class="d-block">{{ summary.totalQuestions }}</strong><small class="text-muted">Total questions</small></span>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#fff7ed;color:#f97316;"><i class="ti ti-dice"></i></span>
                                <span class="lh-sm"><strong class="d-block">{{ summary.perAttempt }}</strong><small class="text-muted">Questions per attempt</small></span>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:40px;height:40px;background:#ecfdf5;color:#10b981;"><i class="ti ti-list-check"></i></span>
                                <span class="lh-sm"><strong class="d-block">{{ summary.moduleQuizCount }}/{{ summary.moduleCount }}</strong><small class="text-muted">Coverage</small></span>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Assessment test</th>
                                    <th>Scope</th>
                                    <th class="text-center">Questions</th>
                                    <th class="text-center">Per attempt</th>
                                    <th class="text-center">Pass mark</th>
                                    <th class="text-center">Time limit</th>
                                    <th class="text-center">Status</th>
                                    <th v-if="can.edit" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in assessments" :key="row.id">
                                    <td>
                                        <i class="ti me-1" :class="row.scope === 'course' ? 'ti-award text-warning' : 'ti-clipboard-check text-primary'"></i>{{ row.title }}
                                    </td>
                                    <td>
                                        <span v-if="row.scope === 'course'" class="badge bg-warning-subtle text-warning">Final · all modules</span>
                                        <span v-else class="badge bg-light text-dark">{{ row.moduleLabel }}</span>
                                    </td>
                                    <td class="text-center"><span class="badge bg-info">{{ row.questionsCount }}</span></td>
                                    <td class="text-center"><span class="badge bg-primary">{{ row.perAttempt }}</span></td>
                                    <td class="text-center">{{ row.passPercentage }}%</td>
                                    <td class="text-center">{{ row.timeLimit ? row.timeLimit + ' min' : '—' }}</td>
                                    <td class="text-center">
                                        <span class="badge" :class="row.isPublished ? 'bg-success' : 'bg-secondary'">{{ row.isPublished ? 'Published' : 'Draft' }}</span>
                                    </td>
                                    <td v-if="can.edit" class="text-end text-nowrap">
                                        <a :href="row.questionsUrl" class="btn btn-outline-info btn-sm" title="Manage questions"><i class="ti ti-list-details"></i></a>
                                        <button class="btn btn-outline-primary btn-sm" type="button" @click="openEdit(row)" title="Edit assessment test"><i class="ti ti-pencil"></i></button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" @click="deleteQuiz(row)" title="Delete"><i class="ti ti-trash"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p v-if="summary.noQuizCount" class="text-muted mt-2 mb-0" style="font-size:12px;">
                        <i class="ti ti-info-circle"></i> {{ summary.noQuizCount }} module(s) still have no assessment test.
                    </p>
                </template>
            </div>
        </div>

        <!-- Add / Edit Assessment Test — modal -->
        <div v-if="can.edit" ref="modalEl" class="modal fade" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form @submit.prevent="save">
                        <div class="modal-header">
                            <h5 class="modal-title d-inline-flex align-items-center gap-1">
                                <i class="ti ti-clipboard-check"></i>
                                {{ editingId ? 'Edit Assessment Test' : 'Add Assessment Test' }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" v-model="form.title" class="form-control form-control-sm" :class="{ 'is-invalid': errors.title }">
                                    <div v-if="errors.title" class="text-danger small">{{ errors.title[0] }}</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Scope</label>
                                    <select v-model="form.module_id" class="form-select form-select-sm" :class="{ 'is-invalid': errors.course_module_id }">
                                        <option value="" :disabled="hasFinal && !editingIsFinal">Final Assessment — all modules (course-wise)</option>
                                        <option v-for="m in moduleOptions" :key="m.id" :value="m.id">{{ m.position }}. {{ m.title }}</option>
                                    </select>
                                    <div v-if="errors.course_module_id" class="text-danger small">{{ errors.course_module_id[0] }}</div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <label class="form-label">Pass mark</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" v-model.number="form.pass" class="form-control" min="0" max="100">
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div v-if="errors.pass_percentage" class="text-danger small">{{ errors.pass_percentage[0] }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Questions per attempt</label>
                                    <input type="number" v-model.number="form.questionCount" class="form-control form-control-sm" min="1" placeholder="All questions">
                                    <div v-if="errors.question_count" class="text-danger small">{{ errors.question_count[0] }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Time limit (min)</label>
                                    <input type="number" v-model.number="form.timeLimit" class="form-control form-control-sm" min="1" max="1440" placeholder="—">
                                    <div v-if="errors.time_limit_minutes" class="text-danger small">{{ errors.time_limit_minutes[0] }}</div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label">Instructions <span class="text-muted">(optional)</span></label>
                                    <textarea v-model="form.instructions" rows="2" class="form-control form-control-sm"></textarea>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" v-model="form.published" id="q-pub">
                                        <label class="form-check-label" for="q-pub">Publish this test</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" v-model="form.shuffleQ" id="q-shq">
                                        <label class="form-check-label" for="q-shq">Shuffle questions</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" v-model="form.shuffleO" id="q-sho">
                                        <label class="form-check-label" for="q-sho">Shuffle options</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm" :disabled="saving">
                                <span v-if="saving" class="spinner-border spinner-border-sm"></span>
                                <i v-else class="ti ti-device-floppy"></i>
                                Save Assessment Test
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
