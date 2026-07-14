<script setup>
/**
 * Add/edit reel form (Vue port of the Livewire reel-form-fields partial). Fields:
 * title, target module (dropdown), source (upload | vimeo), the Vimeo URL or the
 * chunked Uppy uploader, and release day. Emits `saved` (with the server's
 * refreshed payload) on success and `cancel` to close.
 */
import { reactive, ref, computed, watch } from 'vue';
import { request } from '../lib/api.js';
import { useChunkedUpload } from '../lib/useChunkedUpload.js';

const props = defineProps({
    urls: { type: Object, required: true },
    modules: { type: Array, required: true },
    reel: { type: Object, default: null }, // null = add
});
const emit = defineEmits(['saved', 'cancel']);

const form = reactive({
    title: props.reel?.title ?? '',
    module_id: props.reel?.moduleId ?? (props.modules[0]?.id ?? null),
    source: props.reel?.source === 'vimeo' ? 'vimeo' : 'upload',
    vimeo_url: props.reel?.vimeoUrl ?? '',
    release_day: props.reel?.releaseDay ?? 1,
    upload_token: null,
});

const errors = ref({});
const saving = ref(false);

const fileOptional = computed(() => !!(props.reel && props.reel.hasFile));
const useVimeo = computed(() => form.source === 'vimeo');

const { mount: uppyMount, uploading, token: uploadToken } = useChunkedUpload({
    createUrl: props.urls.chunkCreate,
    mpBase: props.urls.chunkBase,
});
watch(uploadToken, (v) => { form.upload_token = v; });

const canSubmit = computed(() => {
    if (useVimeo.value) { return true; }
    if (uploading.value) { return false; }
    if (fileOptional.value) { return true; }
    return !!form.upload_token;
});

async function submit() {
    saving.value = true;
    errors.value = {};
    try {
        const data = await request(props.reel ? props.reel.updateUrl : props.urls.reelStore, {
            method: 'POST',
            body: {
                title: form.title,
                module_id: form.module_id,
                source: form.source,
                vimeo_url: form.vimeo_url,
                release_day: form.release_day,
                upload_token: form.upload_token,
            },
        });
        emit('saved', data);
    } catch (e) {
        errors.value = e.errors || {};
        if (!e.status) { console.error(e); }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <form @submit.prevent="submit" class="lms-reel-form">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label">Reel title <span class="text-danger">*</span></label>
                <input type="text" v-model="form.title" class="form-control" :class="{ 'is-invalid': errors.title }">
                <div v-if="errors.title" class="text-danger small">{{ errors.title[0] }}</div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Module <span class="text-danger">*</span></label>
                <select v-model="form.module_id" class="form-select" :class="{ 'is-invalid': errors.module_id }">
                    <option v-for="m in modules" :key="m.id" :value="m.id">{{ m.position }}. {{ m.title }}</option>
                </select>
                <div v-if="errors.module_id" class="text-danger small">{{ errors.module_id[0] }}</div>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label">Source <span class="text-danger">*</span></label>
                <select v-model="form.source" class="form-select">
                    <option value="upload">Upload</option>
                    <option value="vimeo">Vimeo</option>
                </select>
                <div v-if="errors.source" class="text-danger small">{{ errors.source[0] }}</div>
            </div>

            <div v-show="!useVimeo" class="col-12 col-md-5">
                <label class="form-label">File <span class="text-danger">*</span></label>
                <div ref="uppyMount"></div>
                <div v-if="fileOptional && reel.previewUrl" class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                    <a :href="reel.previewUrl" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-eye"></i> Preview
                    </a>
                    <small class="text-muted">Leave empty to keep the existing file.</small>
                </div>
                <div v-if="errors.file" class="text-danger small">{{ errors.file[0] }}</div>
            </div>

            <div v-show="useVimeo" class="col-12 col-md-5">
                <label class="form-label">Vimeo URL <span class="text-danger">*</span></label>
                <input type="text" v-model="form.vimeo_url" class="form-control" placeholder="https://vimeo.com/123456789">
                <small class="text-muted">Paste the Vimeo link or id.</small>
                <div v-if="errors.vimeo_url" class="text-danger small">{{ errors.vimeo_url[0] }}</div>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">Release day</label>
                <input type="number" v-model.number="form.release_day" class="form-control" min="1">
                <div v-if="errors.release_day" class="text-danger small">{{ errors.release_day[0] }}</div>
            </div>

            <div class="col-12 mt-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" :disabled="saving || !canSubmit">
                    <i class="ti ti-upload"></i>
                    <span v-if="!saving">{{ reel ? 'Save Reel' : 'Upload Reel' }}</span>
                    <span v-else>…</span>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" @click="emit('cancel')">Cancel</button>
            </div>
        </div>
    </form>
</template>
