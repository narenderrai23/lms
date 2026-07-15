<script setup>
// Course-outline tree — shared by the desktop aside and the mobile offcanvas.
// Emits `select` with the clicked (released) lesson; the parent handles nav.
//
// Styling is Tailwind-only. The portal layout loads the Tailwind browser build,
// which scans the rendered DOM rather than the source, so composing class
// strings in JS (ROW / ICON below) is safe here.
//
// The `lg:max-xl:` variants cover 1024–1279px, where the aside is on screen but
// the 264px left sidebar leaves it little room, so the rows tighten up. Below
// 1024px only the roomier offcanvas renders, and from 1280px the base sizes
// apply again.
import { nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modules: { type: Array, required: true },
    // Lesson currently being fetched, if any. Its row shows the loading fill.
    pendingId: { type: [Number, String], default: null },
});
defineEmits(['select']);

/** Shared row geometry for every lesson line — linked, locked, and the quiz. */
const ROW = [
    'relative isolate overflow-hidden',
    'flex items-center gap-[9px] px-2.5 py-2 rounded-lg text-[13px]',
    'lg:max-xl:gap-[7px] lg:max-xl:px-2 lg:max-xl:py-[7px] lg:max-xl:text-xs',
].join(' ');

/** 22px rounded glyph box. Lesson colours are per content-type, so those stay inline. */
const ICON = 'grid place-items-center shrink-0 w-[22px] h-[22px] rounded-md text-xs font-bold';

const activeEl = ref(null);

function setActive(el, isCurrent) {
    if (isCurrent) {
        activeEl.value = el;
    }
}

/** Nearest ancestor that actually scrolls — the sticky aside, or the drawer body. */
function scrollableAncestor(el) {
    for (let node = el.parentElement; node; node = node.parentElement) {
        const overflowY = getComputedStyle(node).overflowY;
        if ((overflowY === 'auto' || overflowY === 'scroll') && node.scrollHeight > node.clientHeight) {
            return node;
        }
    }
    return null;
}

/**
 * Keep the current lesson visible: both outline containers render scrolled to
 * the top, and the active lesson is often far down the list.
 *
 * Nudges the container's own scrollTop rather than calling scrollIntoView(),
 * which walks up the ancestor chain and would yank the whole page with it.
 */
function revealActive() {
    const el = activeEl.value;
    if (!el) return;

    const box = scrollableAncestor(el);
    if (!box) return;

    const row = el.getBoundingClientRect();
    const frame = box.getBoundingClientRect();

    // Already fully in view — leave the scroll position alone.
    if (row.top >= frame.top && row.bottom <= frame.bottom) return;

    box.scrollTop += row.top - frame.top - (frame.height - row.height) / 2;
}

onMounted(revealActive);

// Lesson navigation swaps the payload instead of remounting, so re-centre once
// the newly active row has rendered.
watch(() => props.modules, () => nextTick(revealActive), { deep: true });
</script>

<template>
    <div class="flex items-center gap-2 px-4 py-3.5 lg:max-xl:px-3 lg:max-xl:py-[11px]
                border-b border-[#eef0f7] text-sm lg:max-xl:text-[13px] font-bold text-brand-500">
        <i class="ti ti-list-check text-lg lg:max-xl:text-base"></i><span>Course Content</span>
    </div>

    <div v-for="m in modules" :key="m.id" class="border-t border-[#f0f1f8] first:border-t-0">
        <div class="flex items-center gap-2.5 px-4 py-3 lg:max-xl:gap-2 lg:max-xl:px-3 lg:max-xl:py-2.5
                    text-[13px] font-semibold text-brand-600">
            <span :class="ICON" class="bg-brand-50 text-brand-500">{{ m.position }}</span>
            <span class="leading-[1.3]">{{ m.title }}</span>
            <i v-if="!m.unlocked" class="ti ti-lock ms-auto shrink-0 text-base text-[#aaadbe]"></i>
        </div>

        <div v-if="m.unlocked" class="px-2 pb-2 lg:max-xl:px-1.5 lg:max-xl:pb-1.5">
            <template v-for="c in m.lessons" :key="c.id">
                <a v-if="c.released"
                   :ref="(el) => setActive(el, c.isCurrent)"
                   :href="c.pageUrl"
                   :class="[ROW, 'no-underline transition-colors duration-150', c.isCurrent
                       ? 'bg-[image:linear-gradient(135deg,#362F75_0%,#4a3f9e_100%)] text-white font-semibold'
                       : 'text-[#5b5e72] hover:bg-[#f4f5fb] hover:text-brand-500']"
                   :aria-busy="c.id === pendingId ? 'true' : null"
                   @click.prevent="$emit('select', c)">
                    <!-- Loading fill: water rising left→right behind the row's text
                         (-z-10 inside the row's own stacking context) while this
                         lesson is fetched. Anchored left with an animated width —
                         `inset-0` would pin both edges and leave nothing to fill. -->
                    <span v-if="c.id === pendingId"
                          class="absolute inset-y-0 left-0 w-0 -z-10 rounded-lg
                                 animate-nav-fill bg-water-flow"
                          aria-hidden="true"></span>
                    <span :class="ICON" :style="{ background: c.color + '1a', color: c.color }">
                        <i :class="c.icon" class="text-base"></i>
                    </span>
                    <span class="min-w-0 truncate">{{ c.title }}</span>
                    <i v-if="c.isCurrent" class="ti ti-player-play ms-auto shrink-0 text-base"></i>
                    <i v-else-if="c.id === pendingId"
                       class="ti ti-loader-2 ms-auto shrink-0 text-base animate-spin"></i>
                </a>

                <span v-else :class="[ROW, 'text-[#aaadbe] cursor-default']">
                    <i class="ti ti-clock shrink-0 text-base"></i>
                    <span class="min-w-0 truncate">{{ c.title }}</span>
                    <small class="ms-auto shrink-0 text-[11px]">Day {{ c.releaseDay }}</small>
                </span>
            </template>

            <a v-if="m.quiz" :href="m.quiz.url"
               :class="[ROW, 'no-underline transition-colors duration-150',
                        'text-[#5b5e72] hover:bg-[#f4f5fb] hover:text-brand-500']">
                <span :class="ICON" class="bg-brand-500/10 text-brand-500">
                    <i class="ti ti-clipboard-check text-base"></i>
                </span>
                <span class="min-w-0 truncate">Assessment Test</span>
                <i class="ti ti-chevron-right ms-auto shrink-0 text-base text-[#aaadbe]"></i>
            </a>
        </div>
    </div>
</template>
