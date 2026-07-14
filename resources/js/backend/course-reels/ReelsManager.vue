<script setup>
/**
 * Root of the "Reels" island — the Vue rewrite of the Livewire ReelsManager.
 * Holds the flat reel list (replaced by the server's refreshed list after every
 * mutation), the inline notice banner, and a single add / edit reel form open at
 * a time. Reels are course content of type=reel.
 */
import { ref } from 'vue';
import ReelForm from './ReelForm.vue';
import { request } from '../lib/api.js';

const props = defineProps({ initial: { type: Object, required: true } });

const urls = props.initial.urls;
const modules = props.initial.modules || [];
const reels = ref(props.initial.reels || []);

const notice = ref('');
const showAddReel = ref(false);
const editingReelId = ref(null);

function startAdd() {
    editingReelId.value = null;
    showAddReel.value = true;
}
function startEdit(id) {
    showAddReel.value = false;
    editingReelId.value = id;
}
function onSaved(data) {
    if (data && data.reels) { reels.value = data.reels; }
    if (data && data.notice) { notice.value = data.notice; }
    showAddReel.value = false;
    editingReelId.value = null;
}

async function removeReel(reel) {
    if (!window.confirm('Delete this reel?')) { return; }
    try {
        const data = await request(reel.deleteUrl, { method: 'DELETE' });
        onSaved(data);
    } catch (e) {
        console.error(e);
        window.alert('Could not delete the reel.');
    }
}
</script>

<template>
    <div class="lms-reels-manager">
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = ''"></button>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <h5 class="mb-0 d-inline-flex align-items-center gap-2"><i class="ti ti-movie"></i> Reels</h5>
                <div class="ms-auto">
                    <button v-if="modules.length" class="btn btn-success btn-sm" type="button" @click="startAdd">
                        <i class="ti ti-plus"></i> Reel
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div v-if="!modules.length" class="alert alert-info mb-0">
                    <i class="ti ti-info-circle"></i> This course has no modules yet.
                </div>
                <template v-else>
                    <div v-if="showAddReel" class="border rounded p-3 bg-light mb-3">
                        <ReelForm :urls="urls" :modules="modules" :reel="null" @saved="onSaved" @cancel="showAddReel = false" />
                    </div>

                    <div v-for="reel in reels" :key="reel.id" class="content-row">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center min-w-0">
                                <span class="content-row__icon" style="background:#ec48991a;color:#ec4899;">
                                    <i class="ti ti-movie"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <strong class="text-truncate">{{ reel.title }}</strong>
                                        <span v-if="reel.source === 'vimeo'" class="badge bg-primary-subtle text-primary">
                                            <i class="ti ti-brand-vimeo"></i> Vimeo
                                        </span>
                                    </div>
                                    <small class="text-muted">
                                        <i class="ti ti-list-check me-1"></i>{{ reel.moduleTitle || '—' }}
                                        · <i class="ti ti-calendar-event me-1"></i>Release day: {{ reel.releaseDay }}
                                        <template v-if="reel.source === 'vimeo'">
                                            · <a :href="reel.externalUrl" target="_blank" rel="noopener">Vimeo link</a>
                                        </template>
                                        <template v-else>· {{ reel.sizeHuman }}</template>
                                    </small>
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                <button class="btn btn-outline-primary btn-sm" type="button" @click="startEdit(reel.id)" title="Edit reel">
                                    <i class="ti ti-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm" @click="removeReel(reel)" title="Delete reel">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </div>
                        </div>

                        <div v-if="editingReelId === reel.id" class="border rounded p-3 bg-light mt-2">
                            <ReelForm :urls="urls" :modules="modules" :reel="reel" @saved="onSaved" @cancel="editingReelId = null" />
                        </div>
                    </div>

                    <p v-if="!reels.length" class="text-muted mb-0">No reels yet.</p>
                </template>
            </div>
        </div>
    </div>
</template>
