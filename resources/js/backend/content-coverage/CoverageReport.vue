<script setup>
/**
 * Content Coverage Report — admin island.
 *
 * Shows, per course and module, whether a video / PDF / mindmap / assessment
 * exists. The server sends the entire report once; filtering, searching and the
 * summary tiles all run in the browser, so nothing round-trips.
 *
 * FAQ is judged per COURSE, not per module: FAQs are course-wide Q&A stored as
 * content rows against whichever module came first, so a per-module check would
 * flag almost every module as missing. See the controller docblock.
 *
 * Bootstrap 5 / Tabler markup, matching the Blade report this replaced.
 */
import { ref, reactive, computed } from 'vue';

const props = defineProps({
    initial: { type: Object, required: true },
});

const L = props.initial.labels;
const options = props.initial.options;
const urls = props.initial.urls;
const courses = props.initial.courses || [];

// Seeded from the query string so a shared link opens on the same view.
const filters = reactive({
    course: props.initial.filters.course ?? '',
    kind: props.initial.filters.kind ?? '',
    gaps: Boolean(props.initial.filters.gaps),
    q: '',
});

const collapsed = ref(new Set());

// This admin theme is plain Bootstrap 5.3 + the Tabler ICON font — not the
// Tabler UI theme, so its `-lt` badge variants do not exist here. Bootstrap's
// own `-subtle` background + `-emphasis` text pair is the equivalent, and both
// halves are required: `.badge` sets white text by default, so a background
// class alone renders white-on-white.
const KIND_TONE = {
    theory: 'bg-primary-subtle text-primary-emphasis',
    practical: 'bg-success-subtle text-success-emphasis',
    live: 'bg-warning-subtle text-warning-emphasis',
    assessment: 'bg-info-subtle text-info-emphasis',
};

const OK_TONE = 'bg-success-subtle text-success-emphasis';
const BAD_TONE = 'bg-danger-subtle text-danger-emphasis';

function titleCase(s) {
    return typeof s === 'string' && s.length ? s[0].toUpperCase() + s.slice(1) : s;
}

function matchesText(course, module) {
    if (!filters.q.trim()) return true;
    const needle = filters.q.trim().toLowerCase();
    return (
        course.title.toLowerCase().includes(needle) ||
        module.title.toLowerCase().includes(needle)
    );
}

/**
 * Courses with their modules narrowed to the current filters. A course whose
 * modules all filter away is dropped entirely, so "only gaps" doesn't leave a
 * page of empty headers — the same rule the server-rendered version used.
 */
const visible = computed(() => {
    const out = [];

    for (const course of courses) {
        if (filters.course !== '' && course.id !== Number(filters.course)) continue;

        const modules = course.modules.filter((m) => {
            if (filters.kind !== '' && m.kind !== filters.kind) return false;
            if (filters.gaps && m.complete) return false;
            return matchesText(course, m);
        });

        const narrowed = filters.kind !== '' || filters.gaps || filters.q.trim() !== '';
        if (modules.length === 0 && narrowed) continue;

        out.push({ ...course, modules });
    }

    return out;
});

/** Summary tiles recompute against whatever is on screen. */
const totals = computed(() => {
    const modules = visible.value.flatMap((c) => c.modules);
    const missing = (type) => modules.filter((m) => m.missing.includes(type)).length;

    return {
        modules: modules.length,
        complete: modules.filter((m) => m.complete).length,
        incomplete: modules.filter((m) => !m.complete).length,
        video: missing('video'),
        pdf: missing('pdf'),
        mindmap: missing('mindmap'),
        assessment: missing('assessment'),
    };
});

const isEmpty = computed(() => visible.value.length === 0);

const allCollapsed = computed(
    () => visible.value.length > 0 && visible.value.every((c) => collapsed.value.has(c.id)),
);

/** The server-side export mirrors these filters, so pass them through. */
const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (filters.course !== '') params.set('course', filters.course);
    if (filters.kind !== '') params.set('kind', filters.kind);
    if (filters.gaps) params.set('gaps', '1');
    const qs = params.toString();
    return qs ? `${urls.export}?${qs}` : urls.export;
});

function courseEditUrl(id) {
    return urls.courseEdit.replace('__ID__', String(id));
}

