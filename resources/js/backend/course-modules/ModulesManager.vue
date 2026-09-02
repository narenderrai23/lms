<script setup>
/**
 * Root of the "Modules & Content" island — the Vue rewrite of the Livewire
 * ModulesManager. Holds the authoritative module tree (replaced wholesale by the
 * server's refreshed tree after every mutation), the inline notice banner, the
 * add-module + FAQ-import panels, and the drag-reorderable module list.
 *
 * A shared `modulesCtx` (provide/inject) gives child cards the action URLs, the
 * single-active-form coordination (only one module-edit / content-add /
 * content-edit form open at a time) and the applyResult()/flash() helpers.
 */
import { ref, reactive, computed, provide } from 'vue';
import ModuleCard from './ModuleCard.vue';
import { request } from '../lib/api.js';
import { useSortable } from '../lib/useSortable.js';

const props = defineProps({ initial: { type: Object, required: true } });

const urls = props.initial.urls;
const course = props.initial.course;
const modules = ref(props.initial.modules || []);

const notice = ref('');

// Single-active-form coordination (mirrors the Livewire component).
const editingModuleId = ref(null);
const addingContentModuleId = ref(null);
const editingContentId = ref(null);

function applyResult(data) {
    if (data && data.modules) { modules.value = data.modules; }
    if (data && data.notice) { notice.value = data.notice; }
}

/**
 * Apply an id order to the local tree and persist it. Positions are renumbered
 * 1..n to match what the server writes, so every card's position picker stays
 * correct without waiting for the round trip. Shared by the drag handle and the
 * per-card picker; a failed save falls back to a reload rather than leaving the
 * page showing an order the database never accepted.
 */
function applyOrder(ids) {
    const byId = new Map(modules.value.map((m) => [m.id, m]));
    const next = ids.map((id) => byId.get(id)).filter(Boolean);

    // Defensive: keep any module the incoming order forgot, rather than dropping it.
    modules.value.forEach((m) => { if (!ids.includes(m.id)) { next.push(m); } });

    next.forEach((m, i) => { m.position = i + 1; });
    modules.value = next;

    request(urls.moduleReorder, { body: { order: next.map((m) => m.id) } })
        .catch(() => window.location.reload());
}

const ctx = {
    urls,
    courseId: course.id,
    editingModuleId,
    addingContentModuleId,
    editingContentId,
    applyResult,
    flash: (msg) => { notice.value = msg || ''; },
    // Backs the position picker in each card's head.
    moduleCount: computed(() => modules.value.length),
    /** Move one module to a 1-based position, pushing the others along. */
    moveModuleTo(id, position) {
        const from = modules.value.findIndex((m) => m.id === id);
        const to = Math.min(Math.max(position, 1), modules.value.length) - 1;

        if (from < 0 || from === to) { return; }

        const ids = modules.value.map((m) => m.id);
        ids.splice(to, 0, ids.splice(from, 1)[0]);
        applyOrder(ids);
    },
    startEditModule(id) {
        editingModuleId.value = id;
        addingContentModuleId.value = null;
        editingContentId.value = null;
    },
    cancelModuleEdit() { editingModuleId.value = null; },
    startAddContent(id) {
        addingContentModuleId.value = id;
        editingModuleId.value = null;
        editingContentId.value = null;
    },
    startEditContent(id) {
        editingContentId.value = id;
        addingContentModuleId.value = null;
        editingModuleId.value = null;
    },
    cancelContentForm() {
        addingContentModuleId.value = null;
        editingContentId.value = null;
    },
};
provide('modulesCtx', ctx);

/* ── Collapse / expand ────────────────────────────────────────────────── */
const collapsed = reactive(new Set());
const anyOpen = computed(() => modules.value.some((m) => !collapsed.has(m.id)));
function toggleModule(id) {
    if (collapsed.has(id)) { collapsed.delete(id); } else { collapsed.add(id); }
}
function toggleAll() {
    if (anyOpen.value) { modules.value.forEach((m) => collapsed.add(m.id)); }
    else { collapsed.clear(); }
}

/* ── Add module ───────────────────────────────────────────────────────── */
const showAddModule = ref(false);
const mForm = reactive({ title: '', kind: 'theory', summary: '', requires_trainer_approval: false });
const mErrors = ref({});
const savingModule = ref(false);

function resetAddModule() {
    mForm.title = '';
    mForm.kind = 'theory';
    mForm.summary = '';
    mForm.requires_trainer_approval = false;
    mErrors.value = {};
}

async function saveModule() {
    savingModule.value = true;
    mErrors.value = {};
    try {
        const data = await request(urls.moduleStore, {
            body: {
                title: mForm.title,
                kind: mForm.kind,
                summary: mForm.summary,
                requires_trainer_approval: mForm.requires_trainer_approval,
            },
        });
        applyResult(data);
        showAddModule.value = false;
        resetAddModule();
    } catch (e) {
        mErrors.value = e.errors || {};
        if (!e.status) { console.error(e); }
    } finally {
        savingModule.value = false;
    }
}

/* ── FAQ bulk import ──────────────────────────────────────────────────── */
const showFaqImport = ref(false);
const faqFileInput = ref(null);
const faqFile = ref(null);
const faqErrors = ref([]);
const importing = ref(false);

