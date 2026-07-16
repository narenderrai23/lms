<script setup>
/**
 * Per-question translations panel (the Livewire question-translations partial's
 * counterpart): a status chip per configured language, an inline edit form for
 * the open (question, locale), and re-translate actions.
 *
 * The parent keeps only one panel open at a time, matching the original.
 */
import { computed } from 'vue';

const props = defineProps({
    question: { type: Object, required: true },
    locales: { type: Array, required: true },
    labels: { type: Object, required: true },
    // The open translation editor: { questionId, locale } or null.
    editing: { type: Object, default: null },
    form: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    busy: { type: String, default: null },   // 'all' | locale code | null
});

const emit = defineEmits(['open', 'close', 'save', 'retranslate', 'update:form']);

// Badge styling per translation state — mirrors the $badge map in the partial.
const BADGE = {
    done: ['bg-success-subtle text-success', 'ti-circle-check', 'translation_done'],
    edited: ['bg-info-subtle text-info', 'ti-pencil', 'translation_edited'],
    failed: ['bg-danger-subtle text-danger', 'ti-alert-triangle', 'translation_failed'],
    pending: ['bg-secondary-subtle text-secondary', 'ti-clock', 'translation_pending'],
};

const localeName = (code) => props.locales.find((l) => l.code === code)?.name || code.toUpperCase();

function badgeFor(state) {
    const [cls, icon, labelKey] = BADGE[state] || BADGE.pending;
    return { cls, icon, label: props.labels[labelKey] };
}

const isOpen = computed(() =>
    props.editing && props.editing.questionId === props.question.id ? props.editing.locale : null);

const LETTERS = [
    { letter: 'A', field: 'option_a' },
    { letter: 'B', field: 'option_b' },
    { letter: 'C', field: 'option_c' },
    { letter: 'D', field: 'option_d' },
];

function set(field, value) {
    emit('update:form', { ...props.form, [field]: value });
}

function firstError(field) {
    const e = props.errors[field];
    return Array.isArray(e) ? e[0] : e || null;
}
</script>

<template>
    <div v-if="locales.length" class="qbank-i18n border-top mt-3 pt-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <span class="small fw-semibold text-muted">
                <i class="ti ti-language"></i> {{ labels.translations }}
            </span>
            <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                    :disabled="busy === 'all'"
                    @click="emit('retranslate', { questionId: question.id, locale: null })">
                <span v-if="busy !== 'all'"><i class="ti ti-refresh"></i> {{ labels.retranslate_all }}</span>
                <span v-else><span class="spinner-border spinner-border-sm"></span> {{ labels.retranslate_all }}</span>
            </button>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button v-for="t in question.translations" :key="t.locale"
                    type="button"
                    class="btn btn-sm border d-inline-flex align-items-center gap-1"
                    :class="badgeFor(t.state).cls"
                    @click="emit('open', { questionId: question.id, locale: t.locale })">
                <i class="ti" :class="badgeFor(t.state).icon"></i>
                <strong>{{ localeName(t.locale) }}</strong>
                <span class="opacity-75">· {{ badgeFor(t.state).label }}</span>
            </button>
        </div>

        <div v-if="isOpen" class="border rounded-3 p-3 bg-light mt-2">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fw-semibold">{{ localeName(isOpen) }}</span>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                            :disabled="busy === isOpen"
                            @click="emit('retranslate', { questionId: question.id, locale: isOpen })">
                        <span v-if="busy !== isOpen"><i class="ti ti-refresh"></i> {{ labels.retranslate }}</span>
                        <span v-else><span class="spinner-border spinner-border-sm"></span> {{ labels.retranslate }}</span>
                    </button>
                    <button type="button" class="btn-close" @click="emit('close')"></button>
                </div>
            </div>

            <form @submit.prevent="emit('save')">
                <div class="mb-2">
                    <label class="form-label mb-1">{{ labels.question_text }}</label>
                    <textarea rows="2" class="form-control form-control-sm"
                              :class="{ 'is-invalid': firstError('question') }"
                              :value="form.question"
                              @input="set('question', $event.target.value)"></textarea>
                    <div v-if="firstError('question')" class="invalid-feedback">{{ firstError('question') }}</div>
                </div>

                <div class="row g-2">
                    <div v-for="o in LETTERS" :key="o.letter" class="col-12 col-md-6">
                        <label class="form-label mb-1">
                            {{ labels.option }} {{ o.letter }}
                            <i v-if="o.letter === question.correctOption"
                               class="ti ti-circle-check-filled text-success" :title="labels.correct_answer"></i>
                        </label>
                        <input type="text" class="form-control form-control-sm"
                               :class="{ 'is-invalid': firstError(o.field) }"
                               :value="form[o.field]"
                               @input="set(o.field, $event.target.value)">
                        <div v-if="firstError(o.field)" class="text-danger small mt-1">{{ firstError(o.field) }}</div>
                    </div>
                </div>

                <div class="mt-2">
                    <label class="form-label mb-1">{{ labels.explanation }}
                        <span class="text-muted">({{ labels.optional }})</span></label>
                    <textarea rows="2" class="form-control form-control-sm"
                              :value="form.explanation"
                              @input="set('explanation', $event.target.value)"></textarea>
                </div>

                <div class="d-flex align-items-center justify-content-between mt-2">
                    <small class="text-muted"><i class="ti ti-info-circle"></i> {{ labels.translation_edit_hint }}</small>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="ti ti-device-floppy"></i> {{ labels.save_translation }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
