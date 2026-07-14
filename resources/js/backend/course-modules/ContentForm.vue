<script setup>
/**
 * Shared add/edit content form (the Vue port of the Livewire
 * content-form-fields partial + its type/source/Uppy script). Handles:
 *   - the type ⇄ source show/hide rules (Vimeo only for video/reel, markmap only
 *     for mindmap, typed text only for FAQ),
 *   - the chunked Uppy S3-multipart uploader (finished uploadId → upload_token),
 *   - the mind-map outline live preview (delegated to window.LmsMarkmapPreview on
 *     the host page) + native-fullscreen editing,
 *   - create (module.contentStoreUrl) / update (content.updateUrl) submit, both
 *     POST, surfacing 422 field errors inline.
 */
import { ref, reactive, computed, watch, inject } from 'vue';
import { request } from '../lib/api.js';
import { useChunkedUpload } from '../lib/useChunkedUpload.js';

const props = defineProps({
    module: { type: Object, required: true },
    content: { type: Object, default: null }, // null = add
});

const ctx = inject('modulesCtx');

const form = reactive({
    title: props.content?.title ?? '',
    type: props.content?.type ?? 'video',
    source: props.content?.source ?? 'upload',
    summary: props.content?.summary ?? '',
    release_day: props.content?.releaseDay ?? 1,
    body: props.content?.body ?? '',
    vimeo_url: props.content?.vimeoUrl ?? '',
    upload_token: null,
});

const errors = ref({});
const saving = ref(false);

// Chunked Uppy uploader (shared composable); its finished uploadId feeds the form.
const { mount: uppyMount, uploading, token: uploadToken } = useChunkedUpload({
    createUrl: ctx.urls.chunkCreate,
    mpBase: ctx.urls.chunkBase,
});
watch(uploadToken, (v) => { form.upload_token = v; });

// On edit of an uploaded file, a new file is optional (keep the existing one).
const fileOptional = computed(() => !!(props.content && props.content.hasFile));

/* ── type ⇄ source visibility ─────────────────────────────────────────── */
const isVideo = computed(() => ['video', 'reel'].includes(form.type));
const isMindmap = computed(() => form.type === 'mindmap');
const isFaq = computed(() => form.type === 'faq');
const showSource = computed(() => isVideo.value || isMindmap.value || isFaq.value);
const useVimeo = computed(() => isVideo.value && form.source === 'vimeo');
const useMarkmap = computed(() => isMindmap.value && form.source === 'markmap');
const useText = computed(() => isFaq.value && form.source === 'text');
const showFile = computed(() => !(useVimeo.value || useMarkmap.value || useText.value));

// Reset a source that no longer applies to the chosen type.
watch(() => form.type, () => {
    if (form.source === 'vimeo' && !isVideo.value) { form.source = 'upload'; }
    if (form.source === 'markmap' && !isMindmap.value) { form.source = 'upload'; }
    if (form.source === 'text' && !isFaq.value) { form.source = 'upload'; }
});

const canSubmit = computed(() => {
    if (['vimeo', 'markmap', 'text'].includes(form.source)) { return true; }
    if (uploading.value) { return false; }
    if (fileOptional.value) { return true; }
    return !!form.upload_token;
});

/* ── Mind-map outline preview / fullscreen ────────────────────────────── */
const markmapWrap = ref(null);
function previewMarkmap() {
    if (window.LmsMarkmapPreview && typeof window.LmsMarkmapPreview.show === 'function') {
        window.LmsMarkmapPreview.show(form.body, form.title);
    }
}
function toggleMarkmapFullscreen() {
    const el = markmapWrap.value;
    if (!el) { return; }
    if (document.fullscreenElement === el) { document.exitFullscreen(); }
    else if (el.requestFullscreen) { el.requestFullscreen(); }
}

