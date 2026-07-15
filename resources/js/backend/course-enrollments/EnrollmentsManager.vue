<script setup>
/**
 * "Enrolled Students" island — the Vue rewrite of the Livewire
 * EnrollmentsManager. Enroll / unenroll without a page reload: holds the enrolled
 * list + the students still available (both replaced by the server's refreshed
 * lists after each mutation), an inline enroll form, and per-row progress + unenroll.
 */
import { reactive, ref } from 'vue';
import { request } from '../lib/api.js';

const props = defineProps({ initial: { type: Object, required: true } });

const urls = props.initial.urls;
const can = props.initial.can || { add: false, delete: false };
const enrollments = ref(props.initial.enrollments || []);
const availableStudents = ref(props.initial.availableStudents || []);

const notice = ref('');
const showEnroll = ref(false);
const saving = ref(false);
const errors = ref({});
const form = reactive({ student_id: '', started_at: '', expires_at: '' });

function resetForm() {
    form.student_id = '';
    form.started_at = '';
    form.expires_at = '';
    errors.value = {};
}

function applyResult(data) {
    if (data.enrollments) { enrollments.value = data.enrollments; }
    if (data.availableStudents) { availableStudents.value = data.availableStudents; }
    if (data.notice) { notice.value = data.notice; }
}

async function enroll() {
    saving.value = true;
    errors.value = {};
    try {
        const data = await request(urls.enrollStore, {
            body: {
                student_id: form.student_id,
                started_at: form.started_at || null,
                expires_at: form.expires_at || null,
            },
        });
        applyResult(data);
        showEnroll.value = false;
        resetForm();
    } catch (e) {
        errors.value = e.errors || {};
        if (!e.status) { console.error(e); }
    } finally {
        saving.value = false;
    }
}

async function unenroll(enrollment) {
    if (!window.confirm('Remove this student from the course?')) { return; }
    try {
        const data = await request(enrollment.unenrollUrl, { method: 'DELETE' });
        applyResult(data);
    } catch (e) {
        console.error(e);
        window.alert('Could not unenroll the student.');
    }
}
</script>

<template>
    <div class="lms-enrollments-manager">
        <div v-if="notice" class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ notice }}</div>
            <button type="button" class="btn-close" @click="notice = ''"></button>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <h5 class="mb-0 d-inline-flex align-items-center gap-2"><i class="ti ti-users"></i> Enrolled Students</h5>
                <div class="ms-auto">
                    <button v-if="can.add && availableStudents.length" class="btn btn-success btn-sm" type="button"
                        @click="showEnroll = !showEnroll">
                        <i class="ti ti-user-plus"></i> Enroll Student
                    </button>
                </div>
            </div>

            <div class="card-body">
                <!-- Enroll form -->
                <div v-if="can.add && showEnroll && availableStudents.length" class="mb-4">
                    <div class="border rounded p-3 bg-light">
                        <form @submit.prevent="enroll">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label class="form-label">Student <span class="text-danger">*</span></label>
                                    <select v-model="form.student_id" class="form-select" :class="{ 'is-invalid': errors.student_id }">
                                        <option value="">Select a student…</option>
                                        <option v-for="s in availableStudents" :key="s.id" :value="s.id">
                                            {{ s.name }}<template v-if="s.enrollmentNumber"> ({{ s.enrollmentNumber }})</template>
                                        </option>
                                    </select>
                                    <div v-if="errors.student_id" class="text-danger small">{{ errors.student_id[0] }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Started at</label>
                                    <input type="date" v-model="form.started_at" class="form-control">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label">Expires at</label>
                                    <input type="date" v-model="form.expires_at" class="form-control" :class="{ 'is-invalid': errors.expires_at }">
                                    <div v-if="errors.expires_at" class="text-danger small">{{ errors.expires_at[0] }}</div>
                                </div>
                                <div class="col-12 col-md-2 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary btn-sm w-100" :disabled="saving">
                                        <i class="ti ti-user-plus"></i> Enroll
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Enrolled list -->
                <div v-for="e in enrollments" :key="e.id"
                    class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2 enroll-row">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="enroll-avatar">{{ e.initial }}</span>
                        <div class="min-w-0">
                            <strong>{{ e.studentName }}</strong>
                            <span v-if="e.enrollmentNumber" class="badge bg-secondary ms-1">{{ e.enrollmentNumber }}</span>
                            <span v-html="e.statusLabel"></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress" style="height:16px;width:120px;">
                            <div class="progress-bar bg-success" :style="{ width: e.progressPercent + '%' }">{{ e.progressPercent }}%</div>
                        </div>
                        <a :href="e.showUrl" class="btn btn-info btn-sm" title="View progress"><i class="ti ti-eye"></i></a>
                        <button v-if="can.delete" class="btn btn-outline-danger btn-sm" type="button" title="Unenroll" @click="unenroll(e)">
                            <i class="ti ti-user-minus"></i>
                        </button>
                    </div>
                </div>

                <div v-if="!enrollments.length" class="alert alert-info mb-0">
                    <i class="ti ti-info-circle"></i> No students enrolled yet.
                </div>
            </div>
        </div>
    </div>
</template>
