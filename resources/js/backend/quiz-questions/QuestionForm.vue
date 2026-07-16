<script setup>
/**
 * Shared question form — used by both the "Add Question" card and each row's
 * inline "Edit" form (the Livewire question-form-fields partial's counterpart).
 *
 * `modelValue` is the flat field object the controller expects; the parent owns
 * submission and the server's per-field errors.
 */
const props = defineProps({
    modelValue: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    labels: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'submit', 'cancel']);

const LETTERS = [
    { letter: 'A', field: 'option_a' },
    { letter: 'B', field: 'option_b' },
    { letter: 'C', field: 'option_c' },
    { letter: 'D', field: 'option_d' },
];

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
        <div class="mb-2">
            <label class="form-label">{{ labels.question_text }}</label>
            <span class="text-danger">*</span>
            <textarea rows="2" class="form-control form-control-sm"
                      :class="{ 'is-invalid': firstError('question') }"
                      :value="modelValue.question"
                      @input="set('question', $event.target.value)"></textarea>
            <div v-if="firstError('question')" class="invalid-feedback">{{ firstError('question') }}</div>
        </div>

        <div class="row g-2">
            <div v-for="o in LETTERS" :key="o.letter" class="col-12 col-md-6">
                <label class="form-label mb-1">{{ labels.option }} {{ o.letter }}</label>
                <span class="text-danger">*</span>
                <div class="input-group input-group-sm">
                    <div class="input-group-text">
                        <input type="radio" class="form-check-input mt-0"
                               :value="o.letter"
                               :checked="modelValue.correct_option === o.letter"
                               @change="set('correct_option', o.letter)"
                               :title="labels.correct_answer">
                    </div>
                    <input type="text" class="form-control"
                           :class="{ 'is-invalid': firstError(o.field) }"
                           :value="modelValue[o.field]"
                           @input="set(o.field, $event.target.value)">
                </div>
                <div v-if="firstError(o.field)" class="text-danger small mt-1">{{ firstError(o.field) }}</div>
            </div>
        </div>
        <div v-if="firstError('correct_option')" class="text-danger small mt-1">{{ firstError('correct_option') }}</div>
        <small class="text-muted d-block mt-1">
            <i class="ti ti-info-circle"></i> {{ labels.correct_answer }}: {{ labels.option }} ◉
        </small>

        <div class="row g-2 mt-1">
            <div class="col-12 col-md-6">
                <label class="form-label">{{ labels.topic }}
                    <span class="text-muted">({{ labels.optional }})</span></label>
                <input type="text" maxlength="255" class="form-control form-control-sm"
                       :value="modelValue.topic"
                       @input="set('topic', $event.target.value)">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label">{{ labels.difficulty }}
                    <span class="text-muted">({{ labels.optional }})</span></label>
                <select class="form-select form-select-sm"
                        :value="modelValue.difficulty"
                        @change="set('difficulty', $event.target.value)">
                    <option value="">—</option>
                    <option value="E">{{ labels.difficulty_e }}</option>
                    <option value="M">{{ labels.difficulty_m }}</option>
                    <option value="H">{{ labels.difficulty_h }}</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">{{ labels.explanation }}
                    <span class="text-muted">({{ labels.optional }})</span></label>
                <textarea rows="2" class="form-control form-control-sm"
                          :value="modelValue.explanation"
                          @input="set('explanation', $event.target.value)"></textarea>
            </div>
        </div>

        <div class="mt-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm" :disabled="saving">
                <span v-if="!saving"><i class="ti ti-device-floppy"></i> {{ labels.save_question }}</span>
                <span v-else><span class="spinner-border spinner-border-sm"></span> {{ labels.save_question }}</span>
            </button>
            <button type="button" class="btn btn-light btn-sm" :disabled="saving" @click="emit('cancel')">
                {{ labels.cancel }}
            </button>
        </div>
    </form>
</template>
