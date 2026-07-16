<script setup>
/**
 * Quiz question bank — admin manager (migrated off the full-page Livewire
 * course.questions-manager component).
 *
 * Single-active-form model, exactly as before: one add/edit form and one
 * translation editor open at a time.
 *
 * After every mutation the island refetches the whole payload rather than
 * patching locally. Question writes fire the translation observer server-side,
 * so statuses and badges can change in ways the client cannot predict — a
 * refetch is the only way to stay honest about what is stored.
 */
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import { request, csrfToken } from '../lib/api.js';
import QuestionForm from './QuestionForm.vue';
import QuestionTranslations from './QuestionTranslations.vue';

const props = defineProps({
    initial: { type: Object, required: true },
});

const state = ref(props.initial);

const L = computed(() => state.value.labels);
const questions = computed(() => state.value.questions);
const total = computed(() => questions.value.length);
const urls = computed(() => state.value.urls);

const notice = ref(null);
const error = ref(null);

// ── Add / edit question ───────────────────────────────────────────────────
const showAddForm = ref(false);
const editingQuestionId = ref(null);
const saving = ref(false);
const blankForm = () => ({
    question: '', option_a: '', option_b: '', option_c: '', option_d: '',
    correct_option: 'A', topic: '', difficulty: '', explanation: '',
});
const form = ref(blankForm());
const formErrors = reactive({});

// ── Import ────────────────────────────────────────────────────────────────
const showImportForm = ref(false);
const importErrors = ref([]);
const importing = ref(false);
const importInput = ref(null);
const importFileError = ref(null);

// ── Translations ──────────────────────────────────────────────────────────
const txEditing = ref(null);        // { questionId, locale }
const txForm = ref({ question: '', option_a: '', option_b: '', option_c: '', option_d: '', explanation: '' });
const txErrors = reactive({});
const txBusy = ref(null);           // 'all' | locale | null

const errorModal = ref(null);

function clear(bag) {
    for (const k of Object.keys(bag)) delete bag[k];
}

function url(template, id, locale) {
    let u = template.replace('__ID__', String(id));
    if (locale !== undefined) u = u.replace('__LOCALE__', String(locale));
    return u;
}

/** Re-pull the whole screen. Keeps the client honest about server-side effects. */
async function refresh(dataUrl) {
    state.value = await request(dataUrl || urls.value.data, { method: 'GET' });
}

function showError(message) {
    error.value = message;
    notice.value = null;
    // Bootstrap owns the modal; it is loaded globally on the backend layout.
    if (window.bootstrap && errorModal.value) {
        window.bootstrap.Modal.getOrCreateInstance(errorModal.value).show();
    }
}

// ── Question CRUD ─────────────────────────────────────────────────────────
function startAdd() {
    form.value = blankForm();
    clear(formErrors);
    editingQuestionId.value = null;
    showImportForm.value = false;
    showAddForm.value = true;
}

function startEdit(q) {
    form.value = { ...q.form, topic: q.form.topic || '', difficulty: q.form.difficulty || '', explanation: q.form.explanation || '' };
    clear(formErrors);
    showAddForm.value = false;
    editingQuestionId.value = q.id;
}

function cancelForm() {
    form.value = blankForm();
    clear(formErrors);
    showAddForm.value = false;
    editingQuestionId.value = null;
}

async function submitQuestion() {
    clear(formErrors);
    saving.value = true;
    try {
        const editing = editingQuestionId.value;
        const data = editing
            ? await request(url(urls.value.update, editing), { method: 'PUT', body: form.value })
            : await request(urls.value.store, { body: form.value });
        notice.value = data.notice;
        cancelForm();
        await refresh();
    } catch (e) {
        Object.assign(formErrors, e.errors || {});
        if (!e.errors || !Object.keys(e.errors).length) showError(e.message);
    } finally {
        saving.value = false;
    }
}

async function deleteQuestion(q) {
    if (!window.confirm(L.value.confirm_delete_question)) return;
    try {
        const data = await request(url(urls.value.destroy, q.id), { method: 'DELETE' });
        notice.value = data.notice;
        if (editingQuestionId.value === q.id) cancelForm();
        if (txEditing.value?.questionId === q.id) txEditing.value = null;
        await refresh();
    } catch (e) {
        showError(e.message);
    }
}

// ── Import ────────────────────────────────────────────────────────────────
function startImport() {
    importErrors.value = [];
    importFileError.value = null;
    showAddForm.value = false;
    showImportForm.value = true;
}

function cancelImport() {
    importErrors.value = [];
    importFileError.value = null;
    showImportForm.value = false;
    if (importInput.value) importInput.value.value = '';
}