function toggle(courseId) {
    const next = new Set(collapsed.value);
    next.has(courseId) ? next.delete(courseId) : next.add(courseId);
    collapsed.value = next;
}

function toggleAll() {
    collapsed.value = allCollapsed.value
        ? new Set()
        : new Set(visible.value.map((c) => c.id));
}

function reset() {
    filters.course = '';
    filters.kind = '';
    filters.gaps = false;
    filters.q = '';
}

/** Tooltip for the "Other" column — reel / ppt / audio counts. */
function otherTitle(other) {
    return Object.entries(other)
        .filter(([, n]) => n > 0)
        .map(([type, n]) => `${type.toUpperCase()} × ${n}`)
        .join(', ');
}
</script>

<template>
    <div>
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ L.intro }}
        </p>
        <p class="text-muted small">
            <i class="ti ti-help-circle"></i>
            {{ L.faqNote }}
        </p>

        <!-- ── Summary tiles ─────────────────────────────────────── -->
        <div class="row g-2 mb-3">
            <div class="col-6 col-md">
                <div class="card card-sm">
                    <div class="card-body">
                        <div class="text-muted small">{{ L.modules }}</div>
                        <div class="h2 mb-0">{{ totals.modules }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="card card-sm">
                    <div class="card-body">
                        <div class="text-muted small">{{ L.complete }}</div>
                        <div class="h2 mb-0 text-success">{{ totals.complete }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="card card-sm">
                    <div class="card-body">
                        <div class="text-muted small">{{ L.withGaps }}</div>
                        <div class="h2 mb-0 text-danger">{{ totals.incomplete }}</div>
                    </div>
                </div>
            </div>
            <div
                v-for="tile in [
                    { key: 'video', label: L.noVideo },
                    { key: 'pdf', label: L.noPdf },
                    { key: 'mindmap', label: L.noMindmap },
                    { key: 'assessment', label: L.noTest },
                ]"
                :key="tile.key"
                class="col-6 col-md"
            >
                <div class="card card-sm">
                    <div class="card-body">
                        <div class="text-muted small">{{ tile.label }}</div>
                        <div class="h2 mb-0" :class="{ 'text-danger': totals[tile.key] > 0 }">
                            {{ totals[tile.key] }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Filters. No submit button: everything applies as you type. ── -->
        <div class="row g-2 mb-3">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input
                        v-model="filters.q"
                        type="search"
                        class="form-control"
                        :placeholder="L.search"
                    >
                </div>
            </div>
            <div class="col-12 col-md-3">
                <select v-model="filters.course" class="form-select">
                    <option value="">{{ L.allCourses }}</option>
                    <option v-for="c in options.courses" :key="c.id" :value="c.id">
                        {{ c.title }}
                    </option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <select v-model="filters.kind" class="form-select">
                    <option value="">{{ L.allKinds }}</option>
                    <option v-for="k in options.kinds" :key="k" :value="k">
                        {{ titleCase(k) }}
                    </option>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-check form-switch mt-2">
                    <input v-model="filters.gaps" type="checkbox" class="form-check-input">
                    <span class="form-check-label">{{ L.onlyGaps }}</span>
                </label>
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-white" @click="reset">
                    {{ L.reset }}
                </button>
            </div>
            <div class="col-auto ms-auto d-flex gap-2">
                <button
                    v-if="!isEmpty"
                    type="button"
                    class="btn btn-white d-inline-flex align-items-center gap-1"
                    @click="toggleAll"
                >
                    <i :class="allCollapsed ? 'ti ti-chevrons-down' : 'ti ti-chevrons-up'"></i>
                    {{ allCollapsed ? L.expandAll : L.collapseAll }}
                </button>
                <a
                    :href="exportUrl"
                    class="btn btn-outline-success d-inline-flex align-items-center gap-1"
                >
                    <i class="ti ti-file-spreadsheet"></i>{{ L.export }}
                </a>
            </div>
        </div>

        <div v-if="isEmpty" class="alert alert-light border mb-0">
            <i class="ti ti-info-circle"></i>
            {{ filters.gaps ? L.noGaps : L.noMatches }}
        </div>

        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ L.module }}</th>
                        <th class="text-center">{{ L.kind }}</th>
                        <th class="text-center">{{ L.video }}</th>
                        <th class="text-center">{{ L.pdf }}</th>
                        <th class="text-center">{{ L.mindmap }}</th>
                        <th class="text-center">{{ L.test }}</th>
                        <th class="text-center">{{ L.other }}</th>
                        <th>{{ L.missing }}</th>
                    </tr>
                </thead>
                <tbody v-for="course in visible" :key="course.id">
                    <!-- Course header — carries the course-level FAQ verdict. -->
                    <tr class="table-light">
                        <th colspan="2">
                            <button
                                type="button"
                                class="btn btn-sm btn-ghost-secondary px-1 me-1"
                                :aria-expanded="!collapsed.has(course.id)"
                                @click="toggle(course.id)"
                            >
                                <i :class="collapsed.has(course.id) ? 'ti ti-chevron-right' : 'ti ti-chevron-down'"></i>
                            </button>
                            <a :href="courseEditUrl(course.id)" class="text-reset">{{ course.title }}</a>
                            <span class="text-muted fw-normal ms-1">({{ course.modules.length }})</span>
                        </th>
                        <th colspan="6" class="fw-normal">
                            <span class="badge" :class="course.has_faq ? OK_TONE : BAD_TONE">
                                <i :class="course.has_faq ? 'ti ti-check' : 'ti ti-x'"></i>
                                <span class="ms-1">{{ course.has_faq ? L.courseFaq : L.noCourseFaq }}</span>
                                <span v-if="course.has_faq" class="ms-1">&times;{{ course.faq_total }}</span>
                            </span>
                        </th>
                    </tr>

                    <template v-if="!collapsed.has(course.id)">
                        <tr v-for="module in course.modules" :key="module.id">
                            <td>
                                <span class="text-muted small me-1">{{ module.position }}.</span>
                                {{ module.title }}
                            </td>
                            <td class="text-center">
                                <span class="badge" :class="KIND_TONE[module.kind] || 'bg-secondary-subtle text-secondary-emphasis'">
                                    {{ titleCase(module.kind) }}
                                </span>
                            </td>
                            <!--
                                Status chips rather than bare icons: a coloured
                                glyph on the row background has too little weight
                                to scan a column for, and the tint gives the
                                contrast the icon alone was missing. The ✓/✗ shape
                                still carries the meaning, so the colour is
                                reinforcement — never the only signal.
                            -->
                            <td
                                v-for="type in ['video', 'pdf', 'mindmap']"
                                :key="type"
                                class="text-center"
                            >
                                <span
                                    class="badge"
                                    :class="module.counts[type] === 0 ? BAD_TONE : OK_TONE"
                                    :title="module.counts[type] === 0 ? L.missingLabel : ''"
                                >
                                    <i :class="module.counts[type] === 0 ? 'ti ti-x' : 'ti ti-check'"></i>
                                    <span v-if="module.counts[type] > 1" class="ms-1">
                                        &times;{{ module.counts[type] }}
                                    </span>
                                </span>
                            </td>
                            <td class="text-center">
                                <span
                                    class="badge"
                                    :class="module.has_assessment ? OK_TONE : BAD_TONE"
                                    :title="module.has_assessment ? '' : L.noAssessment"
                                >
                                    <i :class="module.has_assessment ? 'ti ti-check' : 'ti ti-x'"></i>
                                </span>
                            </td>
                            <td class="text-center">
                                <span v-if="module.other_total > 0" class="text-muted" :title="otherTitle(module.other)">
                                    {{ module.other_total }}
                                </span>
                                <span v-else class="text-muted">—</span>
                            </td>
                            <td>
                                <span v-if="module.complete" class="badge" :class="OK_TONE">{{ L.complete }}</span>
                                <template v-else>
                                    <span
                                        v-for="type in module.missing"
                                        :key="type"
                                        class="badge me-1"
                                        :class="BAD_TONE"
                                    >{{ titleCase(type) }}</span>
                                </template>
                            </td>
                        </tr>

                        <tr v-if="course.modules.length === 0">
                            <td colspan="8" class="text-muted">
                                <i class="ti ti-alert-triangle"></i>
                                {{ L.noModules }}
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</template>
