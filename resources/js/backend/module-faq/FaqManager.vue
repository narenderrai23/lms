<script setup>
/**
 * Course FAQ — per-module admin manager (migrated off the full-page Livewire
 * course.faq-manager component).
 *
 * Single-active-form model, as before: one add/edit form open at a time.
 * Each FAQ is a typed-text "faq" content row, so every write goes through the
 * server's CourseContentWriter — the island refetches after each one rather than
 * patching locally, since positions are assigned server-side.
 */
import { ref, reactive, computed } from 'vue';
import { request, csrfToken } from '../lib/api.js';
import FaqForm from './FaqForm.vue';

const props = defineProps({
    initial: { type: Object, required: true },
});

const state = ref(props.initial);

const L = computed(() => state.value.labels);
const faqs = computed(() => state.value.faqs);
const total = computed(() => faqs.value.length);
const urls = computed(() => state.value.urls);

const notice = ref(null);

// ── Add / edit ────────────────────────────────────────────────────────────
const showAddForm = ref(false);
const editingFaqId = ref(null);
const saving = ref(false);
const blankForm = () => ({ question: '', answer: '', releaseDay: 1 });
const form = ref(blankForm());
const formErrors = reactive({});

// ── Import ────────────────────────────────────────────────────────────────
const showImportForm = ref(false);
const importErrors = ref([]);
const importing = ref(false);
const importInput = ref(null);
const importFileError = ref(null);

function clear(bag) {
    for (const k of Object.keys(bag)) delete bag[k];
}

const url = (template, id) => template.replace('__ID__', String(id));

async function refresh() {
    state.value = await request(urls.value.data, { method: 'GET' });
}

function startAdd() {
    form.value = blankForm();
    clear(formErrors);
    editingFaqId.value = null;
    showImportForm.value = false;
    showAddForm.value = true;
}

function startEdit(faq) {
    form.value = { ...faq.form };
    clear(formErrors);
    showAddForm.value = false;
    showImportForm.value = false;
    editingFaqId.value = faq.id;
}

function cancelForm() {
    form.value = blankForm();
    clear(formErrors);
    showAddForm.value = false;
    editingFaqId.value = null;
}

async function submitFaq() {
    clear(formErrors);
    saving.value = true;
    try {
        const editing = editingFaqId.value;
        const data = editing
            ? await request(url(urls.value.update, editing), { method: 'PUT', body: form.value })
            : await request(urls.value.store, { body: form.value });
        notice.value = data.notice;
        cancelForm();
        await refresh();
    } catch (e) {
        Object.assign(formErrors, e.errors || {});
    } finally {
        saving.value = false;
    }
}

async function deleteFaq(faq) {
    if (!window.confirm(L.value.confirm_delete_faq)) return;
    try {
        const data = await request(url(urls.value.destroy, faq.id), { method: 'DELETE' });
        notice.value = data.notice;
        if (editingFaqId.value === faq.id) cancelForm();
        await refresh();
    } catch (e) {
        notice.value = null;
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
</script>

<template>
    <div>
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2 mt-3" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = null"></button>
        </div>

        <!-- FAQ hero -->
        <div class="card overflow-hidden mt-3 faq-hero">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="min-w-0">
                    <span class="badge bg-white text-dark mb-2">
                        <i class="ti ti-help"></i> {{ state.module.label }}
                    </span>
                    <h4 class="text-white mb-0 text-truncate">{{ L.course_faq }}</h4>
                    <small class="text-white-50">{{ state.course.title }}</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a :href="urls.backToCourse" class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-arrow-back-up"></i> {{ L.back_to_course }}
                    </a>
                    <button class="btn btn-light d-inline-flex align-items-center gap-1" type="button" @click="startAdd">
                        <i class="ti ti-plus"></i> {{ L.add_faq_question }}
                    </button>
                    <button class="btn btn-outline-light d-inline-flex align-items-center gap-1" type="button" @click="startImport">
                        <i class="ti ti-file-upload"></i> {{ L.import_faq }}
                    </button>
                    <a v-if="total > 0" :href="urls.export" class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-file-download"></i> {{ L.export_faq }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Add FAQ -->
        <div v-if="showAddForm && !editingFaqId" class="card border-success mb-3">
            <div class="card-header bg-success-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-success"><i class="ti ti-plus"></i> {{ L.add_faq_question }}</h6>
                <button type="button" class="btn-close" @click="cancelForm"></button>
            </div>
            <div class="card-body">
                <FaqForm v-model="form" :errors="formErrors" :labels="L" :saving="saving"
                         @submit="submitFaq" @cancel="cancelForm" />
            </div>
        </div>

        <!-- Import -->
        <div v-if="showImportForm" class="card border-primary mb-3">
            <div class="card-header bg-primary-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> {{ L.faq_import_title }}</h6>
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
                            <label class="form-label" for="faq-manager-import-file">{{ L.import_file }}</label>
                            <input type="file" ref="importInput" id="faq-manager-import-file" required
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
                    <p class="mb-1">{{ L.faq_import_help_intro }}</p>
                    <p class="mb-1">{{ L.faq_import_help_required }}</p>
                    <p class="mb-1">{{ L.faq_import_help_this_module }}</p>
                    <p class="mb-2">{{ L.import_help_atomic }}</p>
                    <a :href="urls.importTemplate" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="ti ti-download"></i> {{ L.import_download_template }}
                    </a>
                </div>
            </div>
        </div>

        <!-- FAQ list -->
        <div class="card mt-0">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="mb-0"><i class="ti ti-help"></i> {{ L.faq_bank }}</h5>
                <span v-if="total > 0" class="badge bg-info">{{ total }} {{ L.questions }}</span>
            </div>

            <div class="card-body">
                <div v-if="total === 0" class="text-center text-muted py-5">
                    <i class="ti ti-help-circle d-block mb-2 opacity-50" style="font-size:2rem;"></i>
                    <p class="mb-3">{{ L.no_faq_yet }}</p>
                    <div class="d-inline-flex flex-wrap gap-2 justify-content-center">
                        <button class="btn btn-success btn-sm" type="button" @click="startAdd">
                            <i class="ti ti-plus"></i> {{ L.add_faq_question }}
                        </button>
                        <button class="btn btn-outline-primary btn-sm" type="button" @click="startImport">
                            <i class="ti ti-file-upload"></i> {{ L.import_faq }}
                        </button>
                    </div>
                </div>

                <template v-else>
                    <div v-for="(faq, i) in faqs" :key="faq.id" class="faq-item border rounded-3 p-3 mb-3">
                        <div class="d-flex gap-3">
                            <span class="faq-num flex-shrink-0">{{ i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                    <p class="fw-semibold mb-1 me-2">{{ faq.question }}</p>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-outline-primary btn-sm" type="button"
                                                :title="L.edit_faq" @click="startEdit(faq)">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                                :title="L.delete" @click="deleteFaq(faq)">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div v-if="faq.answer" class="text-muted small faq-answer">{{ faq.answer }}</div>
                                <div v-else class="text-muted small fst-italic">
                                    <i class="ti ti-file"></i> {{ L.faq_no_answer_text }}
                                </div>

                                <div class="mt-2">
                                    <span class="badge bg-light text-dark border">
                                        <i class="ti ti-calendar-event"></i> {{ L.release_day }}: {{ faq.releaseDay }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div v-if="editingFaqId === faq.id" class="mt-3">
                            <div class="border-top pt-3">
                                <FaqForm v-model="form" :errors="formErrors" :labels="L" :saving="saving"
                                         @submit="submitFaq" @cancel="cancelForm" />
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