function openFaqImport() {
    showFaqImport.value = true;
    showAddModule.value = false;
    faqErrors.value = [];
    faqFile.value = null;
}
function cancelFaqImport() {
    showFaqImport.value = false;
    faqErrors.value = [];
    faqFile.value = null;
    if (faqFileInput.value) { faqFileInput.value.value = ''; }
}
function onFaqFile(e) {
    faqFile.value = e.target.files[0] || null;
}
async function importFaq() {
    if (!faqFile.value) { return; }
    importing.value = true;
    faqErrors.value = [];
    const fd = new FormData();
    fd.append('file', faqFile.value);
    try {
        const data = await request(urls.faqImport, { body: fd });
        applyResult(data);
        cancelFaqImport();
    } catch (e) {
        // Two 422 shapes: field validation ({file:[...]}) or a flat row-error list.
        faqErrors.value = Array.isArray(e.errors) ? e.errors : Object.values(e.errors || {}).flat();
        if (!e.status) { console.error(e); }
    } finally {
        importing.value = false;
    }
}

/* ── Module reorder (drag handle, or a card's position picker) ─────────── */
const modulesList = ref(null);
useSortable(modulesList, {
    handle: '.module-drag-handle',
    draggable: '.module-item',
    idAttr: 'data-module-id',
    onOrder: applyOrder,
});
</script>

<template>
    <div class="lms-modules-manager">
        <!-- Inline feedback -->
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = ''" aria-label="Close"></button>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <h5 class="mb-0 d-inline-flex align-items-center gap-2">
                    <i class="ti ti-list-check"></i> Modules &amp; Content
                </h5>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <button v-if="modules.length" class="btn btn-outline-secondary btn-sm" type="button" @click="toggleAll">
                        <i class="ti" :class="anyOpen ? 'ti-chevrons-up' : 'ti-chevrons-down'"></i>
                        <span class="ms-1">{{ anyOpen ? 'Collapse all' : 'Expand all' }}</span>
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" type="button" @click="openFaqImport">
                        <i class="ti ti-file-upload"></i> Import FAQ
                    </button>
                    <a :href="urls.faqExport" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-file-download"></i> Export FAQ
                    </a>
                    <a :href="urls.mindmapPage" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm">
                        <i class="ti ti-sitemap"></i> Course Mind Map
                    </a>
                    <button class="btn btn-success btn-sm" type="button" @click="showAddModule = !showAddModule">
                        <i class="ti ti-plus"></i> Add Module
                    </button>
                </div>
            </div>

            <div class="card-body">
                <!-- FAQ bulk import -->
                <div v-if="showFaqImport" class="card border-primary mb-4">
                    <div class="card-header bg-primary-subtle d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> Import FAQ from Excel / CSV</h6>
                        <button type="button" class="btn-close" @click="cancelFaqImport"></button>
                    </div>
                    <div class="card-body">
                        <div v-if="faqErrors.length" class="alert alert-danger">
                            <p class="fw-semibold mb-2"><i class="ti ti-alert-triangle me-1"></i>The import could not be completed:</p>
                            <ul class="mb-0 ps-3">
                                <li v-for="(msg, i) in faqErrors" :key="i">{{ msg }}</li>
                            </ul>
                        </div>

                        <form @submit.prevent="importFaq">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md">
                                    <label class="form-label" for="faq-import-file">Import file</label>
                                    <input type="file" ref="faqFileInput" id="faq-import-file" @change="onFaqFile"
                                        accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                        class="form-control" required>
                                </div>
                                <div class="col-12 col-md-auto">
                                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1"
                                        :disabled="importing || !faqFile">
                                        <span v-if="!importing"><i class="ti ti-upload"></i> Import</span>
                                        <span v-else><span class="spinner-border spinner-border-sm"></span> Import</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="border rounded-3 bg-light p-3 mt-3 small text-muted">
                            <p class="mb-1">Upload an Excel/CSV with <strong>question</strong> and <strong>answer</strong> columns.</p>
                            <p class="mb-1">Optional columns: <strong>module</strong> (matched by title; blank = first module) and <strong>release_day</strong>.</p>
                            <p class="mb-2">The import is atomic — if any row is invalid, nothing is saved.</p>
                            <a :href="urls.faqTemplate" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                                <i class="ti ti-download"></i> Download template
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Add module -->
                <div v-if="showAddModule" class="mb-4">
                    <div class="border rounded p-3 bg-light">
                        <form @submit.prevent="saveModule">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label class="form-label">Module title <span class="text-danger">*</span></label>
                                    <input type="text" v-model="mForm.title" class="form-control" :class="{ 'is-invalid': mErrors.title }">
                                    <div v-if="mErrors.title" class="text-danger small">{{ mErrors.title[0] }}</div>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Kind</label>
                                    <select v-model="mForm.kind" class="form-select">
                                        <option value="theory">Theory</option>
                                        <option value="practical">Practical</option>
                                        <option value="live">Live</option>
                                        <option value="assessment">Assessment</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Summary</label>
                                    <input type="text" v-model="mForm.summary" class="form-control">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" v-model="mForm.requires_trainer_approval" id="m-approval-new">
                                        <label class="form-check-label" for="m-approval-new">Requires trainer approval</label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary btn-sm" :disabled="savingModule">
                                        <i class="ti ti-device-floppy"></i> Add Module
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" @click="showAddModule = false">Cancel</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Module list (drag the handle to reorder) -->
                <div id="modules-sortable" ref="modulesList">
                    <ModuleCard v-for="module in modules" :key="module.id" :module="module"
                        :collapsed="collapsed.has(module.id)" @toggle="toggleModule(module.id)" />
                    <div v-if="!modules.length" class="alert alert-info mb-0">
                        <i class="ti ti-info-circle"></i> This course has no modules yet.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
