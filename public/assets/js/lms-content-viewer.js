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
 * The portal is Vue/Blade — no Livewire. Lesson navigation happens inside the
 * Vue content page (course::portal.courses.content-vue), which drives this file
 * through the window.lmsContentViewer API below rather than any page swap:
 *
 *   First paint  → mountViewers() + initReelFeed(), on DOMContentLoaded
 *   Lesson change → ContentPage.vue calls teardown() then mount()
 *
 * Dormant on non-content pages — the viewer roots simply aren't found.
 */
(function () {
    // This file is loaded once in the layout, but guard anyway so the
    // document-level listeners + first-paint boot only ever run once.
    if (window.__lmsViewerOrchestrator) { return; }
    window.__lmsViewerOrchestrator = true;

    // Instances that must be torn down before the next lesson mounts.
    // flipToken invalidates an in-flight flipbook page preload: teardown bumps it,
    // so a preload that finishes after the student has moved on never builds a
    // book onto the detached node.
    var live = { flip: null, flipToken: 0, vimeo: [], markmap: null, markmapRO: null, markmapViewer: null, panzoom: null, trackers: [] };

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
        // Invalidate any flipbook preload still in flight (see live.flipToken).
        live.flipToken++;

        // Video watch trackers: final flush + stop heartbeats before the DOM is
        // swapped for the next lesson.
        live.trackers.forEach(function (t) { try { t.destroy(); } catch (e) {} });
        live.trackers = [];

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

    // ── Video watch tracker ───────────────────────────────────────
    // Turns player telemetry into a compact watch report and heartbeats it to the
    // server (VideoProgressController). Player-agnostic: the Vimeo Player SDK and
    // native <video> feed it the same signals.
    //
    // Coverage of the timeline comes from the player's OWN record of what was
    // played — Vimeo's player.getPlayed() and the native HTMLMediaElement.played
    // TimeRanges — which is authoritative and can't be faked by scrubbing to the
    // end. A sample()-based reconstruction runs alongside it as a synchronous
    // fallback (for browsers/SDKs without getPlayed, and for the unload beacon,
    // which can't await a promise). Wall-clock play time (`spent`) accrues per
    // real playing-delta so replays still add up, and `rate` records the fastest
    // playback speed used (playbackratechange). The server merges everything into
    // a unique-coverage set, so sending overlapping/duplicate ranges is harmless.
    //
    // Normalize a played-ranges value (Vimeo array-of-pairs / array-of-objects, or
    // a native TimeRanges object) to a plain [[start,end], …] list.
    function playedToSegments(ranges) {
        var out = [];
        if (!ranges) { return out; }
        // Native TimeRanges (or anything with length + start(i)/end(i)).
        if (typeof ranges.length === 'number' && typeof ranges.start === 'function' && typeof ranges.end === 'function') {
            for (var i = 0; i < ranges.length; i++) {
                try { out.push([ranges.start(i), ranges.end(i)]); } catch (e) {}
            }
            return out;
        }
        // Vimeo resolves getPlayed() to an array of [start,end] pairs or {start,end}.
        if (Array.isArray(ranges)) {
            ranges.forEach(function (r) {
                if (Array.isArray(r) && r.length >= 2) { out.push([r[0], r[1]]); }
                else if (r && typeof r.start === 'number' && typeof r.end === 'number') { out.push([r.start, r.end]); }
            });
        }
        return out;
    }

    function createWatchTracker(opts) {
        var url = opts.url;
        if (!url) { return null; }
        var meta = document.querySelector('meta[name="csrf-token"]');
        var csrf = meta ? meta.getAttribute('content') : '';

        var CONT_GAP = 2.5;  // seconds; dt in (0, CONT_GAP) counts as continuous
        var FLUSH_MS = 3000; // periodic heartbeat cadence (Netflix-style 3s beat → Redis)

        var duration = opts.duration || 0; // may be seeded from the server (Vimeo oEmbed)
        var pending = [];     // sample-reconstructed ranges awaiting a successful send
        var open = null;      // { start, end } current contiguous run being extended
        var prev = null;      // previous playhead while playing (null = run broken)
        var spent = 0;        // wall-clock seconds played since the last successful send
        var maxRate = 0;      // fastest playback speed observed
        var lastPos = opts.resumePos || 0;
        var lastPlayed = [];  // most recent authoritative snapshot from getPlayed()/.played
        var playedProvider = null; // () => Promise<segments>
        var inFlight = false;
        var destroyed = false;

        // ── Per-view session (one play→pause span) ────────────────
        var sessSeq = 0;
        var sessToken = null;   // stable id for the current session (dedupes heartbeats)
        var sessActive = false; // between play and pause/ended
        var sessStart = 0;      // playhead where this play began
        var sessEnd = 0;        // playhead where it currently is / stopped
        var sessSpent = 0;      // wall-clock seconds played within this session
        var sessSent = true;    // has the current session reached the server yet?

        function startSession(cur) {
            if (sessActive) { return; }
            sessActive = true;
            sessToken = 's' + Date.now().toString(36) + (sessSeq++);
            sessStart = cur; sessEnd = cur; sessSpent = 0;
            sessSent = false; // force the next heartbeat to register this play
        }
        function endSession() { sessActive = false; } // keep values so the final beat sends them

        function commitOpen() {
            if (open && open.end - open.start >= 1) { pending.push([open.start, open.end]); }
            open = null;
        }
        function breakRun() { commitOpen(); prev = null; } // buffering / seeking splits a run

        function sample(cur, playing) {
            if (destroyed || typeof cur !== 'number' || !isFinite(cur) || cur < 0) { return; }
            lastPos = cur;
            if (!playing) { breakRun(); return; }
            if (!sessActive) { startSession(cur); } // play event may not have fired yet
            if (prev !== null) {
                var dt = cur - prev;
                if (dt > 0 && dt < CONT_GAP) {
                    if (!open) { open = { start: prev, end: cur }; } else { open.end = cur; }
                    spent += dt;
                    sessSpent += dt;
                } else {
                    commitOpen();            // seek / jump / stall breaks the run
                    open = { start: cur, end: cur };
                }
            } else {
                open = { start: cur, end: cur };
            }
            sessEnd = cur;
            prev = cur;
        }

        function setDuration(d) { if (typeof d === 'number' && isFinite(d) && d > duration) { duration = d; } }
        function setRate(r) { if (typeof r === 'number' && isFinite(r) && r > maxRate) { maxRate = r; } }
        function setPlayedProvider(fn) { playedProvider = fn; }

        // Build the full range list to send: reconstructed pending + open run +
        // the last authoritative getPlayed()/.played snapshot.
        function buildSegments() {
            var segs = pending.slice();
            if (open && open.end - open.start >= 1) { segs.push([open.start, open.end]); }
            segs = segs.concat(lastPlayed);
            return segs.map(function (s) { return [Math.round(s[0]), Math.round(s[1])]; })
                       .filter(function (s) { return s[1] - s[0] >= 1; });
        }

        function flush(useBeacon) {
            var segs = buildSegments();
            // Nothing to report only when there's no coverage, no play time AND the
            // current session has already been registered (so a fresh play still
            // sends, to record the play count).
            if (!useBeacon && !segs.length && spent < 1 && sessSent) { return; }

            var payload = {
                _token: csrf,
                duration: Math.round(duration) || 0,
                position: Math.round(lastPos) || 0,
                spent: Math.round(spent) || 0,
                rate: maxRate || 0,
                segments: segs,
            };
            if (sessToken) {
                payload.session = {
                    token: sessToken,
                    start: Math.round(sessStart),
                    end: Math.round(sessEnd),
                    spent: Math.round(sessSpent),
                };
            }
            var body = JSON.stringify(payload);

            if (useBeacon && navigator.sendBeacon) {
                try {
                    navigator.sendBeacon(url, new Blob([body], { type: 'application/json' }));
                    pending = []; spent = 0; sessSent = true; // page is leaving — assume delivered
                } catch (e) {}
                return;
            }

            if (inFlight) { return; }
            inFlight = true;
            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: body,
            }).then(function (r) {
                if (r.ok) { pending = []; spent = 0; sessSent = true; } // committed server-side → drop
            }).catch(function () {}).finally(function () { inFlight = false; });
        }

        // Refresh the authoritative coverage snapshot from the player, THEN flush.
        function refreshThenFlush() {
            if (destroyed) { return; }
            if (!playedProvider) { flush(false); return; }
            Promise.resolve()
                .then(playedProvider)
                .then(function (segs) { if (Array.isArray(segs) && segs.length) { lastPlayed = segs; } })
                .catch(function () {})
                .then(function () { flush(false); });
        }

        // The beat is only worth sending while something is actually playing, or
        // while an earlier send is still owed. flush()'s own guard can't detect
        // idleness: buildSegments() folds in `lastPlayed`, which is the player's
        // cumulative record and never empties once a second has been watched — so
        // it stays non-empty for the life of the page and the guard never trips.
        // Check the mutable state directly instead. Explicit report() calls (pause,
        // ended, error, destroy) bypass this and always send.
        function tick() {
            if (destroyed) { return; }
            if (!sessActive && sessSent && !pending.length && spent < 1) { return; }
            refreshThenFlush();
        }

        var timer = setInterval(tick, FLUSH_MS);

        // A new play span. Starts a session (if not already in one) and reports
        // promptly so the play is counted server-side.
        function play(cur) {
            if (destroyed) { return; }
            if (typeof cur !== 'number' || !isFinite(cur) || cur < 0) { cur = lastPos; }
            if (!sessActive) { startSession(cur); refreshThenFlush(); }
        }

        return {
            sample: sample,
            play: play,
            endSession: endSession,
            breakRun: breakRun,
            setDuration: setDuration,
            setRate: setRate,
            setPlayedProvider: setPlayedProvider,
            flush: flush,               // beacon path (synchronous, cache only)
            report: refreshThenFlush,   // event path (refresh coverage, then send)
            resumePos: opts.resumePos || 0,
            destroy: function () {
                if (destroyed) { return; }
                endSession();
                commitOpen();
                flush(false); // synchronous send from caches; player may be torn down next
                destroyed = true;
                clearInterval(timer);
            },
        };
    }

    // Bind a tracker to a Vimeo player and its DOM host (which carries the
    // data-track-* attributes emitted by the Vue viewer). Wires the full Player
    // SDK tracking surface: getDuration/getPlayed, timeupdate, play/playing,
    // pause, ended, seeked, bufferstart/bufferend, playbackratechange,
    // durationchange, loaded and error.
    function attachVimeoTracking(el, player) {
        var url = el.getAttribute('data-track-url');
        if (!url) { return; }
        var resumePos = parseInt(el.getAttribute('data-track-pos'), 10) || 0;
        var seedDuration = parseInt(el.getAttribute('data-track-duration'), 10) || 0;
        var tracker = createWatchTracker({ url: url, resumePos: resumePos, duration: seedDuration });
        if (!tracker) { return; }
        live.trackers.push(tracker);

        // Authoritative coverage: the player's own record of what has been played.
        if (typeof player.getPlayed === 'function') {
            tracker.setPlayedProvider(function () {
                return player.getPlayed().then(playedToSegments);
            });
        }

        player.getDuration().then(function (d) {
            tracker.setDuration(d);
            if (resumePos > 10 && d && resumePos < d - 15) {
                player.setCurrentTime(resumePos).catch(function () {});
            }
        }).catch(function () {});
        if (typeof player.getPlaybackRate === 'function') {
            player.getPlaybackRate().then(function (r) { tracker.setRate(r); }).catch(function () {});
        }

        player.on('play', function (data) { tracker.play(data ? data.seconds : 0); });
        player.on('timeupdate', function (data) {
            if (data && typeof data.duration === 'number') { tracker.setDuration(data.duration); }
            tracker.sample(data ? data.seconds : 0, true);
        });
        player.on('pause', function (data) { tracker.sample(data ? data.seconds : 0, false); tracker.endSession(); tracker.report(); });
        player.on('ended', function (data) { tracker.sample(data ? data.seconds : 0, false); tracker.endSession(); tracker.report(); });
        player.on('seeked', function (data) { tracker.sample(data ? data.seconds : 0, false); });
        player.on('bufferstart', function () { tracker.breakRun(); }); // don't count stalls as watched
        player.on('playbackratechange', function (data) { if (data) { tracker.setRate(data.playbackRate); } });
        player.on('durationchange', function (data) { if (data) { tracker.setDuration(data.duration); } });
        player.on('loaded', function () { player.getDuration().then(function (d) { tracker.setDuration(d); }).catch(function () {}); });
        player.on('error', function () { tracker.report(); });
    }

    // Native uploaded <video> — same tracking contract, using the HTMLMediaElement
    // equivalents: .played TimeRanges, .playbackRate, and the media events.
    function initNativeVideoTracking(root) {
        root.querySelectorAll('video.main-file-video[data-track-url]').forEach(function (v) {
            if (v._watchInited) { return; }
            v._watchInited = true;
            var url = v.getAttribute('data-track-url');
            if (!url) { return; }
            var resumePos = parseInt(v.getAttribute('data-track-pos'), 10) || 0;
            var seedDuration = parseInt(v.getAttribute('data-track-duration'), 10) || 0;
            var tracker = createWatchTracker({ url: url, resumePos: resumePos, duration: seedDuration });
            if (!tracker) { return; }
            live.trackers.push(tracker);

            tracker.setPlayedProvider(function () { return playedToSegments(v.played); });

            function syncDuration() { if (isFinite(v.duration)) { tracker.setDuration(v.duration); } }
            v.addEventListener('loadedmetadata', function () {
                syncDuration();
                if (resumePos > 10 && isFinite(v.duration) && resumePos < v.duration - 15) {
                    try { v.currentTime = resumePos; } catch (e) {}
                }
            });
            if (v.readyState >= 1) { syncDuration(); }
            tracker.setRate(v.playbackRate);

            v.addEventListener('play', function () { tracker.play(v.currentTime); });
            v.addEventListener('timeupdate', function () { syncDuration(); tracker.sample(v.currentTime, !v.paused && !v.ended); });
            v.addEventListener('pause', function () { tracker.sample(v.currentTime, false); tracker.endSession(); tracker.report(); });
            v.addEventListener('ended', function () { tracker.sample(v.currentTime, false); tracker.endSession(); tracker.report(); });
            v.addEventListener('seeked', function () { tracker.sample(v.currentTime, false); });
            v.addEventListener('waiting', function () { tracker.breakRun(); }); // buffering stall
            v.addEventListener('ratechange', function () { tracker.setRate(v.playbackRate); });
            v.addEventListener('error', function () { tracker.report(); });
        });
    }

    // ── Main Vimeo player ─────────────────────────────────────────
    function initVimeo(root) {
        if (!window.Vimeo || !Vimeo.Player) { return; }
        root.querySelectorAll('.main-vimeo[data-vimeo-id]').forEach(function (el) {
            if (el._vimeoInited) { return; }
            el._vimeoInited = true;
            var player = new Vimeo.Player(el, {
                id: parseInt(el.dataset.vimeoId, 10),
                // Sizing is handled by the .main-vimeo CSS aspect box
                // (padding-top:56.25% + iframe width/height:100% !important),
                // so the SDK's own `responsive` mode is intentionally omitted
                // to avoid a nested aspect wrapper.
                dnt: false, byline: false, portrait: false, title: false,
                like: false, watch_later: false, share: false,
                vimeo_logo: false, chromecast: false,
            });
            live.vimeo.push(player);
            attachVimeoTracking(el, player);
        });
    }

    // ── DFlip flipbook ────────────────────────────────────────────
    function bookHeight() { return Math.round(Math.min(Math.max(window.innerHeight * 0.78, 420), 900)); }

    // How long to wait for the page images before opening the book anyway. A
    // hung request must never leave the student staring at a stalled percentage.
    var FLIP_PRELOAD_TIMEOUT_MS = 20000;

    /**
     * Warm the browser cache with every page image, reporting real progress.
     *
     * DFlip's own onProgress only fires in its PDF-source mode (it reports
     * PDF.js byte counts); we hand it a ready-made array of page-image URLs, so
     * the only honest progress signal is how many of those images have arrived.
     * Decks here run 4–21 pages, so fetching them all up front is cheap and lets
     * DFlip render straight from cache.
     *
     * onProgress(percent) fires per image; onDone() fires exactly once.
     */
    function preloadFlipPages(urls, onProgress, onDone) {
        var total = urls.length;
        var settled = 0;
        var finished = false;
        var timer = null;

        function finish() {
            if (finished) { return; }
            finished = true;
            clearTimeout(timer);
            onDone();
        }

        function tick() {
            settled++;
            onProgress(Math.round((settled / total) * 100));
            if (settled >= total) { finish(); }
        }

        onProgress(0);

        urls.forEach(function (url) {
            var img = new Image();
            // A page that 404s (expired signed URL) still counts: DFlip will show
            // its own placeholder for that page rather than the book never opening.
            img.onload = img.onerror = tick;
            img.src = url;
        });

        timer = setTimeout(finish, FLIP_PRELOAD_TIMEOUT_MS);
    }

    function initFlip(root) {
        var mount  = root.querySelector('#df_book');
        var dataEl = root.querySelector('.js-pdf-pages');
        var loader = root.querySelector('#df-loader');
        var label  = root.querySelector('#df-loader-text');
        var bar    = root.querySelector('#df-loader-bar');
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

        // Claim this generation; teardown() bumps flipToken, so if the student
        // switches lessons mid-preload the callback below bails out.
        var token = ++live.flipToken;

        preloadFlipPages(
            pages,
            function (percent) {
                if (token !== live.flipToken) { return; }
                if (label) { label.textContent = 'Loading document… ' + percent + '%'; }
                if (bar) { bar.style.width = percent + '%'; }
                if (loader) { loader.setAttribute('aria-valuenow', String(percent)); }
            },
            function () {
                if (token !== live.flipToken) { return; }
                buildFlipBook(mount, pages, hideLoader);
            }
        );
    }

    function buildFlipBook(mount, pages, hideLoader) {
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
        initNativeVideoTracking(root);
        initFlip(root);
        initMarkmap(root);
        initPanzoom(root);
    }

    function refresh() { teardown(); mountViewers(); }

    // ── Public API ────────────────────────────────────────────────
    // The Vue content page (course::portal.courses.content-vue) drives this
    // directly: teardown() the old lesson's viewers, then mount() once Vue has
    // patched in the new DOM.
    // mountReels() is called ONCE by the Vue content page after it paints the
    // course-wide reels DOM (the strip + feed live outside the per-lesson subtree
    // and are rendered with v-once, so they persist across lesson navigation and
    // initReelFeed must not run more than once — it attaches a document click
    // listener for the .reel-play tiles).
    window.lmsContentViewer = { mount: mountViewers, teardown: teardown, refresh: refresh, mountReels: initReelFeed };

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
    // Video watch: flush the tail reliably as the page goes away or is hidden.
    // sendBeacon survives unload where a normal fetch would be cancelled; the
    // server merges ranges idempotently so an extra beat never double-counts
    // coverage. The pagehide beacon runs before teardown() (below), so its
    // subsequent flush finds nothing left to send.
    window.addEventListener('pagehide', function () {
        live.trackers.forEach(function (t) { try { t.flush(true); } catch (e) {} });
    });
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            live.trackers.forEach(function (t) { try { t.flush(true); } catch (e) {} });
        }
    });
    window.addEventListener('pagehide', teardown);

    // ── Instagram-style reel feed ─────────────────────────────────
    // Called once per page load. The Vue content page renders the feed with
    // v-once and keeps it across lesson navigation, so it must not re-run.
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

    // Keeping the active lesson in view now lives in OutlineList.vue, which owns
    // that markup and can react to lesson changes directly — this file no longer
    // reaches into the outline's DOM.

    // ── Lifecycle wiring ──────────────────────────────────────────
    // First paint only. Lesson changes never reload the page: ContentPage.vue
    // drives teardown()/mount() through window.lmsContentViewer instead.
    function boot() { mountViewers(); initReelFeed(); }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