/* ── Submit ───────────────────────────────────────────────────────────── */
async function submit() {
    saving.value = true;
    errors.value = {};
    try {
        const data = await request(props.content ? props.content.updateUrl : props.module.contentStoreUrl, {
            method: 'POST',
            body: {
                title: form.title,
                type: form.type,
                source: form.source,
                summary: form.summary,
                release_day: form.release_day,
                body: form.body,
                vimeo_url: form.vimeo_url,
                upload_token: form.upload_token,
            },
        });
        ctx.applyResult(data);
        ctx.cancelContentForm();
    } catch (e) {
        errors.value = e.errors || {};
        if (!e.status) { console.error(e); }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <form @submit.prevent="submit" class="lms-content-form">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label">Content title <span class="text-danger">*</span></label>
                <input type="text" v-model="form.title" class="form-control" :class="{ 'is-invalid': errors.title }">
                <div v-if="errors.title" class="text-danger small">{{ errors.title[0] }}</div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Type <span class="text-danger">*</span></label>
                <select v-model="form.type" class="form-select">
                    <option value="video">Video</option>
                    <option value="reel">Reel</option>
                    <option value="audio">Audio</option>
                    <option value="pdf">PDF</option>
                    <option value="mindmap">Mind Map</option>
                    <option value="faq">FAQ</option>
                </select>
                <div v-if="errors.type" class="text-danger small">{{ errors.type[0] }}</div>
            </div>
            <div v-show="showSource" class="col-12 col-md-2">
                <label class="form-label">Source <span class="text-danger">*</span></label>
                <select v-model="form.source" class="form-select">
                    <option value="upload">Upload</option>
                    <option v-if="isVideo" value="vimeo">Vimeo</option>
                    <option v-if="isMindmap" value="markmap">Interactive outline</option>
                    <option v-if="isFaq" value="text">Typed text</option>
                </select>
                <div v-if="errors.source" class="text-danger small">{{ errors.source[0] }}</div>
            </div>

            <div v-show="showFile" class="col-12 col-md-5">
                <label class="form-label">File <span class="text-danger">*</span></label>
                <div ref="uppyMount"></div>
                <div v-if="fileOptional && content.previewUrl" class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                    <a :href="content.previewUrl" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-eye"></i> Preview
                    </a>
                    <small class="text-muted">Leave empty to keep the existing file.</small>
                </div>
                <div v-if="errors.file" class="text-danger small">{{ errors.file[0] }}</div>
            </div>

            <div v-show="useMarkmap" class="col-12" ref="markmapWrap">
                <label class="form-label">Mind map outline <span class="text-danger">*</span></label>
                <textarea v-model="form.body" rows="8" class="form-control"
                    placeholder="# Topic&#10;## Section&#10;- Point"></textarea>
                <small class="text-muted">One line per node; indent with # / - to nest.</small>
                <div class="mt-2 d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" @click="previewMarkmap">
                        <i class="ti ti-eye"></i> Preview
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" @click="toggleMarkmapFullscreen">
                        <i class="ti ti-arrows-maximize"></i> Fullscreen
                    </button>
                </div>
            </div>

            <div v-show="useText" class="col-12">
                <label class="form-label">Answer text <span class="text-danger">*</span></label>
                <textarea v-model="form.body" rows="8" class="form-control"></textarea>
                <small class="text-muted">Plain text; links are auto-detected for students.</small>
            </div>

            <div v-show="useVimeo" class="col-12 col-md-5">
                <label class="form-label">Vimeo URL <span class="text-danger">*</span></label>
                <input type="text" v-model="form.vimeo_url" class="form-control" placeholder="https://vimeo.com/123456789">
                <small class="text-muted">Paste the Vimeo link or id.</small>
                <div v-if="errors.vimeo_url" class="text-danger small">{{ errors.vimeo_url[0] }}</div>
            </div>

            <div v-if="errors.body" class="col-12"><div class="text-danger small">{{ errors.body[0] }}</div></div>

            <div class="col-6 col-md-3">
                <label class="form-label">Release day</label>
                <input type="number" v-model.number="form.release_day" class="form-control" min="1">
                <div v-if="errors.release_day" class="text-danger small">{{ errors.release_day[0] }}</div>
            </div>

            <div class="col-12 mt-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" :disabled="saving || !canSubmit">
                    <i class="ti ti-upload"></i>
                    <span v-if="!saving">{{ content ? 'Save Content' : 'Upload Content' }}</span>
                    <span v-else>…</span>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" @click="ctx.cancelContentForm">Cancel</button>
            </div>
        </div>
    </form>
</template>
