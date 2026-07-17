<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick, watch } from 'vue';
import OutlineList from './OutlineList.vue';

const props = defineProps({
    initial: { type: Object, required: true },
});

// Preserve the "| Site Name" suffix so client-side title updates match the
// server-rendered <title>.
const titleSuffix = (() => {
    const parts = document.title.split('|');
    return parts.length > 1 ? ' |' + parts.slice(1).join('|') : '';
})();

const state = ref(props.initial);
const breadcrumbOpen = ref(false); // mobile breadcrumb collapse
const outlineOpen = ref(false);    // mobile outline offcanvas
const loading = ref(false);
// Lesson id being fetched — the outline fills that row while we wait.
const pendingId = ref(null);

// ── Top navigation progress bar ───────────────────────────────────────────
// Ramp #lms-nav-bar to 85% while a lesson fetch is in flight, then snap it to
// 100% and fade out. The element lives in the layout, outside this island —
// hence the direct DOM access — and its CSS contract is .is-loading/.is-done.
const navBarTimer = ref(null);

watch(loading, (busy) => {
    const bar = document.getElementById('lms-nav-bar');
    if (!bar) return;

    clearTimeout(navBarTimer.value);

    if (busy) {
        bar.classList.remove('is-done');
        bar.style.width = '0%';
        // Let the browser paint width:0 before animating, or the transition has
        // nothing to move from and the bar jumps straight to 85%. Re-check
        // `loading` inside: a cached lesson can arrive before this fires, and
        // starting the ramp after the finish handler would strand the bar.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (!loading.value) return;
            bar.classList.add('is-loading');
            bar.style.width = '85%';
        }));
        return;
    }

    bar.classList.remove('is-loading');
    bar.classList.add('is-done');
    // Reset once the fade-out finishes so the next lesson starts clean.
    navBarTimer.value = setTimeout(() => {
        bar.classList.remove('is-done');
        bar.style.width = '0%';
    }, 600);
});

const current = computed(() => state.value.current);
const modules = computed(() => state.value.outline);
const breadcrumb = computed(() => state.value.breadcrumb);
const viewer = computed(() => state.value.viewer || {});
const faqs = computed(() => state.value.faqs || []);

// Course-wide reels — derived ONCE from the initial payload (they are identical
// across lessons). Rendered with v-once so Vue never re-patches the nodes the
// orchestrator injects players into (initReelFeed is driven imperatively).
const reels = props.initial.reels || { strip: [], feed: [], watermark: '' };

// Reactive viewport flag. A plain computed on matchMedia().matches has no
// reactive dependency, so Vue caches it forever and it never re-evaluates on
// resize/rotate — the breadcrumb would stay stuck in its first-paint state.
// Track the media query and update the ref whenever it flips. Kept at 1024px
// (Tailwind lg:) — this flag drives the breadcrumb trail. The outline offcanvas
// switches separately at xl: (1280px); see the toggle button + lms-portal.css.
const desktopMq = window.matchMedia('(min-width: 1024px)');
const isDesktop = ref(desktopMq.matches);
function onViewportChange(e) { isDesktop.value = e.matches; }
desktopMq.addEventListener('change', onViewportChange);
// Serialize the flipbook page list / mind-map tree as text the orchestrator
// reads back via .textContent + JSON.parse (same channel the Blade viewer used,
// but as hidden elements instead of <script>).
const pdfPagesJson = computed(() =>
    viewer.value.pdf && viewer.value.pdf.pages ? JSON.stringify(viewer.value.pdf.pages) : '[]');
const mindmapTreeJson = computed(() =>
    viewer.value.mindmap && viewer.value.mindmap.tree ? JSON.stringify(viewer.value.mindmap.tree) : '{}');

let pdfTimer = null;

// (Re)mount the media viewer for the current lesson through the shared
// orchestrator (window.lmsContentViewer, exposed by lms-content-viewer.js).
// The @vite bundle is a deferred module, so it runs after the orchestrator +
// viewer libraries are already loaded — safe to drive it directly, including on
// first paint (onMounted below).
function remountViewers() {
    nextTick(() => {
        if (window.lmsContentViewer) {
            window.lmsContentViewer.teardown();
            window.lmsContentViewer.mount();
        }
    });
}

// While a PDF's page images are still being generated server-side, poll the
// lesson data endpoint until it flips to ready.
function schedulePdfPoll() {
    if (pdfTimer) { clearTimeout(pdfTimer); pdfTimer = null; }
    const v = state.value.viewer;
    if (v && v.pdf && v.pdf.state === 'preparing') {
        pdfTimer = setTimeout(() => load(state.value.current.pageUrl + '/data', false), 6000);
    }
}

