<script setup>
/**
 * One module card: head (drag handle, position, title + badges, action buttons),
 * an inline edit form, an inline add-content form, and the collapsible body with
 * the drag-reorderable content rows plus the FAQ and Assessment summary bars.
 */
import { ref, reactive, computed, inject } from 'vue';
import ContentRow from './ContentRow.vue';
import ContentForm from './ContentForm.vue';
import { request } from '../lib/api.js';
import { useSortable } from '../lib/useSortable.js';

const props = defineProps({
    module: { type: Object, required: true },
    collapsed: { type: Boolean, default: false },
});
defineEmits(['toggle']);

const ctx = inject('modulesCtx');

// How many positions the picker offers — i.e. how many modules the course has.
const moduleCount = computed(() => ctx.moduleCount.value);

const isEditing = computed(() => ctx.editingModuleId.value === props.module.id);
const isAddingContent = computed(() => ctx.addingContentModuleId.value === props.module.id);

const KINDS = ['theory', 'practical', 'live', 'assessment'];
const ucfirst = (s) => (s ? s.charAt(0).toUpperCase() + s.slice(1) : s);

/* ── Edit module ──────────────────────────────────────────────────────── */
const emForm = reactive({ title: '', kind: 'theory', summary: '', requires_trainer_approval: false });
const emErrors = ref({});
const savingEdit = ref(false);

function startEdit() {
    emForm.title = props.module.title;
    emForm.kind = props.module.kind;
    emForm.summary = props.module.summary || '';
    emForm.requires_trainer_approval = props.module.requiresApproval;
    emErrors.value = {};
    ctx.startEditModule(props.module.id);
}

async function updateModule() {
    savingEdit.value = true;
    emErrors.value = {};
    try {
        const data = await request(props.module.updateUrl, {
            method: 'PUT',
            body: {
                title: emForm.title,
                kind: emForm.kind,
                summary: emForm.summary,
                requires_trainer_approval: emForm.requires_trainer_approval,
            },
        });
        ctx.applyResult(data);
        ctx.cancelModuleEdit();
    } catch (e) {
        emErrors.value = e.errors || {};
        if (!e.status) { console.error(e); }
    } finally {
        savingEdit.value = false;
    }
}

/* ── Delete module ────────────────────────────────────────────────────── */
async function removeModule() {
    if (!window.confirm('Delete this module and all of its content?')) { return; }
    try {
        const data = await request(props.module.deleteUrl, { method: 'DELETE' });
        ctx.applyResult(data);
    } catch (e) {
        console.error(e);
        window.alert('Could not delete the module.');
    }
}

/* ── Content reorder (drag) ───────────────────────────────────────────── */
const contentsList = ref(null);
useSortable(contentsList, {
    handle: '.content-drag-handle',
    draggable: '.content-item',
    idAttr: 'data-content-id',
    onOrder(ids) {
        const byId = new Map(props.module.contents.map((c) => [c.id, c]));
        const next = ids.map((id) => byId.get(id)).filter(Boolean);
        props.module.contents.forEach((c) => { if (!ids.includes(c.id)) { next.push(c); } });
        // In-place reorder of the reactive contents array (same object the root's
        // module tree holds), then persist. A later server refresh overwrites it.
        props.module.contents.splice(0, props.module.contents.length, ...next);
        request(props.module.contentReorderUrl, { body: { order: ids } })
            .catch(() => window.location.reload());
    },
});

/* ── Cross-tab: switch to the Assessments tab + open its create form ────── */
function openAddAssessment() {
    const navBtn = document.querySelector('.nav-tabs [data-bs-target="#tab-assessments"]');
    if (navBtn && window.bootstrap && window.bootstrap.Tab) {
        window.bootstrap.Tab.getOrCreateInstance(navBtn).show();
    }
    // The assessments island listens for this on window (see AssessmentsManager.vue).
    window.dispatchEvent(new CustomEvent('lms:add-assessment', { detail: { moduleId: props.module.id } }));
}
</script>

