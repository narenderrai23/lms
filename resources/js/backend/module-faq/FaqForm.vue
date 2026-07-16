<script setup>
/**
 * Shared FAQ add/edit fields — used by both the "Add" card and each row's inline
 * "Edit" form (the Livewire faq-form-fields partial's counterpart).
 */
const props = defineProps({
    modelValue: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    labels: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'submit', 'cancel']);

function set(field, value) {
    emit('update:modelValue', { ...props.modelValue, [field]: value });
}

function firstError(field) {
    const e = props.errors[field];
    return Array.isArray(e) ? e[0] : e || null;
}
</script>

<template>
    <form @submit.prevent="emit('submit')">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">{{ labels.faq_question }}</label>
                <span class="text-danger">*</span>
                <input type="text" class="form-control"
                       :class="{ 'is-invalid': firstError('question') }"
                       :placeholder="labels.faq_question_placeholder"
                       :value="modelValue.question"
                       @input="set('question', $event.target.value)">
                <div v-if="firstError('question')" class="invalid-feedback">{{ firstError('question') }}</div>
            </div>

            <div class="col-12">
                <label class="form-label">{{ labels.faq_answer }}</label>
                <span class="text-danger">*</span>
                <textarea rows="5" class="form-control"
                          :class="{ 'is-invalid': firstError('answer') }"
                          :value="modelValue.answer"
                          @input="set('answer', $event.target.value)"></textarea>
                <small class="text-muted">{{ labels.faq_answer_hint }}</small>
                <div v-if="firstError('answer')" class="invalid-feedback">{{ firstError('answer') }}</div>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label">{{ labels.release_day }}</label>
                <input type="number" min="1" class="form-control"
                       :class="{ 'is-invalid': firstError('releaseDay') }"
                       :value="modelValue.releaseDay"
                       @input="set('releaseDay', $event.target.value)">
                <div v-if="firstError('releaseDay')" class="invalid-feedback">{{ firstError('releaseDay') }}</div>
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm" :disabled="saving">
                    <i class="ti ti-device-floppy"></i> {{ labels.save_faq }}
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" @click="emit('cancel')">
                    {{ labels.cancel }}
                </button>
            </div>
        </div>
    </form>
</template>
