<script setup>
// Course-outline tree — shared by the desktop aside and the mobile offcanvas.
// Emits `select` with the clicked (released) lesson; the parent handles nav.
defineProps({
    modules: { type: Array, required: true },
});
defineEmits(['select']);

function iconStyle(color) {
    return {
        background: color + '1a',
        color: color,
        flex: '0 0 22px',
        height: '22px',
        display: 'grid',
        placeItems: 'center',
        borderRadius: '6px',
        fontSize: '12px',
        fontWeight: '700',
    };
}
</script>

<template>
    <div class="lms-nav-head">
        <i class="ti ti-list-check"></i><span>Course Content</span>
    </div>

    <div v-for="m in modules" :key="m.id" class="lms-nav-module" :class="{ 'is-open': m.isOpen }">
        <div class="lms-nav-module-head">
            <span class="num">{{ m.position }}</span>
            <span class="ttl">{{ m.title }}</span>
            <i v-if="!m.unlocked" class="ti ti-lock ms-auto text-muted"></i>
        </div>

        <div v-if="m.unlocked" class="lms-nav-lessons">
            <template v-for="c in m.lessons" :key="c.id">
                <a v-if="c.released"
                   :href="c.pageUrl"
                   class="lms-nav-lesson"
                   :class="{ 'is-active': c.isCurrent }"
                   @click.prevent="$emit('select', c)">
                    <span class="content-row__icon" :style="iconStyle(c.color)"><i :class="c.icon"></i></span>
                    <span class="t">{{ c.title }}</span>
                    <i v-if="c.isCurrent" class="ti ti-player-play ms-auto"></i>
                </a>
                <span v-else class="lms-nav-lesson is-locked">
                    <i class="ti ti-clock"></i>
                    <span class="t">{{ c.title }}</span>
                    <small class="ms-auto">Day {{ c.releaseDay }}</small>
                </span>
            </template>

            <a v-if="m.quiz" :href="m.quiz.url" class="lms-nav-lesson">
                <span class="content-row__icon" style="background:#362F751a;color:#362F75;"><i class="ti ti-clipboard-check"></i></span>
                <span class="t">Assessment Test</span>
                <i class="ti ti-chevron-right ms-auto text-muted"></i>
            </a>
        </div>
    </div>
</template>
