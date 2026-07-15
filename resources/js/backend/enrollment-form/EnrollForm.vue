<script setup>
/**
 * "Enroll a student" form — Vue island (migrated off the Livewire
 * course.enrollment-form component).
 *
 * Submits as a plain HTML POST to EnrollmentsController@store rather than via
 * fetch: store() already owns validation (StoreEnrollmentRequest), the flash
 * message, the access log and the ?redirect= handling, and a native submit keeps
 * every one of those behaviours byte-for-byte. If it rejects, Laravel bounces
 * back to create() and the payload re-seeds `values`/`errors` below.
 *
 * Vue's job is the reactive part Livewire used to give us: validating a field as
 * soon as it is filled, so "already enrolled" appears when the student and course
 * are both chosen — not after a round trip.
 */
import { ref, reactive } from 'vue';

const props = defineProps({
    initial: { type: Object, required: true },
});

const values = reactive({ ...props.initial.values });
// Seeded from the session bag after a rejected POST, then owned by validateField.
const errors = reactive({ ...(props.initial.errors || {}) });
const submitting = ref(false);

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function firstError(field) {
    const e = errors[field];
    return Array.isArray(e) ? e[0] : e || null;
}

function setErrors(field, incoming) {
    // Only touch the fields we asked about: a partial validate must not clear an
    // error the server raised for a field the admin has not revisited.
    const next = incoming[field];
    if (next && next.length) { errors[field] = next; } else { delete errors[field]; }
}

/**
 * Ask the server to check one field. Mirrors the Livewire `updated()` hook,
 * including its quirk: the duplicate rule spans both student and course, so
 * changing the course must re-check the student too.
 */
async function validateField(field) {
    if (!props.initial.validateUrl) return;

    const fields = field === 'course_id' && values.student_id
        ? ['course_id', 'student_id']
        : [field];

    const body = {};
    for (const f of fields) { body[f] = values[f]; }
    // The uniqueness rule reads course_id off the payload, so it has to travel
    // with the request even when we are only asking about student_id.
    if (fields.includes('student_id')) { body.course_id = values.course_id; }
    if (field === 'expires_at') { body.started_at = values.started_at; }

    try {
        const r = await fetch(props.initial.validateUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(body),
        });
        if (!r.ok) return;               // never block submit on a validate hiccup
        const data = await r.json();
        fields.forEach((f) => setErrors(f, data.errors || {}));
    } catch (e) {
        // Offline or a blip: stay quiet. store() re-validates server-side anyway.
    }
}
</script>

<template>
    <form :action="initial.storeUrl" method="POST" @submit="submitting = true">
        <input type="hidden" name="_token" :value="csrf">
        <input v-if="initial.redirect" type="hidden" name="redirect" :value="initial.redirect">

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="student_id">{{ initial.labels.student }}</label>
                <span class="text-danger">*</span>
                <select id="student_id" name="student_id" v-model="values.student_id"
                        class="form-select" :class="{ 'is-invalid': firstError('student_id') }"
                        @blur="validateField('student_id')"
                        @change="validateField('student_id')">
                    <option :value="null">{{ initial.labels.select_student }}</option>
                    <option v-for="s in initial.students" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
                <div v-if="firstError('student_id')" class="text-danger small mt-1">{{ firstError('student_id') }}</div>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="course_id">{{ initial.labels.course }}</label>
                <span class="text-danger">*</span>
                <select id="course_id" name="course_id" v-model="values.course_id"
                        class="form-select" :class="{ 'is-invalid': firstError('course_id') }"
                        @blur="validateField('course_id')"
                        @change="validateField('course_id')">
                    <option :value="null">{{ initial.labels.select_course }}</option>
                    <option v-for="c in initial.courses" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
                <div v-if="firstError('course_id')" class="text-danger small mt-1">{{ firstError('course_id') }}</div>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="started_at">{{ initial.labels.started_at }}</label>
                <input id="started_at" name="started_at" type="date" v-model="values.started_at"
                       class="form-control" :class="{ 'is-invalid': firstError('started_at') }"
                       @blur="validateField('started_at')">
                <div v-if="firstError('started_at')" class="text-danger small mt-1">{{ firstError('started_at') }}</div>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="expires_at">{{ initial.labels.expires_at }}</label>
                <input id="expires_at" name="expires_at" type="date" v-model="values.expires_at"
                       class="form-control" :class="{ 'is-invalid': firstError('expires_at') }"
                       @blur="validateField('expires_at')">
                <div v-if="firstError('expires_at')" class="text-danger small mt-1">{{ firstError('expires_at') }}</div>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label" for="status">{{ initial.labels.status }}</label>
                <span class="text-danger">*</span>
                <select id="status" name="status" v-model="values.status"
                        class="form-select" :class="{ 'is-invalid': firstError('status') }"
                        @blur="validateField('status')">
                    <option v-for="s in initial.statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
                <div v-if="firstError('status')" class="text-danger small mt-1">{{ firstError('status') }}</div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary" :disabled="submitting">
                    <i class="ti ti-device-floppy"></i> {{ initial.labels.submit }}
                </button>
            </div>
        </div>
    </form>
</template>