async function submitImport() {
    const file = importInput.value?.files?.[0];
    importFileError.value = null;
    if (!file) return;

    // multipart, so FormData — api.js leaves the Content-Type to the browser.
    const body = new FormData();
    body.append('importFile', file);
    body.append('_token', csrfToken());

    importing.value = true;
    try {
        const data = await request(urls.value.import, { body });
        // Row-level problems come back 200 with a list: the import is atomic, so
        // nothing was written and the admin needs to see every bad row.
        importErrors.value = data.importErrors || [];
        if (!importErrors.value.length) {
            notice.value = data.notice;
            cancelImport();
            await refresh();
        }
    } catch (e) {
        importFileError.value = (e.errors?.importFile || [])[0] || e.message;
    } finally {
        importing.value = false;
    }
}

// ── Translations ──────────────────────────────────────────────────────────
function openTranslation({ questionId, locale }) {
    const q = questions.value.find((x) => x.id === questionId);
    const t = q?.translations.find((x) => x.locale === locale);
    clear(txErrors);
    txForm.value = {
        question: t?.fields.question || '',
        option_a: t?.fields.option_a || '',
        option_b: t?.fields.option_b || '',
        option_c: t?.fields.option_c || '',
        option_d: t?.fields.option_d || '',
        explanation: t?.fields.explanation || '',
    };
    txEditing.value = { questionId, locale };
}

function closeTranslation() {
    txEditing.value = null;
    clear(txErrors);
}

async function saveTranslation() {
    if (!txEditing.value) return;
    clear(txErrors);
    const { questionId, locale } = txEditing.value;
    try {
        const data = await request(url(urls.value.translation, questionId, locale), {
            method: 'PUT',
            body: txForm.value,
        });
        notice.value = data.notice;
        closeTranslation();
        await refresh();
    } catch (e) {
        Object.assign(txErrors, e.errors || {});
        if (!e.errors || !Object.keys(e.errors).length) showError(e.message);
    }
}

async function retranslate({ questionId, locale }) {
    if (locale === null && !window.confirm(L.value.retranslate_all + '?')) return;
    txBusy.value = locale === null ? 'all' : locale;
    try {
        const data = await request(url(urls.value.retranslate, questionId), {
            body: { locale: locale || null },
        });
        // A provider failure comes back 200 with `error` — the job already marked
        // the locale row failed, so the page must still refresh to show it.
        if (data.error) {
            showError(data.error);
        } else {
            notice.value = data.notice;
            error.value = null;
        }
        await refresh();
        // Reload the open editor so the textareas show the new machine text.
        if (txEditing.value && txEditing.value.questionId === questionId
            && (locale === null || locale === txEditing.value.locale)) {
            openTranslation({ questionId, locale: txEditing.value.locale });
        }
    } catch (e) {
        showError(e.message);
    } finally {
        txBusy.value = null;
    }
}

const translatingAll = ref(false);

async function retranslateAll() {
    if (!window.confirm(L.value.translate_all_confirm)) return;
    translatingAll.value = true;
    try {
        const data = await request(urls.value.retranslateAll, { body: {} });
        if (data.error) showError(data.error);
        else { notice.value = data.notice; error.value = null; }
        await refresh();
    } catch (e) {
        showError(e.message);
    } finally {
        translatingAll.value = false;
    }
}

// ── Assessment Test switcher ──────────────────────────────────────────────
/** Switch to another test of the same course in place, as the original did. */
async function switchQuiz(cq) {
    if (cq.id === state.value.quiz.id) return;
    cancelForm();
    cancelImport();
    closeTranslation();
    notice.value = null;
    await refresh(cq.dataUrl);
    window.history.pushState({}, '', cq.url);
    // Close the offcanvas the switch was triggered from.
    const el = document.getElementById('assessmentSwitcher');
    if (window.bootstrap && el) window.bootstrap.Offcanvas.getOrCreateInstance(el).hide();
}

// ── Back-to-top ───────────────────────────────────────────────────────────
const showTop = ref(false);
const onScroll = () => { showTop.value = window.scrollY > 300; };
// `window` is not in Vue's template global allowlist, so the handler lives here.
const scrollToTop = () => window.scrollTo({ top: 0, behavior: 'smooth' });
onMounted(() => { onScroll(); window.addEventListener('scroll', onScroll, { passive: true }); });
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));
</script>