<template>
    <div class="module-card mb-3 module-item" :data-module-id="module.id">
        <div class="module-card__head">
            <div class="d-flex align-items-center min-w-0">
                <i class="ti ti-grip-vertical module-drag-handle" role="button" title="Drag to reorder"></i>
                <!-- The position badge doubles as a picker, so a module can be sent
                     straight to a position without dragging it down a long list. -->
                <select
                    class="module-card__num module-position"
                    :value="module.position"
                    :title="'Position ' + module.position + ' of ' + moduleCount + ' — change to move this module'"
                    aria-label="Module position"
                    @change="ctx.moveModuleTo(module.id, Number($event.target.value))"
                >
                    <option v-for="n in moduleCount" :key="n" :value="n">{{ n }}</option>
                </select>
                <div class="min-w-0">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <strong class="text-truncate">{{ module.title }}</strong>
                        <span class="badge module-kind" :class="'module-kind--' + module.kind">{{ ucfirst(module.kind) }}</span>
                        <span class="badge bg-light text-muted border">{{ module.contentCount }} Content</span>
                        <span v-if="module.requiresApproval" class="badge bg-warning-subtle text-warning" title="Requires trainer approval">
                            <i class="ti ti-shield-check"></i>
                        </span>
                    </div>
                    <div v-if="module.summary" class="small text-muted text-truncate">{{ module.summary }}</div>
                </div>
            </div>
            <div class="d-flex gap-1 flex-shrink-0">
                <button class="btn btn-outline-secondary btn-sm" type="button" @click="$emit('toggle')" title="Toggle content">
                    <i class="ti" :class="collapsed ? 'ti-chevron-down' : 'ti-chevron-up'"></i>
                </button>
                <a :href="module.viewUrl" class="btn btn-outline-info btn-sm" title="View module">
                    <i class="ti ti-eye"></i>
                </a>
                <button class="btn btn-success btn-sm" type="button" @click="ctx.startAddContent(module.id)">
                    <i class="ti ti-plus"></i> Add Content
                </button>
                <button class="btn btn-outline-primary btn-sm" type="button" @click="startEdit" title="Edit module">
                    <i class="ti ti-pencil"></i>
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" @click="removeModule" title="Delete module">
                    <i class="ti ti-trash"></i>
                </button>
            </div>
        </div>

        <!-- Edit this module -->
        <div v-if="isEditing" class="p-3 border-bottom bg-light">
            <form @submit.prevent="updateModule">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label">Module title <span class="text-danger">*</span></label>
                        <input type="text" v-model="emForm.title" class="form-control" :class="{ 'is-invalid': emErrors.title }">
                        <div v-if="emErrors.title" class="text-danger small">{{ emErrors.title[0] }}</div>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label">Kind</label>
                        <select v-model="emForm.kind" class="form-select">
                            <option v-for="k in KINDS" :key="k" :value="k">{{ ucfirst(k) }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Summary</label>
                        <input type="text" v-model="emForm.summary" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" v-model="emForm.requires_trainer_approval"
                                :id="'m-approval-edit-' + module.id">
                            <label class="form-check-label" :for="'m-approval-edit-' + module.id">Requires trainer approval</label>
                        </div>
                    </div>
                    <div class="col-12 mt-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="savingEdit">
                            <i class="ti ti-device-floppy"></i> Save Changes
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" @click="ctx.cancelModuleEdit">Cancel</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Add content to this module -->
        <div v-if="isAddingContent" class="p-3 border-bottom">
            <ContentForm :module="module" :content="null" />
        </div>

        <!-- Collapsible body -->
        <div v-show="!collapsed">
            <div class="p-3 contents-sortable" ref="contentsList">
                <ContentRow v-for="content in module.contents" :key="content.id" :module="module" :content="content" />
                <p v-if="!module.contents.length" class="text-muted mb-0">No content yet.</p>
            </div>

            <!-- Module FAQ (managed on a dedicated page) -->
            <div class="px-3 pb-3">
                <div v-if="module.faqCount"
                    class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                            style="width:34px;height:34px;background:#e0f2fe;color:#0ea5e9;"><i class="ti ti-help"></i></span>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <strong class="text-truncate">Course FAQ</strong>
                                <span class="badge bg-info">{{ module.faqCount }} Questions</span>
                            </div>
                        </div>
                    </div>
                    <a :href="module.faqIndexUrl" class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1" title="Manage questions">
                        <i class="ti ti-list-details"></i> Manage Questions
                    </a>
                </div>
                <div v-else class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle"
                    style="border-style:dashed !important;">
                    <span class="text-muted small"><i class="ti ti-help-circle me-1"></i>No FAQ questions for this module yet.</span>
                    <a :href="module.faqIndexUrl" class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1">
                        <i class="ti ti-plus"></i> Add FAQ Question
                    </a>
                </div>
            </div>

            <!-- Module Assessment Test -->
            <div class="px-3 pb-3">
                <div v-if="module.quiz"
                    class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                            style="width:34px;height:34px;background:#eef2ff;color:#6366f1;"><i class="ti ti-clipboard-check"></i></span>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <strong class="text-truncate">{{ module.quiz.title }}</strong>
                                <span class="badge bg-info">{{ module.quiz.questionsCount }} Questions</span>
                                <span class="badge bg-primary">{{ module.quiz.perAttempt }} Per attempt</span>
                                <span class="badge bg-light text-dark border">{{ module.quiz.passPercentage }}% Pass mark</span>
                                <span class="badge" :class="module.quiz.isPublished ? 'bg-success' : 'bg-secondary'">
                                    {{ module.quiz.isPublished ? 'Published' : 'Draft' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <a :href="module.quiz.questionsUrl" class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1" title="Manage questions">
                        <i class="ti ti-list-details"></i> Manage Questions
                    </a>
                </div>
                <div v-else class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle"
                    style="border-style:dashed !important;">
                    <span class="text-muted small"><i class="ti ti-clipboard-off me-1"></i>No assessment test for this module yet.</span>
                    <button type="button" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1" @click="openAddAssessment">
                        <i class="ti ti-plus"></i> Add Assessment Test
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
