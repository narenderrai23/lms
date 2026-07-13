/**
 * Content-viewer orchestrator for the student LMS portal.
 *
 * Extracted from Modules/Student/Resources/views/portal/layouts/app.blade.php
 * so the (large) init logic lives in a cacheable static file instead of being
 * re-parsed inline on every response.
 *
 * (Re)initialises the per-lesson media viewers (DFlip, markmap, Panzoom, Vimeo)
 * and the Instagram-style reels feed.
 *
 * Navigation uses wire:navigate — Livewire fetches the next page and swaps the
 * entire <body>, so this script lives in the layout (the persistent shell)
 * rather than the component view: it binds its listeners once and re-mounts
 * viewers on every swap.
 *
 *   livewire:navigate-start  → teardown() cleans up the current viewers
 *   livewire:navigated       → mountViewers() + initReelFeed() on fresh DOM
 *   First paint              → same as navigated, triggered by DOMContentLoaded
 *
 * Dormant on non-content pages — the viewer roots simply aren't found.
 */
(function () {
    // Bind once: under wire:navigate the <body> is re-evaluated on every page
    // swap. This file is loaded once in the persistent shell, but guard anyway
    // so the document-level listeners + first-paint boot run a single time;
    // the livewire:navigated listener bound here drives every later swap.
    if (window.__lmsViewerOrchestrator) { return; }
    window.__lmsViewerOrchestrator = true;

    // Instances that must be torn down before the next lesson mounts.
    var live = { flip: null, vimeo: [], markmap: null, markmapRO: null, markmapViewer: null, panzoom: null };

    function viewerRoot() { return document.querySelector('.protected-viewer'); }

    // ── Markmap fit/rescale guards ────────────────────────────────
    // markmap divides by the container's dimensions to compute the tree's
    // transform. If it is asked to fit against a zero-size container — a hidden
    // ancestor, or a resize / fullscreenchange that fires mid-navigation while
    // the viewer has no layout — that division yields NaN and it writes
    // `transform="translate(NaN,NaN) scale(NaN)"` onto the root <g>, breaking
    // the render. `live.markmapViewer` is the measured parent (set on create);
    // skip the op unless it currently has a real box.
    function markmapHasBox() {
        var v = live.markmapViewer;
        if (!v) { return false; }
        var r = v.getBoundingClientRect();
        return r.width > 0 && r.height > 0;
    }
    function markmapFit() {
        if (!live.markmap || !markmapHasBox()) { return; }
        try { live.markmap.fit(); } catch (e) {}
    }
    function markmapRescale(factor) {
        if (!live.markmap || !markmapHasBox()) { return; }
        try { live.markmap.rescale(factor); } catch (e) {}
    }

    // ── Teardown ──────────────────────────────────────────────────
    function teardown() {
        // DFlip flipbook
        if (live.flip && typeof live.flip.dispose === 'function') {
            try { live.flip.dispose(); } catch (e) {}
        }
        live.flip = null;

        // Vimeo players
        live.vimeo.forEach(function (p) { try { p.destroy(); } catch (e) {} });
        live.vimeo = [];

        // Markmap: disconnect observer, destroy the instance, wipe the SVG
        // so the next initMarkmap starts from a clean element.
        if (live.markmapRO) { try { live.markmapRO.disconnect(); } catch (e) {} live.markmapRO = null; }
        if (live.markmap)   { try { live.markmap.destroy();      } catch (e) {} live.markmap   = null; }
        live.markmapViewer = null;
        var oldSvg = document.getElementById('markmapSvg');
        if (oldSvg) { oldSvg.innerHTML = ''; }

        // Panzoom: remove wheel listener, then destroy instance
        if (live.panzoom) {
            try {
                if (live.panzoom._wheelHandler && live.panzoom._wheelTarget) {
                    live.panzoom._wheelTarget.removeEventListener('wheel', live.panzoom._wheelHandler);
                }
                live.panzoom.destroy();
            } catch (e) {}
            live.panzoom = null;
        }
    }

    // ── Main Vimeo player ─────────────────────────────────────────
    function initVimeo(root) {
        if (!window.Vimeo || !Vimeo.Player) { return; }
        root.querySelectorAll('.main-vimeo[data-vimeo-id]').forEach(function (el) {
            if (el._vimeoInited) { return; }
            el._vimeoInited = true;
            live.vimeo.push(new Vimeo.Player(el, {
                id: parseInt(el.dataset.vimeoId, 10),
                dnt: false, byline: false, portrait: false, title: false,
                like: false, watch_later: false, share: false,
                vimeo_logo: false, chromecast: false,
            }));
        });
    }

    // ── DFlip flipbook ────────────────────────────────────────────
    function bookHeight() { return Math.round(Math.min(Math.max(window.innerHeight * 0.78, 420), 900)); }

    function initFlip(root) {
        var mount  = root.querySelector('#df_book');
        var dataEl = root.querySelector('.js-pdf-pages');
        var loader = root.querySelector('#df-loader');
        if (!mount || !dataEl) { return; }

        var pages;
        try { pages = JSON.parse(dataEl.textContent); } catch (e) { return; }
        if (!pages || !pages.length) { return; }

        function hideLoader() { if (loader) { loader.classList.add('is-hidden'); } }

        if (!window.jQuery || !jQuery.fn.flipBook) {
            hideLoader();
            console.error('[dflip] plugin failed to load');
            return;
        }

        live.flip = jQuery(mount).flipBook(pages, {
            height: bookHeight(),
            webgl: true,
            pageMode: 1,             // 1 = single page
            singlePageMode: 0,
            autoEnableOutline: false,
            autoEnableThumbnail: false,
            enableDownload: false,
            soundEnable: true,
            backgroundColor: '#1f1d2b',
            paddingTop: 20, paddingBottom: 20, paddingLeft: 24, paddingRight: 24,
            onReady: hideLoader,
        });
        mount._flipBook = live.flip;
        setTimeout(hideLoader, 8000); // safety: drop preloader even if onReady never fires
    }

    // ── Interactive mind map (markmap) ────────────────────────────
    function initMarkmap(root) {
        var svg    = root.querySelector('#markmapSvg');
        var dataEl = root.querySelector('#markmapData');
        var viewer = root.querySelector('#markmapViewer');
        if (!svg || !dataEl || !viewer) { return; } // not a mindmap lesson, nothing to do
        if (!window.markmap || !window.markmap.Markmap) {
            console.error('[markmap] library failed to load (window.markmap.Markmap missing)');
            return;
        }

        var rootData;
        try { rootData = JSON.parse(dataEl.textContent); } catch (e) {
            console.error('[markmap] failed to parse #markmapData JSON', e);
            return;
        }
        if (!rootData || typeof rootData !== 'object') {
            console.error('[markmap] #markmapData JSON is empty/invalid', rootData);
            return;
        }

        // Wipe any stale SVG content left from a previous lesson or
        // a failed teardown — markmap appends into the SVG, so a dirty
        // element produces duplicate trees.
        svg.innerHTML = '';

        // Measure the *viewer* (parent), not the svg itself: the svg's
        // own width/height are CSS percentages, so its box is only as
        // reliable as the parent's — and d3/markmap read pixel values
        // off the svg's width/height attributes, which never resolve
        // from a percentage. Pin real pixel attributes from the
        // parent's rect so that resolution never depends on the CSS
        // percentage having already been laid out.
        function hasBox() {
            var r = viewer.getBoundingClientRect();
            return r.width > 0 && r.height > 0;
        }
        function syncSvgSize() {
            var r = viewer.getBoundingClientRect();
            if (r.width > 0)  { svg.setAttribute('width', r.width); }
            if (r.height > 0) { svg.setAttribute('height', r.height); }
        }
        function ensureCreated() {
            if (live.markmap) { return true; }
            if (!hasBox()) { return false; }
            syncSvgSize();
            live.markmap = window.markmap.Markmap.create(svg, {
                autoFit: true, duration: 250,
                spacingVertical: 8, spacingHorizontal: 80, paddingX: 16,
            }, rootData);
            live.markmapViewer = viewer; // pin the measured parent for the fit/rescale guards
            return true;
        }

        if (window.ResizeObserver) {
            live.markmapRO = new ResizeObserver(function () {
                if (!ensureCreated()) { return; }
                syncSvgSize();
                markmapFit();
            });
            live.markmapRO.observe(viewer);
        }
        requestAnimationFrame(ensureCreated);

        // Diagnostic only: if nothing has sized the SVG within 3s, the
        // container likely has zero width/height (hidden ancestor, CSS
        // not loaded, etc.) — surface it instead of failing silently.
        setTimeout(function () {
            if (!live.markmap && !hasBox()) {
                console.warn('[markmap] #markmapSvg still has zero size after 3s — check .mindmap-viewer CSS/visibility', svg.getBoundingClientRect());
            }
        }, 3000);

        viewer.querySelectorAll('[data-mk]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!ensureCreated() || !live.markmap) { return; }
                var a = btn.dataset.mk;
                if (a === 'in')  { markmapRescale(1.25); }
                if (a === 'out') { markmapRescale(0.8); }
                if (a === 'fit') { markmapFit(); }
                if (a === 'full') {
                    if (document.fullscreenElement) { document.exitFullscreen(); }
                    else if (viewer.requestFullscreen) { viewer.requestFullscreen(); }
                }
            });
        });
    }

    // ── Image mind map (Panzoom) ──────────────────────────────────
    function initPanzoom(root) {
        var viewer = root.querySelector('#mindmapViewer');
        var stage  = root.querySelector('#mindmapViewer .mindmap-stage');
        var img    = root.querySelector('#mindmapImg');
        if (!viewer || !stage || !img || !window.Panzoom) { return; }

        function init() {
            // Guard: if a Panzoom instance is still alive from a previous
            // navigation (teardown may not have run yet), destroy it first.
            if (live.panzoom) { try { live.panzoom.destroy(); } catch (e) {} live.panzoom = null; }

            var pz = Panzoom(img, { maxScale: 8, minScale: 1, contain: 'outside', cursor: 'grab' });
            live.panzoom = pz;

            // Store the bound wheel handler so teardown can remove it.
            var wheelHandler = pz.zoomWithWheel;
            stage.addEventListener('wheel', wheelHandler);
            // Attach to the pz instance for teardown access.
            pz._wheelHandler = wheelHandler;
            pz._wheelTarget  = stage;

            viewer.querySelectorAll('[data-mm]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var a = btn.dataset.mm;
                    if (a === 'in')    { pz.zoomIn(); }
                    if (a === 'out')   { pz.zoomOut(); }
                    if (a === 'reset') { pz.reset(); }
                    if (a === 'full') {
                        if (document.fullscreenElement) { document.exitFullscreen(); }
                        else if (viewer.requestFullscreen) { viewer.requestFullscreen(); }
                    }
                });
            });
        }
        if (img.complete && img.naturalWidth) { init(); }
        else { img.addEventListener('load', init, { once: true }); }
    }

    // ── (Re)mount whichever viewer the current lesson rendered ────
    function mountViewers() {
        var root = viewerRoot();
        if (!root) { return; }
        initVimeo(root);
        initFlip(root);
        initMarkmap(root);
        initPanzoom(root);
    }

    function refresh() { teardown(); mountViewers(); }

    // ── Public API ────────────────────────────────────────────────
    // The Livewire page drives (re)mounting through the livewire:navigated
    // lifecycle below. The Vue content page (course::portal.courses.content-vue)
    // has no Livewire events, so it calls this API directly: teardown() the old
    // lesson's viewers, then mount() after Vue has patched in the new DOM.
    window.lmsContentViewer = { mount: mountViewers, teardown: teardown, refresh: refresh };

    // ── Document-level handlers bound ONCE ────────────────────────
    // Casual screenshot / save guards.
    document.addEventListener('keydown', function (e) {
        var k = (e.key || '').toLowerCase();
        if ((e.ctrlKey || e.metaKey) && ['s', 'u', 'p'].includes(k)) { e.preventDefault(); }
        if (k === 'printscreen') { e.preventDefault(); }
    });

    // Re-fit a live flipbook / mind map on viewport changes.
    var resizeTimer = null;
    window.addEventListener('resize', function () {
        if (live.flip && typeof live.flip.resize === 'function') {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () { live.flip.resize(); }, 200);
        }
        markmapFit();
    });
    document.addEventListener('fullscreenchange', function () {
        if (live.flip && typeof live.flip.resize === 'function') { setTimeout(function () { live.flip.resize(); }, 60); }
        setTimeout(markmapFit, 60);
    });
    window.addEventListener('pagehide', teardown);

    // ── Instagram-style reel feed ─────────────────────────────────
    // Called on first paint AND after every wire:navigate swap, because
    // the full <body> is replaced and the feed DOM is brand-new each time.
    function initReelFeed() {
        var feed = document.getElementById('reelFeed');
        if (!feed) { return; }
        var scroller = document.getElementById('reelScroller');
        if (!scroller) { return; }
        var slides = Array.prototype.slice.call(scroller.querySelectorAll('.reel-slide'));
        if (!slides.length) { return; }

        function activate(slide) {
            if (slide.classList.contains('is-active')) { return; }
            slides.forEach(function (s) { if (s !== slide) { deactivate(s); } });
            slide.classList.add('is-active');
            var stage = slide.querySelector('.reel-slide__stage');

            if (slide.dataset.reelMode === 'vimeo') {
                if (!slide._player && window.Vimeo && Vimeo.Player) {
                    slide._player = new Vimeo.Player(stage, {
                        id: parseInt(slide.dataset.reelId, 10),
                        loop: true, dnt: true, byline: false, portrait: false, title: false,
                        like: false, watch_later: false, share: false,
                        vimeo_logo: false, chromecast: false,
                    });
                }
                var player = slide._player;
                if (player) {
                    player.ready()
                        .then(function () { return player.setCurrentTime(0).catch(function () {}); })
                        .then(function () { return player.play(); })
                        .catch(function () {
                            player.setMuted(true).then(function () { return player.play(); }).catch(function () {});
                        });
                }
            } else {
                stage.innerHTML = '<video src="' + slide.dataset.reelSrc + '" loop playsinline controls '
                    + 'controlslist="nodownload noremoteplayback" disablepictureinpicture></video>';
                var v = stage.querySelector('video');
                var p = v && v.play();
                if (p && p.catch) { p.catch(function () {}); }
            }
        }

        function deactivate(slide) {
            if (!slide.classList.contains('is-active')) { return; }
            slide.classList.remove('is-active');
            if (slide._player) { slide._player.pause().catch(function () {}); return; }
            var stage = slide.querySelector('.reel-slide__stage');
            if (stage) { stage.innerHTML = ''; }
        }

        var io = new IntersectionObserver(function (entries) {
            if (!feed.classList.contains('is-open')) { return; }
            entries.forEach(function (en) {
                if (en.isIntersecting && en.intersectionRatio >= 0.6) { activate(en.target); }
            });
        }, { root: scroller, threshold: [0, 0.6, 1] });
        slides.forEach(function (s) { io.observe(s); });

        function open(index) {
            feed.classList.add('is-open');
            feed.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var target = slides[index] || slides[0];
            requestAnimationFrame(function () { target.scrollIntoView(); activate(target); });
        }
        function close() {
            slides.forEach(deactivate);
            feed.classList.remove('is-open');
            feed.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }
        function step(dir) {
            var active = scroller.querySelector('.reel-slide.is-active');
            var next   = slides[slides.indexOf(active) + dir];
            if (next) { next.scrollIntoView({ behavior: 'smooth' }); }
        }

        // Delegated handlers — scoped to this feed instance so they don't
        // accumulate across navigations. Use the feed element as the root
        // for click delegation; keydown stays on document (only one at a time).
        feed.addEventListener('click', function (e) {
            if (e.target.closest('[data-reel-close]')) { close(); return; }
            if (e.target.closest('[data-reel-next]'))  { step(1); return; }
            if (e.target.closest('[data-reel-prev]'))  { step(-1); return; }
        });
        document.addEventListener('click', function (e) {
            var tile = e.target.closest('.reel-play');
            if (tile) { e.preventDefault(); open(parseInt(tile.dataset.reelIndex, 10) || 0); }
        });
        document.addEventListener('keydown', function (e) {
            if (!feed.classList.contains('is-open')) { return; }
            if (e.key === 'Escape')         { close(); }
            else if (e.key === 'ArrowDown') { step(1);  e.preventDefault(); }
            else if (e.key === 'ArrowUp')   { step(-1); e.preventDefault(); }
        });
    }

    // ── Course outline sidebar: keep the active lesson in view ─────
    // The sidebar (.lms-content-nav) is its own scroll container
    // (sticky + overflow-y:auto), so a wire:navigate swap re-renders
    // it scrolled back to the top even though the newly active lesson
    // may be further down the list.
    function scrollOutlineToActive() {
        var nav = document.querySelector('.lms-content-nav');
        var active = nav && nav.querySelector('.lms-nav-lesson.is-active');
        if (active) { active.scrollIntoView({ block: 'nearest' }); }
    }

    // ── Lifecycle wiring ──────────────────────────────────────────
    // wire:navigate swaps the full <body> on every lesson click.
    // Teardown before the swap so no viewer keeps running in the background.
    // After the swap: remount viewers and rebind the reel feed to fresh DOM.
    document.addEventListener('livewire:navigate-start', teardown);
    document.addEventListener('livewire:navigated', function () {
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                mountViewers();
                initReelFeed();
                scrollOutlineToActive();
            });
        });
    });

    // First paint (hard load, not a wire:navigate swap).
    function boot() { mountViewers(); initReelFeed(); scrollOutlineToActive(); }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
