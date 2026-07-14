<script setup>
/**
 * One content row inside a module: type icon, title + badges, release-day / size
 * (or Vimeo link) meta, the flipbook status badge + regenerate button for
 * uploaded PDFs, edit/delete actions, and the inline edit form when open.
 */
import { computed, inject } from 'vue';
import ContentForm from './ContentForm.vue';
import { request } from '../lib/api.js';

const props = defineProps({
    module: { type: Object, required: true },
    content: { type: Object, required: true },
});

const ctx = inject('modulesCtx');

const isEditing = computed(() => ctx.editingContentId.value === props.content.id);
const ucfirst = (s) => (s ? s.charAt(0).toUpperCase() + s.slice(1) : s);
const accent = computed(() => props.content.color);

const FLIP_META = {
    ready: ['bg-success-subtle text-success', 'ti-photo-check'],
    processing: ['bg-info-subtle text-info', 'ti-loader'],
    pending: ['bg-warning-subtle text-warning', 'ti-clock'],
    failed: ['bg-danger-subtle text-danger', 'ti-alert-triangle'],
    none: ['bg-secondary-subtle text-secondary', 'ti-photo-off'],
};
const flipMeta = computed(() => FLIP_META[props.content.flipbook?.status] || FLIP_META.none);

async function removeContent() {
    if (!window.confirm('Delete this content?')) { return; }
    try {
        const data = await request(props.content.deleteUrl, { method: 'DELETE' });
        ctx.applyResult(data);
    } catch (e) {
        console.error(e);
        window.alert('Could not delete the content.');
    }
}

async function regenerate() {
    try {
        const data = await request(props.content.flipbook.regenerateUrl, { method: 'POST' });
        ctx.applyResult(data);
    } catch (e) {
        console.error(e);
    }
}
</script>

<template>
    <div class="content-item content-row" :data-content-id="content.id">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center min-w-0">
                <i class="ti ti-grip-vertical content-drag-handle" role="button" title="Drag to reorder"></i>
                <span class="content-row__icon" :style="{ background: accent + '1a', color: accent }">
                    <i :class="content.icon"></i>
                </span>
                <div class="min-w-0">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <strong class="text-truncate">{{ content.title }}</strong>
                        <span class="badge content-type-badge" :style="{ background: accent + '1a', color: accent }">{{ ucfirst(content.type) }}</span>
                        <span v-if="content.source === 'vimeo'" class="badge bg-primary-subtle text-primary">
                            <i class="ti ti-brand-vimeo"></i> Vimeo
                        </span>
                    </div>
                    <small class="text-muted">
                        <i class="ti ti-calendar-event me-1"></i>Release day: {{ content.releaseDay }}
                        <template v-if="content.source === 'vimeo'">
                            · <a :href="content.externalUrl" target="_blank" rel="noopener">Vimeo link</a>
                        </template>
                        <template v-else>· {{ content.sizeHuman }}</template>
                    </small>
                </div>
            </div>
            <div class="d-flex gap-1 flex-shrink-0">
                <template v-if="content.flipbook">
                    <span class="badge d-inline-flex align-items-center gap-1" :class="flipMeta[0]" title="Flipbook status">
                        <i class="ti" :class="flipMeta[1]"></i>
                        {{ content.flipbook.statusLabel }}
                        <template v-if="content.flipbook.ready"> · {{ content.flipbook.pageCount }} pages</template>
                    </span>
                    <button class="btn btn-outline-info btn-sm" type="button" @click="regenerate" title="Regenerate flipbook">
                        <i class="ti ti-refresh"></i>
                    </button>
                </template>
                <button class="btn btn-outline-primary btn-sm" type="button" @click="ctx.startEditContent(content.id)" title="Edit content">
                    <i class="ti ti-pencil"></i>
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" @click="removeContent" title="Delete content">
                    <i class="ti ti-trash"></i>
                </button>
            </div>
        </div>

        <!-- Edit this content -->
        <div v-if="isEditing" class="pb-3 pt-2">
            <div class="border rounded p-3 bg-light">
                <ContentForm :module="module" :content="content" />
            </div>
        </div>
    </div>
</template>