<template>
    <div>
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2 mt-3" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = null"></button>
        </div>

        <!-- Translation (or other) failure popup -->
        <div class="modal fade" id="qbankErrorModal" tabindex="-1" aria-hidden="true" ref="errorModal">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-danger">
                    <div class="modal-header bg-danger-subtle">
                        <h5 class="modal-title text-danger d-flex align-items-center gap-2">
                            <i class="ti ti-alert-triangle"></i> {{ L.translation_failed_title }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="L.close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0">{{ error }}</p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ L.close }}</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz hero -->
        <div class="card overflow-hidden mt-3 qbank-hero">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="min-w-0">
                    <span class="badge bg-white text-dark mb-2">
                        <i class="ti ti-clipboard-check"></i> {{ state.quiz.moduleLabel }}
                    </span>
                    <h4 class="text-white mb-0 text-truncate">{{ state.quiz.title }}</h4>
                    <small class="text-white-50">{{ state.course.title }}</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a :href="urls.backToCourse" class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-arrow-back-up"></i> {{ L.back_to_course }}
                    </a>
                    <button class="btn btn-light d-inline-flex align-items-center gap-1" type="button" @click="startAdd">
                        <i class="ti ti-plus"></i> {{ L.add_question }}
                    </button>
                    <button class="btn btn-outline-light d-inline-flex align-items-center gap-1" type="button" @click="startImport">
                        <i class="ti ti-file-upload"></i> {{ L.import_questions }}
                    </button>
                    <button v-if="total > 0 && state.canTranslate" type="button" :disabled="translatingAll"
                            class="btn btn-outline-light d-inline-flex align-items-center gap-1" @click="retranslateAll">
                        <span v-if="!translatingAll"><i class="ti ti-language"></i> {{ L.translate_all }}</span>
                        <span v-else><span class="spinner-border spinner-border-sm"></span> {{ L.translate_all }}</span>
                    </button>
                    <a v-if="total > 0" :href="urls.export" class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-file-download"></i> {{ L.export_questions }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Stat tiles -->
        <div class="row g-3 mb-3">
            <div v-for="tile in state.tiles" :key="tile.label" class="col-6 col-lg-3">
                <div class="card h-100 mb-0">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded"
                              :style="{ width: '46px', height: '46px', background: tile.bg, color: tile.accent }">
                            <i :class="tile.icon"></i>
                        </span>
                        <span class="lh-sm">
                            <strong class="d-block">{{ tile.value }}</strong>
                            <small class="text-muted">{{ tile.label }}</small>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add question -->
        <div v-if="showAddForm && !editingQuestionId" class="card border-success mb-3">
            <div class="card-header bg-success-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-success"><i class="ti ti-plus"></i> {{ L.add_question }}</h6>
                <button type="button" class="btn-close" @click="cancelForm"></button>
            </div>
            <div class="card-body">
                <QuestionForm v-model="form" :errors="formErrors" :labels="L" :saving="saving"
                              @submit="submitQuestion" @cancel="cancelForm" />
            </div>
        </div>

        <!-- Import -->
        <div v-if="showImportForm" class="card border-primary mb-3">
            <div class="card-header bg-primary-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> {{ L.import_questions_title }}</h6>
                <button type="button" class="btn-close" @click="cancelImport"></button>
            </div>
            <div class="card-body">
                <div v-if="importErrors.length" class="alert alert-danger">
                    <p class="fw-semibold mb-2"><i class="ti ti-alert-triangle me-1"></i>{{ L.import_failed_heading }}</p>
                    <ul class="mb-0 ps-3">
                        <li v-for="(msg, i) in importErrors" :key="i">{{ msg }}</li>
                    </ul>
                </div>

                <form @submit.prevent="submitImport">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md">
                            <label class="form-label" for="import-file">{{ L.import_file }}</label>
                            <input type="file" ref="importInput" id="import-file" required
                                   accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                   class="form-control" :class="{ 'is-invalid': importFileError }">
                            <div v-if="importFileError" class="invalid-feedback">{{ importFileError }}</div>
                        </div>
                        <div class="col-12 col-md-auto">
                            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1" :disabled="importing">
                                <span v-if="!importing"><i class="ti ti-upload"></i> {{ L.import_button }}</span>
                                <span v-else><span class="spinner-border spinner-border-sm"></span> {{ L.import_button }}</span>
                            </button>
                        </div>
                    </div>
                </form>

                <div class="border rounded-3 bg-light p-3 mt-3 small text-muted">
                    <p class="mb-1">{{ L.import_help_intro }}</p>
                    <p class="mb-1">{{ L.import_help_required }}</p>
                    <p class="mb-1">{{ L.import_help_optional }}</p>
                    <p class="mb-2">{{ L.import_help_atomic }}</p>
                    <a :href="urls.importTemplate" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="ti ti-download"></i> {{ L.import_download_template }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Question list -->
        <div class="card mt-0">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="mb-0"><i class="ti ti-list-numbers"></i> {{ L.question_bank }}</h5>
            </div>

            <div class="card-body">
                <div v-if="total === 0" class="text-center text-muted py-5">
                    <i class="ti ti-clipboard-off d-block mb-2 opacity-50"></i>
                    <p class="mb-3">{{ L.no_questions_yet }}</p>
                    <div class="d-inline-flex flex-wrap gap-2 justify-content-center">
                        <button class="btn btn-success btn-sm" type="button" @click="startAdd">
                            <i class="ti ti-plus"></i> {{ L.add_question }}
                        </button>
                        <button class="btn btn-outline-primary btn-sm" type="button" @click="startImport">
                            <i class="ti ti-file-upload"></i> {{ L.import_questions }}
                        </button>
                    </div>
                </div>

                <template v-else>
                    <div v-for="(question, i) in questions" :key="question.id" class="qbank-item border rounded-3 p-3 mb-3">
                        <div class="d-flex gap-3">
                            <span class="qbank-num flex-shrink-0">{{ i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                    <p class="fw-semibold mb-2 me-2">{{ question.question }}</p>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-outline-primary btn-sm" type="button"
                                                :title="L.edit_question" @click="startEdit(question)">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                                :title="L.delete" @click="deleteQuestion(question)">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div v-for="o in question.options" :key="o.letter" class="col-12 col-md-6">
                                        <div class="qbank-opt d-flex align-items-center gap-2 px-2 py-1 rounded"
                                             :class="{ 'qbank-opt--correct': o.correct }">
                                            <span class="qbank-opt__letter" :class="o.correct ? 'bg-success text-white' : 'bg-light text-muted'">{{ o.letter }}</span>
                                            <span class="flex-grow-1 small">{{ o.text }}</span>
                                            <i v-if="o.correct" class="ti ti-circle-check-filled text-success"></i>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="question.topic || question.explanation" class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                    <span v-if="question.topic" class="badge bg-light text-dark border">
                                        <i class="ti ti-tag"></i> {{ question.topic }}
                                    </span>
                                    <span v-if="question.explanation" class="text-muted small">
                                        <i class="ti ti-bulb"></i> {{ question.explanation }}
                                    </span>
                                </div>

                                <QuestionTranslations
                                    :question="question"
                                    :locales="state.locales"
                                    :labels="L"
                                    :editing="txEditing"
                                    v-model:form="txForm"
                                    :errors="txErrors"
                                    :busy="txBusy"
                                    @open="openTranslation"
                                    @close="closeTranslation"
                                    @save="saveTranslation"
                                    @retranslate="retranslate" />
                            </div>
                        </div>

                        <div v-if="editingQuestionId === question.id" class="mt-3">
                            <div class="border-top pt-3">
                                <QuestionForm v-model="form" :errors="formErrors" :labels="L" :saving="saving"
                                              @submit="submitQuestion" @cancel="cancelForm" />
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Assessment Test switcher -->
        <template v-if="state.courseQuizzes.length > 1">
            <button class="btn btn-success qbank-switcher qbank-switcher__btn" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#assessmentSwitcher"
                    aria-controls="assessmentSwitcher" :title="L.switch_assessment">
                <i class="ti ti-clipboard-list"></i>
            </button>

            <div class="offcanvas offcanvas-end" tabindex="-1" id="assessmentSwitcher">
                <div class="offcanvas-header border-bottom">
                    <h5 class="offcanvas-title d-flex align-items-center gap-2">
                        <i class="ti ti-clipboard-list text-primary"></i> {{ L.assessment_tests }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" :aria-label="L.close"></button>
                </div>
                <div class="offcanvas-body p-2">
                    <p class="text-muted small px-2 mb-2">{{ state.course.title }}</p>
                    <div class="list-group list-group-flush">
                        <button v-for="cq in state.courseQuizzes" :key="cq.id" type="button"
                                class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3"
                                :class="{ active: cq.id === state.quiz.id }"
                                :disabled="cq.id === state.quiz.id"
                                @click="switchQuiz(cq)">
                            <span class="text-truncate">
                                <span class="fw-semibold d-block text-truncate">
                                    <i class="ti ti-clipboard-check me-1"></i>{{ cq.title }}
                                    <i v-if="cq.id === state.quiz.id" class="ti ti-check ms-1"></i>
                                </span>
                                <small class="d-block text-truncate" :class="cq.id === state.quiz.id ? 'text-white-50' : 'text-muted'">
                                    {{ cq.moduleLabel }}
                                </small>
                            </span>
                            <span class="badge rounded-pill flex-shrink-0"
                                  :class="cq.id === state.quiz.id ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary'">
                                {{ cq.questionsCount }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Back to top -->
        <button v-show="showTop" type="button" class="btn btn-dark qbank-to-top"
                :title="L.back_to_top" :aria-label="L.back_to_top" @click="scrollToTop">
            <i class="ti ti-arrow-up"></i>
        </button>
    </div>
</template>