function applyPayload(payload) {
    state.value = payload;
    document.title = payload.current.title + titleSuffix;
    remountViewers();
    schedulePdfPoll();
}

// Seed history so Back returns to this lesson with its state attached.
if (window.history && window.history.replaceState) {
    window.history.replaceState({ dataUrl: current.value.pageUrl + '/data' }, '', current.value.pageUrl);
}

function load(dataUrl, push, pageUrl) {
    loading.value = true;
    return fetch(dataUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((r) => {
            if (!r.ok) { throw new Error('HTTP ' + r.status); }
            return r.json();
        })
        .then((payload) => {
            applyPayload(payload);
            if (push && window.history && window.history.pushState) {
                window.history.pushState({ dataUrl }, '', payload.current.pageUrl);
            }
            outlineOpen.value = false;
            // OutlineList watches `modules` and re-centres its own active row.
        })
        .catch((e) => {
            // A gate change (locked/unreleased) or network error: fall back to a
            // full navigation so the server renders the authoritative result.
            console.warn('[content-vue] lesson load failed, falling back to full navigation', e);
            window.location.href = pageUrl || current.value.pageUrl;
        })
        .finally(() => { loading.value = false; pendingId.value = null; });
}

function select(lesson) {
    if (lesson.isCurrent) { outlineOpen.value = false; return; }
    pendingId.value = lesson.id;
    load(lesson.dataUrl, true, lesson.pageUrl);
}

/** Match a history entry back to its outline row, so Back/Forward fills too. */
function lessonIdForDataUrl(dataUrl) {
    for (const m of modules.value || []) {
        for (const c of m.lessons || []) {
            if (c.dataUrl === dataUrl) { return c.id; }
        }
    }
    return null;
}

function onPopState(e) {
    const dataUrl = e.state && e.state.dataUrl;
    if (dataUrl) {
        pendingId.value = lessonIdForDataUrl(dataUrl);
        load(dataUrl, false);
    }
    else { window.location.reload(); }
}
window.addEventListener('popstate', onPopState);

onMounted(() => {
    remountViewers();  // mount the opening lesson's viewer
    schedulePdfPoll(); // and poll if it is a still-processing PDF
    // Wire the course-wide reels strip/feed once (the DOM is v-once, so this
    // must run exactly once — initReelFeed attaches a document click listener).
    nextTick(() => {
        if (reels.strip.length && window.lmsContentViewer && window.lmsContentViewer.mountReels) {
            window.lmsContentViewer.mountReels();
        }
    });
});

onBeforeUnmount(() => {
    desktopMq.removeEventListener('change', onViewportChange);
    window.removeEventListener('popstate', onPopState);
    if (pdfTimer) { clearTimeout(pdfTimer); }

    // Never leave the nav bar mid-animation: it lives in the layout and would
    // otherwise stay frozen at 85% after this island goes away.
    clearTimeout(navBarTimer.value);
    const bar = document.getElementById('lms-nav-bar');
    if (bar) {
        bar.classList.remove('is-loading', 'is-done');
        bar.style.width = '0%';
    }
});
</script>

<template>
    <div>
        <!-- Breadcrumb -->
        <div class="lms-breadcrumb">
            <div v-show="breadcrumbOpen || isDesktop" class="lms-breadcrumb-trail">
                <template v-for="(item, i) in breadcrumb" :key="i">
                    <a v-if="item.url && i < breadcrumb.length - 1" :href="item.url">{{ item.label }}</a>
                    <span v-else>{{ item.label }}</span>
                    <span v-if="i < breadcrumb.length - 1" class="sep">/</span>
                </template>
            </div>
        </div>

        <!-- Page head -->
        <div class="lms-page-head animate-fade-up">
            <h1>{{ current.title }}</h1>
            <button type="button" class="lms-breadcrumb-toggle"
                    :title="breadcrumbOpen ? 'Hide breadcrumb' : 'Show breadcrumb'"
                    @click="breadcrumbOpen = !breadcrumbOpen">
                <i class="ti leading-none" :class="breadcrumbOpen ? 'ti-chevrons-up' : 'ti-chevrons-down'"></i>
            </button>
            <button type="button" @click="outlineOpen = true"
                    class="xl:hidden inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-semibold bg-[#f4f3fb] text-[#362F75] border border-[#dcdaf0] hover:bg-[#362F75] hover:text-white hover:border-[#362F75] transition-colors duration-150 focus:outline-none">
                <i class="ti ti-layout-sidebar-right text-base leading-none"></i>
            </button>
        </div>

        <!-- Layout: main viewer + outline aside -->
        <div class="lms-content-layout" :class="{ 'is-loading': loading }">
            <div class="lms-content-main animate-fade-in">
                <div class="lms-card" style="overflow:hidden;">
                    <!-- .protected-viewer — same DOM the shared orchestrator expects; it
                         mounts the right library (DFlip / markmap / Panzoom / Vimeo).
                         :key by contentId forces Vue to REPLACE this subtree on every
                         lesson change instead of patching it in place. The viewers are
                         driven imperatively by lms-content-viewer.js (which injects its
                         own iframes and stamps _vimeoInited on the node), so a reused
                         node would keep that stale state and the next video would never
                         (re)initialise — a black player. A fresh node per lesson gives
                         each library a clean slate. -->
                    <div class="protected-viewer position-relative bg-dark"
                         :key="current.contentId"
                         :data-content-id="current.contentId" :data-content-type="viewer.type"
                         @contextmenu.prevent @selectstart.prevent @dragstart.prevent
                         style="overflow:hidden;">
                        <div class="watermark" aria-hidden="true">{{ viewer.watermark }}</div>
                        <div v-if="!viewer.released" class="p-4 text-light">This lesson is not available.</div>
                        <template v-else>
                            <!-- video / reel -->
                            <template v-if="viewer.video">
                                <div v-if="viewer.video.mode === 'vimeo'" class="main-vimeo" :data-vimeo-id="viewer.video.vimeoId"
                                     :data-track-url="viewer.video.track?.url"
                                     :data-track-pos="viewer.video.track?.position"
                                     :data-track-duration="viewer.video.track?.duration"></div>
                                <video v-else class="w-100 d-block main-file-video" :src="viewer.video.src" controls controlslist="nodownload noremoteplayback" disablepictureinpicture playsinline style="max-height:70vh;background:#000;"
                                       :data-track-url="viewer.video.track?.url"
                                       :data-track-pos="viewer.video.track?.position"
                                       :data-track-duration="viewer.video.track?.duration"></video>
                            </template>
                            <!-- audio -->
                            <audio v-else-if="viewer.audio" class="w-100 d-block" :src="viewer.audio.src" controls controlslist="nodownload"></audio>
                            <!-- pdf flipbook -->
                            <template v-else-if="viewer.pdf">
                                <div v-if="viewer.pdf.state === 'ready'" class="dflip-wrap">
                                    <!-- Progress is driven imperatively by lms-content-viewer.js as the
                                         page images arrive (see preloadFlipPages) — hence the ids. -->
                                    <div class="dflip-loader" id="df-loader" role="progressbar" aria-live="polite">
                                        <div class="df-loader-ring"></div>
                                        <span id="df-loader-text">Loading document…</span>
                                        <div class="df-loader-track"><div class="df-loader-fill" id="df-loader-bar"></div></div>
                                    </div>
                                    <div id="df_book" class="df-book"></div>
                                    <div class="js-pdf-pages" hidden>{{ pdfPagesJson }}</div>
                                </div>
                                <iframe v-else-if="viewer.pdf.state === 'failed'" :src="viewer.pdf.src + '#toolbar=0&navpanes=0&scrollbar=0'" style="width:100%;height:75vh;border:0;background:#fff;" sandbox="allow-same-origin allow-scripts"></iframe>
                                <div v-else class="flipbook-preparing text-light">
                                    <div class="df-loader-ring" role="status" aria-hidden="true"></div>
                                    <div>Preparing document…</div>
                                    <small class="text-slate-400">This page will refresh automatically.</small>
                                </div>
                            </template>
                            <!-- mindmap (interactive markmap / image panzoom / pdf iframe) -->
                            <template v-else-if="viewer.mindmap">
                                <div v-if="viewer.mindmap.variant === 'interactive'" class="mindmap-viewer" id="markmapViewer">
                                    <div class="mindmap-controls">
                                        <button type="button" class="mindmap-btn" data-mk="out" title="Zoom out"><i class="ti ti-zoom-out"></i></button>
                                        <button type="button" class="mindmap-btn" data-mk="fit" title="Fit"><i class="ti ti-maximize"></i></button>
                                        <button type="button" class="mindmap-btn" data-mk="in" title="Zoom in"><i class="ti ti-zoom-in"></i></button>
                                        <button type="button" class="mindmap-btn" data-mk="full" title="Fullscreen"><i class="ti ti-arrows-maximize"></i></button>
                                    </div>
                                    <svg id="markmapSvg" class="markmap-svg"></svg>
                                    <div id="markmapData" hidden>{{ mindmapTreeJson }}</div>
                                </div>
                                <div v-else-if="viewer.mindmap.variant === 'image'" class="mindmap-viewer" id="mindmapViewer">
                                    <div class="mindmap-controls">
                                        <button type="button" class="mindmap-btn" data-mm="out" title="Zoom out"><i class="ti ti-zoom-out"></i></button>
                                        <button type="button" class="mindmap-btn" data-mm="reset" title="Reset"><i class="ti ti-maximize"></i></button>
                                        <button type="button" class="mindmap-btn" data-mm="in" title="Zoom in"><i class="ti ti-zoom-in"></i></button>
                                        <button type="button" class="mindmap-btn" data-mm="full" title="Fullscreen"><i class="ti ti-arrows-maximize"></i></button>
                                    </div>
                                    <div class="mindmap-stage"><img class="mindmap-img" id="mindmapImg" :src="viewer.mindmap.src" :alt="current.title" draggable="false"></div>
                                </div>
                                <iframe v-else :src="viewer.mindmap.src + '#toolbar=0&navpanes=0&scrollbar=0'" style="width:100%;height:75vh;border:0;background:#fff;" sandbox="allow-same-origin allow-scripts"></iframe>
                            </template>
                            <!-- faq (typed text / image / pdf iframe) -->
                            <template v-else-if="viewer.faq">
                                <div v-if="viewer.faq.variant === 'text'" class="faq-doc" v-html="viewer.faq.html"></div>
                                <div v-else-if="viewer.faq.variant === 'image'" class="faq-image"><img :src="viewer.faq.src" :alt="current.title" draggable="false"></div>
                                <iframe v-else :src="viewer.faq.src + '#toolbar=0&navpanes=0&scrollbar=0'" style="width:100%;height:75vh;border:0;background:#fff;" sandbox="allow-same-origin allow-scripts"></iframe>
                            </template>
                            <div v-else class="p-4 text-light">Unsupported content type.</div>
                        </template>
                    </div>
                </div>

                <!-- Course reels strip — every reel in the course (locked ones
                     shown but not playable). Course-wide + static, so v-once keeps
                     Vue away from the tiles/feed the orchestrator drives. Tiles
                     carry .reel-play + data-reel-index; lms-content-viewer.js opens
                     the full-screen feed below. -->
                <div v-if="reels.strip.length" v-once class="lms-card lms-reels-card">
                    <div class="lms-reels-head">
                        <i class="ti ti-movie"></i>
                        <span>Reels</span>
                    </div>
                    <div class="lms-reels-strip">
                        <template v-for="r in reels.strip" :key="r.id">
                            <button v-if="r.released" type="button" class="lms-reel reel-play"
                                    :data-reel-index="r.feedIndex" :title="r.title">
                                <span class="lms-reel__thumb">
                                    <img v-if="r.isVimeo" class="lms-reel__media" loading="lazy" alt=""
                                         :src="r.thumb" onerror="this.remove()">
                                    <video v-else class="lms-reel__media" muted preload="metadata" playsinline tabindex="-1"
                                           :src="r.thumb + '#t=0.1'"></video>
                                    <span class="lms-reel__play"><i class="ti ti-player-play-filled"></i></span>
                                </span>
                                <span class="lms-reel__title">{{ r.title }}</span>
                            </button>
                            <span v-else class="lms-reel is-locked" :title="'Day ' + r.releaseDay">
                                <span class="lms-reel__thumb"><span class="lms-reel__play"><i class="ti ti-lock"></i></span></span>
                                <span class="lms-reel__title">{{ r.title }}</span>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Course FAQ — every released FAQ lesson in the course, surfaced
                     on every page. Typed answers expand inline; uploaded answers
                     link out to their lesson. Styled by the .lms-faqs-card /
                     .lms-faq rules in the portal layout. -->
                <div v-if="faqs.length" class="lms-card lms-faqs-card">
                    <div class="lms-faqs-head">
                        <i class="ti ti-help-circle"></i>
                        <span>Course FAQ</span>
                    </div>
                    <div class="lms-faqs-list">
                        <details v-for="f in faqs" :key="f.id" class="lms-faq" :class="{ 'is-current': f.isCurrent }" :open="f.isCurrent">
                            <summary class="lms-faq__q">
                                <i class="ti ti-help faq-ic"></i>
                                <span class="lms-faq__qtext">{{ f.title }}</span>
                                <span v-if="f.isCurrent" class="lms-faq__badge">Viewing</span>
                                <i class="ti ti-chevron-down chev"></i>
                            </summary>
                            <div class="lms-faq__a">
                                <div v-if="f.isText && f.html" v-html="f.html"></div>
                                <div v-else-if="f.summary">{{ f.summary }}</div>
                                <a v-if="!f.isText" class="lms-faq__open" :href="f.pageUrl" @click.prevent="select(f)">
                                    <i class="ti ti-arrow-right"></i> Open FAQ
                                </a>
                            </div>
                        </details>
                    </div>
                </div>
            </div>

            <aside class="lms-content-nav animate-fade-up" style="animation-delay:120ms">
                <OutlineList :modules="modules" :pending-id="pendingId" @select="select" />
            </aside>
        </div>

        <!-- Mobile offcanvas outline -->
        <transition name="cc-fade">
            <div v-show="outlineOpen" class="fixed inset-0 z-40 bg-slate-900/50" @click="outlineOpen = false"></div>
        </transition>
        <transition name="cc-slide">
            <div v-show="outlineOpen"
                 class="fixed inset-y-0 right-0 z-50 w-80 max-w-[90vw] flex flex-col bg-white shadow-2xl"
                 @keydown.escape="outlineOpen = false">
                <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-100 shrink-0">
                    <div class="flex items-center gap-2 font-bold text-sm text-[#362F75]"><i class="ti ti-list-check text-lg leading-none"></i> Course Outline</div>
                    <button @click="outlineOpen = false" type="button" class="flex items-center justify-center w-8 h-8 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" aria-label="Close"><i class="ti ti-x text-base leading-none"></i></button>
                </div>
                <!-- Do NOT reuse the .lms-content-nav class here: the mobile
                     media query hides it (display:none !important), which would
                     blank out the drawer's outline. OutlineList styles itself
                     and needs no ancestor class. This wrapper does need to stay
                     scrollable, though — it is what OutlineList scrolls to keep
                     the active lesson in view. -->
                <div class="flex-1 overflow-y-auto">
                    <OutlineList :modules="modules" :pending-id="pendingId" @select="select" />
                </div>
            </div>
        </transition>

        <!-- Instagram-style full-screen reel feed (released reels only). Driven
             imperatively by lms-content-viewer.js (initReelFeed); v-once so Vue
             never disturbs the injected players. Opened by the .reel-play tiles. -->
        <div v-if="reels.feed.length" v-once class="reel-feed" id="reelFeed" aria-hidden="true">
            <button class="reel-feed__close" type="button" data-reel-close aria-label="Close">
                <i class="ti ti-x"></i>
            </button>
            <div class="reel-feed__nav">
                <button type="button" class="reel-feed__navbtn" data-reel-prev aria-label="Previous"><i class="ti ti-chevron-up"></i></button>
                <button type="button" class="reel-feed__navbtn" data-reel-next aria-label="Next"><i class="ti ti-chevron-down"></i></button>
            </div>
            <div class="reel-feed__scroller" id="reelScroller">
                <div v-for="s in reels.feed" :key="s.index" class="reel-slide"
                     :data-reel-mode="s.mode"
                     :data-reel-id="s.mode === 'vimeo' ? s.vimeoId : null"
                     :data-reel-src="s.mode === 'file' ? s.src : null">
                    <div class="reel-slide__frame" oncontextmenu="return false">
                        <div class="reel-slide__stage"></div>
                        <div class="reel-slide__poster"><i class="ti ti-player-play-filled"></i></div>
                        <div class="reel-slide__overlay" aria-hidden="true">{{ reels.watermark }}</div>
                        <div class="reel-slide__title">{{ s.title }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Offcanvas transitions (the CDN version left these undefined). */
.cc-fade-enter-active,
.cc-fade-leave-active { transition: opacity .2s ease; }
.cc-fade-enter-from,
.cc-fade-leave-to { opacity: 0; }

.cc-slide-enter-active,
.cc-slide-leave-active { transition: transform .25s ease; }
.cc-slide-enter-from,
.cc-slide-leave-to { transform: translateX(100%); }
</style>
