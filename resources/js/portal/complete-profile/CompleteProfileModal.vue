<script setup>
/**
 * "Complete your profile" prompt — Vue island version.
 *
 * Shown to a logged-in student whenever any required personal / education /
 * contact detail is still blank. Dismissible ("Later" / × / backdrop / Esc)
 * for the current browser session via sessionStorage, so it reappears on the
 * next login / fresh visit. Submitting PUTs the filled fields to the existing
 * student.profile.update endpoint over fetch; a 422 shows the messages inline
 * (no reload), a success reloads the dashboard so the now-complete prompt no
 * longer renders.
 *
 * The server (student::portal.dashboard) embeds an `initial` payload holding
 * only the still-blank fields, grouped into sections, with every label already
 * translated.
 */
import { reactive, ref, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    initial: { type: Object, required: true },
});

const p = props.initial;
const labels = p.labels;
const sections = p.sections;
const storageKey = 'lms-profile-prompt-' + p.userId;

// Reactive form model, one key per rendered field. Seeded from the server value
// (blank for the still-missing fields, but seeded for correctness).
const form = reactive({});
for (const section of sections) {
    for (const field of section.fields) {
        form[field.key] = field.value ?? '';
    }
}

const open = ref(false);
const saving = ref(false);
const errors = ref({});          // { field: [messages] } from a 422 response
const generalError = ref('');

// Auto-open the prompt this many ms after mount (unless dismissed this session).
const AUTO_OPEN_DELAY = 5000;
let autoOpenTimer = null;

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm ' +
    'focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400';

function fieldClass(key) {
    return errors.value[key] ? inputClass + ' border-rose-400' : inputClass;
}

function dismiss() {
    clearTimeout(autoOpenTimer);
    sessionStorage.setItem(storageKey, '1');
    open.value = false;
}

function onKeydown(e) {
    if (e.key === 'Escape') dismiss();
}

// Let anything outside the island (e.g. the dashboard's "Complete your profile"
// button) open the modal on demand by dispatching this event on window.
function onOpenRequest() {
    clearTimeout(autoOpenTimer);
    open.value = true;
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('lms:open-profile-modal', onOpenRequest);

    // Auto-show the prompt a few seconds after load, unless it was already
    // dismissed this browser session. The button/event opens it immediately.
    if (sessionStorage.getItem(storageKey) !== '1') {
        autoOpenTimer = setTimeout(() => { open.value = true; }, AUTO_OPEN_DELAY);
    }
});
onBeforeUnmount(() => {
    clearTimeout(autoOpenTimer);
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('lms:open-profile-modal', onOpenRequest);
});

async function submit() {
    if (saving.value) return;
    saving.value = true;
    errors.value = {};
    generalError.value = '';

    // POST + _method=PUT so Laravel method-spoofing hits the PUT route; the
    // shared UpdateProfileRequest also requires `name`, carried through untouched.
    const body = new FormData();
    body.append('_method', 'PUT');
    body.append('_token', p.csrf);
    body.append('name', p.name);
    for (const [key, val] of Object.entries(form)) {
        body.append(key, val ?? '');
    }

    try {
        const res = await fetch(p.updateUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            body,
            credentials: 'same-origin',
            // Don't follow back()'s 302 — following it here would consume the
            // one-shot flash message before the reload can show it.
            redirect: 'manual',
        });

        if (res.status === 422) {
            const data = await res.json().catch(() => ({}));
            errors.value = data.errors || {};
            return;
        }
        // On success the controller returns a 302 (opaque under redirect:manual);
        // reload so the dashboard reflects the saved details + flash message and
        // the now-complete prompt no longer renders.
        if (res.type === 'opaqueredirect' || res.ok) {
            window.location.reload();
            return;
        }
        generalError.value = labels.error;
    } catch (e) {
        generalError.value = labels.error;
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0">
        <div v-if="open"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             role="dialog" aria-modal="true" aria-labelledby="complete-profile-title">

            <!-- Backdrop -->
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="dismiss"></div>

            <!-- Card -->
            <Transition appear
                enter-active-class="transition ease-out duration-300"
                enter-from-class="opacity-0 translate-y-4 scale-95"
                enter-to-class="opacity-100 translate-y-0 scale-100">
                <div class="relative w-full max-w-2xl max-h-[90vh] flex flex-col rounded-3xl bg-white shadow-2xl overflow-hidden">

                    <!-- Header -->
                    <div class="relative shrink-0 bg-brand-grad text-white px-6 py-5">
                        <button type="button" @click="dismiss"
                                class="absolute top-4 right-4 grid place-items-center w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 transition"
                                :aria-label="labels.remindLater" :title="labels.remindLater">
                            <i class="ti ti-x text-lg"></i>
                        </button>
                        <div class="flex items-start gap-3 pr-10">
                            <span class="grid place-items-center w-11 h-11 rounded-xl bg-white/15 text-2xl shrink-0">
                                <i class="ti ti-user-edit"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 id="complete-profile-title" class="text-lg font-extrabold leading-tight">{{ labels.title }}</h3>
                                <p class="text-white/80 text-sm mt-0.5">{{ labels.subtitle }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="flex-1 min-h-0 flex flex-col">
                        <!-- Body (scrollable) -->
                        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
                            <p v-if="generalError" class="rounded-xl bg-rose-50 text-rose-600 text-sm px-4 py-3">{{ generalError }}</p>

                            <div v-for="section in sections" :key="section.label">
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">{{ section.label }}</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div v-for="field in section.fields" :key="field.key"
                                         :class="field.wide ? 'sm:col-span-2' : ''">
                                        <label class="block text-xs font-semibold text-slate-500 mb-1">
                                            {{ field.label }} <span class="text-rose-400">*</span>
                                        </label>

                                        <select v-if="field.type === 'select'"
                                                v-model="form[field.key]" required :class="fieldClass(field.key)">
                                            <option value="">— {{ labels.select }} —</option>
                                            <option v-for="opt in field.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                        </select>

                                        <textarea v-else-if="field.type === 'textarea'"
                                                  v-model="form[field.key]" rows="2" required
                                                  :class="[fieldClass(field.key), 'resize-none']"></textarea>

                                        <input v-else
                                               :type="field.type" v-model="form[field.key]" required
                                               :min="field.min" :max="field.max"
                                               :class="fieldClass(field.key)">

                                        <p v-if="errors[field.key]" class="text-xs text-rose-500 mt-1">{{ errors[field.key][0] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="shrink-0 flex items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                            <a :href="p.profileUrl"
                               class="text-sm font-medium text-slate-500 hover:text-brand-500 transition inline-flex items-center gap-1.5">
                                <i class="ti ti-external-link"></i>{{ labels.openProfile }}
                            </a>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="dismiss"
                                        class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-500 hover:bg-slate-100 transition">
                                    {{ labels.later }}
                                </button>
                                <button type="submit" :disabled="saving"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-grad text-white font-semibold text-sm shadow-lg shadow-brand-500/25 hover:opacity-90 transition disabled:opacity-60 disabled:cursor-not-allowed">
                                    <i class="ti" :class="saving ? 'ti-loader-2 animate-spin' : 'ti-device-floppy'"></i>{{ saving ? labels.saving : labels.save }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </Transition>
        </div>
    </Transition>
</template>
