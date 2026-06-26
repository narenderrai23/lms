@extends('student::portal.layouts.app')

@section('title', $content->title)


{{-- ════════════════════════════ STYLES ════════════════════════════ --}}
@push('after-styles')
<link rel="stylesheet" href="{{ asset('dflip/css/dflip.min.css') }}">
<link rel="stylesheet" href="{{ asset('dflip/css/themify-icons.min.css') }}">
{{-- DFlip's themify-icons.min.css globally remaps every `ti-*` class (its
     `[class^="ti-"]:before` rule) to the Themify font, which blanks out the
     page's Tabler icons (the sidebar, outline, reels strip, etc.). Themify
     glyphs are single-class (`ti-x`); Tabler always carries the base `.ti`
     class, so we restore the Tabler font for `.ti` elements only — DFlip's own
     icons stay.

     Themify also *redefines the glyph codepoint* for names it shares with
     Tabler (ti-book, ti-user, ti-lock, …). Because themify loads after Tabler,
     its `content` wins, so a `.ti ti-book` rendered in the Tabler font shows the
     wrong/blank glyph (this is why the sidebar's "My Courses" icon vanished on
     this page). Pin Tabler's codepoint back for each colliding name, scoped to
     the `.ti` base so DFlip's bare `ti-*` controls are untouched. --}}
<style>
    i.ti::before, [class~="ti"]::before { font-family: "tabler-icons" !important; }

    /* Restore Tabler glyphs for names Themify also defines (.ti base only). */
    .ti.ti-arrow-right::before { content: "\ea1f" !important; }
    .ti.ti-book::before        { content: "\ea39" !important; }
    .ti.ti-calendar::before    { content: "\ea53" !important; }
    .ti.ti-clipboard::before   { content: "\ea6f" !important; }
    .ti.ti-file::before        { content: "\eaa4" !important; }
    .ti.ti-files::before       { content: "\edef" !important; }
    .ti.ti-help::before        { content: "\eabf" !important; }
    .ti.ti-list::before        { content: "\eb6b" !important; }
    .ti.ti-lock::before        { content: "\eae2" !important; }
    .ti.ti-search::before      { content: "\eb1c" !important; }
    .ti.ti-user::before        { content: "\eb4d" !important; }
    .ti.ti-volume::before      { content: "\eb51" !important; }
</style>

{{-- ── DFlip controls themed to the dashboard ────────────────────────────
     DFlip ships a light-grey toolbar (#f7f7f7) with cyan (#00acce) accents,
     which clashes with the dark portal. Recolour the control bar, page box,
     side arrows, "more"/search popups and share dialog to the portal surface
     (#1f1d2b) with the brand indigo/orange identity (primary #362F75,
     secondary #E75524). Scoped to .dflip-wrap so nothing else is affected. --}}
<style>
    /* Floating control bar */
    .dflip-wrap .df-ui-controls {
        background-color: rgba(31, 29, 43, .94);
        box-shadow: 0 8px 24px rgba(0, 0, 0, .45);
        border: 1px solid rgba(231, 85, 36, .28);
        border-radius: 10px;
        overflow: hidden;
        -webkit-backdrop-filter: blur(6px);
        backdrop-filter: blur(6px);
    }
    .dflip-wrap .df-ui-controls .df-ui-btn,
    .dflip-wrap .df-ui-controls .df-ui-wrapper {
        background-color: transparent;
        color: #cfcadf;
        box-shadow: none;
    }
    .dflip-wrap .df-ui-controls .df-ui-btn:hover {
        color: #fff;
        background-color: rgba(231, 85, 36, .9);   /* secondary orange */
    }
    .dflip-wrap .df-ui-controls .df-ui-btn.df-active {
        color: #fff;
        background-color: #E75524;
    }
    .dflip-wrap .df-ui-btn.disabled,
    .dflip-wrap .df-ui-btn.disabled:hover {
        color: rgba(207, 202, 223, .35);
        background-color: transparent;
    }

    /* Page-number box + input */
    .dflip-wrap .df-ui-page { background-color: rgba(255, 255, 255, .06); }
    .dflip-wrap .df-ui-page label { color: #cfcadf; }
    .dflip-wrap .df-ui-page input {
        color: #fff;
        border-color: rgba(255, 255, 255, .25);
    }

    /* Large prev / next arrows over the page */
    .dflip-wrap .df-container > .df-ui-next,
    .dflip-wrap .df-container > .df-ui-prev { color: #fff; }
    .dflip-wrap .df-container.df-floating > .df-ui-next,
    .dflip-wrap .df-container.df-floating > .df-ui-prev {
        background-color: rgba(31, 29, 43, .6);
    }

    /* "More" + "Search" pop-ups */
    .dflip-wrap .more-container,
    .dflip-wrap .search-container {
        background-color: #1f1d2b;
        box-shadow: 0 8px 24px rgba(0, 0, 0, .5);
    }
    .dflip-wrap .more-container:before { border-top-color: #1f1d2b; }
    .dflip-wrap .df-controls-top .more-container:before { border-bottom-color: #1f1d2b; }
    .dflip-wrap .more-container .df-ui-btn {
        color: #cfcadf;
        border-top-color: rgba(255, 255, 255, .08);
    }
    .dflip-wrap .more-container .df-ui-btn:hover {
        color: #fff;
        background-color: rgba(231, 85, 36, .9);
    }

    /* Share dialog */
    .dflip-wrap .df-share-box { background-color: #1f1d2b; }
    .dflip-wrap .df-share-box span.df-share-title { color: #cfcadf; }
    .dflip-wrap .df-share-url {
        background-color: rgba(255, 255, 255, .06);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, .15);
    }
    .dflip-wrap .df-share-button { color: #cfcadf; }
    .dflip-wrap .df-share-button:hover { color: #E75524; }

    /* ── Mind-map pan/zoom viewer ─────────────────────────────────────── */
    .mindmap-viewer { position: relative; width: 100%; height: 78vh; background: #14121d; }
    .mindmap-viewer:fullscreen { height: 100vh; background: #14121d; }
    .mindmap-stage {
        width: 100%; height: 100%; overflow: hidden;
        cursor: grab; touch-action: none;
        display: flex; align-items: flex-start; justify-content: center;
    }
    .mindmap-stage:active { cursor: grabbing; }
    .mindmap-img {
        max-width: 100%; height: auto; display: block;
        transform-origin: 0 0; user-select: none; -webkit-user-drag: none;
    }
    .mindmap-controls {
        position: absolute; top: 12px; right: 12px; z-index: 5;
        display: flex; gap: 6px;
    }
    .mindmap-btn {
        width: 38px; height: 38px; border: 0; border-radius: 8px;
        background: rgba(31, 29, 43, .85); color: #cfcadf; cursor: pointer;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 18px; line-height: 1; backdrop-filter: blur(4px);
        transition: background .15s, color .15s;
    }
    .mindmap-btn:hover { background: rgba(231, 85, 36, .9); color: #fff; }

    /* markmap SVG fills the viewer; its own pan/zoom handles interaction. */
    .markmap-svg { width: 100%; height: 100%; display: block; }
    /* Light label text so node names are legible on the dark viewer background. */
    .markmap-svg text { fill: #f1f0f6; }
    .markmap-svg foreignObject,
    .markmap-svg .markmap-foreign { color: #f1f0f6; }
    .markmap-svg a { color: #E75524; }

    /* ── Course Notes card (aggregated, shown on every content page) ────── */
    .lms-notes-card { padding: 16px 18px; }
    .lms-notes-head {
        display: flex; align-items: center; gap: 8px;
        font-size: .95rem; font-weight: 700; color: #f1f0f6; margin-bottom: 12px;
    }
    .lms-notes-head i { color: #E75524; }
    .lms-notes-list { display: flex; flex-direction: column; gap: 12px; }
    .lms-note {
        background: rgba(255, 255, 255, .04); border: 1px solid rgba(255, 255, 255, .06);
        border-radius: 10px; padding: 12px 14px;
    }
    .lms-note.is-current { border-color: rgba(231, 85, 36, .45); }
    .lms-note__head {
        display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
        font-size: .85rem; font-weight: 600; color: #cfcadf;
    }
    .lms-note__head i { color: #E75524; }
    .lms-note__title { color: #f1f0f6; }
    .lms-note__mod { opacity: .6; font-weight: 500; }
    .lms-note__badge {
        margin-left: auto; font-size: .7rem; font-weight: 600; color: #fff;
        background: #E75524; border-radius: 999px; padding: 2px 8px;
    }
    .lms-note__body {
        margin-top: 8px; font-size: .9rem; line-height: 1.6; color: #d9d6e6;
        word-break: break-word; max-height: 220px; overflow: auto;
    }
    .lms-note__body a { color: #E75524; text-decoration: none; }
    .lms-note__body a:hover { text-decoration: underline; }
    .lms-note__open {
        display: inline-flex; align-items: center; gap: 6px; margin-top: 10px;
        font-size: .82rem; font-weight: 600; color: #E75524; text-decoration: none;
    }
    .lms-note__open:hover { text-decoration: underline; }

    /* ── Notes content type: typed text + uploaded image ──────────────── */
    .notes-doc {
        padding: 24px 26px; color: #e8e6f0; font-size: 1rem; line-height: 1.75;
        max-height: 75vh; overflow: auto; white-space: normal; word-break: break-word;
    }
    .notes-doc a { color: #E75524; text-decoration: none; }
    .notes-doc a:hover { text-decoration: underline; }
    .notes-image { display: flex; justify-content: center; background: #14121d; padding: 12px; }
    .notes-image img { max-width: 100%; height: auto; display: block; user-select: none; -webkit-user-drag: none; }
</style>
@endpush

@php
    $student = Auth::guard('student')->user();
    $streamCtrl = \Modules\Course\Http\Controllers\Portal\ContentStreamController::class;
    $streamUrl = $streamCtrl::signedUrl($content, 600);
    $watermark = ($student->name ?? 'Student') . ' · ' . ($student->enrollment_number ?? $student->email);

    $contentIcons = [
        'video'   => 'ti-player-play',
        'reel'    => 'ti-movie',
        'pdf'     => 'ti-file-text',
        'mindmap' => 'ti-sitemap',
        'audio'   => 'ti-volume',
        'notes'   => 'ti-file-text',
    ];

    $pageUrls = collect(range(1, $content->page_count))
                                ->map(fn ($p) => \Modules\Course\Http\Controllers\Portal\ContentStreamController::pageImageSignedUrl($content, $p))
                                ->values();

    $courseReels = collect($modules)
        ->flatMap(fn ($m) => $m->contents
            ->where('type', 'reel')
            ->map(fn ($c) => (object) ['content' => $c, 'module' => $m]))
        ->values();

    // Playable (released) reels, indexed — these become slides in the feed,
    // and each grid tile points at its slide index.
    $releasedReels = $courseReels->filter(fn ($r) => $r->module->unlocked && $r->content->released)->values();

    $pdfPages = collect(range(1, $content->page_count))->map(fn ($p) => \Modules\Course\Http\Controllers\Portal\ContentStreamController::pageImageSignedUrl($content, $p))->values();

    // A mind map may be uploaded as an image (png/jpg) or a PDF. Image mind maps
    // are large and only legible when zoomable, so they get a pan/zoom viewer;
    // PDF mind maps keep the iframe path shared with notes/ppt below.
    $ext = strtolower(pathinfo((string) $content->storage_path, PATHINFO_EXTENSION));
    $isInteractiveMindmap = $content->isInteractiveMindmap();
    $isImageMindmap = ! $isInteractiveMindmap && $content->type === 'mindmap'
        && (str_starts_with((string) $content->mime, 'image/') || in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true));

    // Notes can be authored as typed text (stored in `body`) or uploaded as a
    // PDF / image. Text notes render as formatted HTML; an image renders inline;
    // anything else (a PDF) falls back to the protected iframe.
    $isTextNotes = $content->isTextNotes();
    $isImageNotes = $content->type === 'notes' && $content->source === 'upload'
        && (str_starts_with((string) $content->mime, 'image/') || in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true));
    $textNotesHtml = $isTextNotes ? preg_replace(
        '~(https?://[^\s<]+)~',
        '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>',
        nl2br(e(trim((string) $content->body)))
    ) : '';

    // Interactive mind maps are authored as an outline and rendered client-side
    // by markmap from this node tree.
    $mindmapTree = $isInteractiveMindmap
        ? \Modules\Course\Services\MindmapOutline::toTree((string) $content->body, $content->title)
        : null;
@endphp

@section('content')

    <x-portal.breadcrumb :items="[
        ['label' => __('My Courses'),       'url' => route('student.portal.courses.index')],
        ['label' => $enrollment->course->title, 'url' => route('student.portal.courses.show', $enrollment->course_id)],
        ['label' => $module->title,         'url' => route('student.portal.courses.module', [$enrollment->course_id, $module->id])],
        ['label' => $content->title],
    ]" />

    <div class="lms-page-head animate-fade-up">
        <h1>{{ $content->title }}</h1>
    </div>

    <div class="lms-content-layout">
    <div class="lms-content-main animate-fade-in">
    <div class="lms-card" style="overflow:hidden;">
        <div class="protected-viewer position-relative bg-dark"
             oncontextmenu="return false"
             onselectstart="return false"
             ondragstart="return false"
             style="overflow:hidden;">

            <div class="watermark" aria-hidden="true">{{ $watermark }}</div>

            @switch($content->type)
                @case('video')
                @case('reel')
                    @if($content->source === 'vimeo' && $content->external_id)
                        {{-- Built by the Vimeo Player API (window.Vimeo.Player). --}}
                        <div class="main-vimeo" data-vimeo-id="{{ $content->external_id }}"></div>
                    @else
                        <video
                            class="w-100 d-block"
                            src="{{ $streamUrl }}"
                            controls
                            controlslist="nodownload noremoteplayback"
                            disablepictureinpicture
                            playsinline
                            style="max-height:70vh;background:#000;"
                        ></video>
                    @endif
                    @break

                @case('audio')
                    <audio class="w-100 d-block" src="{{ $streamUrl }}" controls controlslist="nodownload"></audio>
                    @break

                @case('pdf')
                    @if($content->flipbookReady())
                        <div class="dflip-wrap">
                            {{-- Preloader: covers the book until DFlip reports ready. --}}
                            <div class="dflip-loader" id="df-loader">
                                <div class="df-loader-ring"></div>
                                <span id="df-loader-text">{{ __('Loading document…') }}</span>
                            </div>

                            {{-- DFlip mounts here (manual init, no _df_book class) and
                                 lazy-loads page images on demand from the array below. --}}
                            <div id="df_book" class="df-book"></div>
                        </div>

                    @elseif($content->pages_status === 'failed')
                        {{-- Conversion failed: best-effort fallback to the protected stream. --}}
                        <iframe
                            src="{{ $streamUrl }}#toolbar=0&navpanes=0&scrollbar=0"
                            style="width:100%;height:75vh;border:0;background:#fff;"
                            sandbox="allow-same-origin allow-scripts"
                        ></iframe>
                    @else
                        {{-- pending / processing: page images are still being generated. --}}
                        <div class="flipbook-preparing text-light">
                            <div class="spinner-border mb-3" role="status" aria-hidden="true"></div>
                            <div>{{ __('Preparing document…') }}</div>
                            <small class="text-muted">{{ __('This page will refresh automatically.') }}</small>
                        </div>
                        <script>setTimeout(function () { window.location.reload(); }, 6000);</script>
                    @endif
                    @break

                @case('mindmap')
                    @if($isInteractiveMindmap)
                        {{-- Interactive mind map: outline rendered as a collapsible,
                             zoomable SVG by markmap (see init in scripts). --}}
                        <div class="mindmap-viewer" id="markmapViewer">
                            <div class="mindmap-controls">
                                <button type="button" class="mindmap-btn" data-mk="out" title="{{ __('Zoom out') }}"><i class="ti ti-minus"></i></button>
                                <button type="button" class="mindmap-btn" data-mk="fit" title="{{ __('Fit') }}"><i class="ti ti-maximize"></i></button>
                                <button type="button" class="mindmap-btn" data-mk="in" title="{{ __('Zoom in') }}"><i class="ti ti-plus"></i></button>
                                <button type="button" class="mindmap-btn" data-mk="full" title="{{ __('Fullscreen') }}"><i class="ti ti-arrows-maximize"></i></button>
                            </div>
                            <svg id="markmapSvg" class="markmap-svg"></svg>
                            <script type="application/json" id="markmapData">@json($mindmapTree, JSON_UNESCAPED_UNICODE)</script>
                        </div>
                    @elseif($isImageMindmap)
                        {{-- Large mind-map image: full picture loaded once and
                             explored with pan/zoom (Panzoom). Starts fit-to-width;
                             scroll/pinch to zoom, drag to pan. --}}
                        <div class="mindmap-viewer" id="mindmapViewer">
                            <div class="mindmap-controls">
                                <button type="button" class="mindmap-btn" data-mm="out" title="{{ __('Zoom out') }}"><i class="ti ti-minus"></i></button>
                                <button type="button" class="mindmap-btn" data-mm="reset" title="{{ __('Reset') }}"><i class="ti ti-maximize"></i></button>
                                <button type="button" class="mindmap-btn" data-mm="in" title="{{ __('Zoom in') }}"><i class="ti ti-plus"></i></button>
                                <button type="button" class="mindmap-btn" data-mm="full" title="{{ __('Fullscreen') }}"><i class="ti ti-arrows-maximize"></i></button>
                            </div>
                            <div class="mindmap-stage">
                                <img class="mindmap-img" id="mindmapImg" src="{{ $streamUrl }}"
                                     alt="{{ $content->title }}" draggable="false">
                            </div>
                        </div>
                    @else
                        {{-- PDF mind map: same protected iframe as notes/ppt. --}}
                        <iframe
                            src="{{ $streamUrl }}#toolbar=0&navpanes=0&scrollbar=0"
                            style="width:100%;height:75vh;border:0;background:#fff;"
                            sandbox="allow-same-origin allow-scripts"
                        ></iframe>
                    @endif
                    @break

                @case('notes')
                    @if($isTextNotes)
                        {{-- Typed notes: formatted text, line breaks preserved
                             and URLs auto-linked. --}}
                        <div class="notes-doc">{!! $textNotesHtml !!}</div>
                    @elseif($isImageNotes)
                        <div class="notes-image">
                            <img src="{{ $streamUrl }}" alt="{{ $content->title }}" draggable="false">
                        </div>
                    @else
                        {{-- Uploaded PDF (or other): protected iframe. --}}
                        <iframe
                            src="{{ $streamUrl }}#toolbar=0&navpanes=0&scrollbar=0"
                            style="width:100%;height:75vh;border:0;background:#fff;"
                            sandbox="allow-same-origin allow-scripts"
                        ></iframe>
                    @endif
                    @break

                @default
                    <div class="p-4 text-light">{{ __('Unsupported content type.') }}</div>
            @endswitch
        </div>

       
    </div>{{-- /lms-card --}}

    {{-- ── Course Notes ───────────────────────────────────────────────────
         Every "notes" lesson in the course, surfaced on every content page
         (like the reels strip) so study notes are always at hand. Released +
         unlocked only. Text notes render inline; uploaded notes link out. --}}
    @php
        $courseNotes = collect($modules)
            ->flatMap(fn ($m) => $m->contents
                ->where('type', 'notes')
                ->filter(fn ($c) => $m->unlocked && $c->released)
                ->map(fn ($c) => (object) ['content' => $c, 'module' => $m]))
            ->values();
    @endphp

    @if($courseNotes->isNotEmpty())
        <div class="lms-card lms-notes-card">
            <div class="lms-notes-head">
                <i class="ti ti-file-text"></i>
                <span>{{ __('Course Notes') }}</span>
            </div>
            <div class="lms-notes-list">
                @foreach($courseNotes as $n)
                    @php
                        $nc = $n->content;
                        $nIsText = $nc->source === 'text';
                        $nHtml = $nIsText ? preg_replace(
                            '~(https?://[^\s<]+)~',
                            '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>',
                            nl2br(e(trim((string) $nc->body)))
                        ) : '';
                        $nIsCurrent = $nc->id === $content->id;
                    @endphp
                    <div class="lms-note {{ $nIsCurrent ? 'is-current' : '' }}">
                        <div class="lms-note__head">
                            <i class="ti ti-file-text"></i>
                            <span class="lms-note__title">{{ $nc->title }}</span>
                            <span class="lms-note__mod">{{ $n->module->title }}</span>
                            @if($nIsCurrent)<span class="lms-note__badge">{{ __('Viewing') }}</span>@endif
                        </div>
                        @if($nIsText && $nHtml !== '')
                            <div class="lms-note__body">{!! $nHtml !!}</div>
                        @elseif($nc->summary)
                            <div class="lms-note__body">{{ $nc->summary }}</div>
                        @endif
                        @unless($nIsCurrent)
                            <a class="lms-note__open"
                               href="{{ route('student.portal.courses.content', [$enrollment->course_id, $n->module->id, $nc->id]) }}">
                                <i class="ti ti-arrow-right"></i> {{ __('Open notes') }}
                            </a>
                        @endunless
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── Reels ──────────────────────────────────────────────────────
         Every reel in the course, shown as a strip of tappable tiles. Reels
         are kept out of the lesson outline and surfaced here instead. --}}
    @php
        $reelIndexById = [];
        foreach ($releasedReels as $i => $r) { $reelIndexById[$r->content->id] = $i; }
    @endphp
    @if($courseReels->isNotEmpty())
        <div class="lms-card lms-reels-card">
            <div class="lms-reels-head">
                <i class="ti ti-movie"></i>
                <span>{{ __('Reels') }}</span>
            </div>
            <div class="lms-reels-strip">
                @foreach($courseReels as $r)
                    @php
                        $rc = $r->content;
                        $rm = $r->module;
                        $released = $rm->unlocked && $rc->released;
                        $reelVimeo = $rc->source === 'vimeo' && $rc->external_id;
                    @endphp
                    @if($released)
                        <button type="button" class="lms-reel reel-play"
                                data-reel-index="{{ $reelIndexById[$rc->id] }}"
                                title="{{ $rc->title }}">
                            <span class="lms-reel__thumb">
                                @if($reelVimeo)
                                    {{-- Vimeo poster, proxied + cached through our domain
                                         (falls back to the gradient if it fails to load). --}}
                                    <img class="lms-reel__media" loading="lazy" alt=""
                                         src="{{ route('student.portal.reel-thumb', $rc->external_id) }}"
                                         onerror="this.remove()">
                                @else
                                    {{-- Uploaded reel: first video frame as the preview. --}}
                                    <video class="lms-reel__media" muted preload="metadata" playsinline tabindex="-1"
                                           src="{{ $streamCtrl::signedUrl($rc, 600) }}#t=0.1"></video>
                                @endif
                                <span class="lms-reel__play"><i class="ti ti-player-play-filled"></i></span>
                            </span>
                            <span class="lms-reel__title">{{ $rc->title }}</span>
                        </button>
                    @else
                        <span class="lms-reel is-locked" title="{{ __('Day') }} {{ $rc->release_day }}">
                            <span class="lms-reel__thumb"><span class="lms-reel__play"><i class="ti ti-lock"></i></span></span>
                            <span class="lms-reel__title">{{ $rc->title }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Instagram-style full-screen reel feed: vertical scroll-snap, the
             in-view reel autoplays, the rest pause. Tapping a tile opens it here. --}}
        <div class="reel-feed" id="reelFeed" aria-hidden="true">
            <button class="reel-feed__close" type="button" data-reel-close aria-label="{{ __('Close') }}">
                <i class="ti ti-x"></i>
            </button>
            <div class="reel-feed__nav">
                <button type="button" class="reel-feed__navbtn" data-reel-prev aria-label="{{ __('Previous') }}"><i class="ti ti-chevron-up"></i></button>
                <button type="button" class="reel-feed__navbtn" data-reel-next aria-label="{{ __('Next') }}"><i class="ti ti-chevron-down"></i></button>
            </div>
            <div class="reel-feed__scroller" id="reelScroller">
                @foreach($releasedReels as $r)
                    @php
                        $rc = $r->content;
                        $reelVimeo = $rc->source === 'vimeo' && $rc->external_id;
                    @endphp
                    <div class="reel-slide"
                         data-reel-mode="{{ $reelVimeo ? 'vimeo' : 'file' }}"
                         @if($reelVimeo) data-reel-id="{{ $rc->external_id }}" @else data-reel-src="{{ $streamCtrl::signedUrl($rc, 600) }}" @endif>
                        <div class="reel-slide__frame" oncontextmenu="return false">
                            <div class="reel-slide__stage"></div>
                            <div class="reel-slide__poster"><i class="ti ti-player-play-filled"></i></div>
                            <div class="reel-slide__overlay" aria-hidden="true">{{ $watermark }}</div>
                            <div class="reel-slide__title">{{ $rc->title }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    </div>{{-- /lms-content-main --}}

    {{-- Course outline (right sidebar) --}}
    <x-portal.course-outline :courseModule="$modules" :module="$module" :content="$content" :enrollment="$enrollment" />
    </div>{{-- /lms-content-layout --}}

@endsection

{{-- ════════════════════════════ SCRIPTS ════════════════════════════ --}}
@push('after-scripts')
    {{-- Vimeo Player SDK (vendored from npm @vimeo/player) — loaded before the
         init below that controls Vimeo embeds. --}}
    <script src="{{ asset('assets/plugins/vimeo/player.min.js') }}"></script>

    {{-- DFlip needs jQuery; the portal layout ships none, so load it first. --}}
    @if (! request()->ajax())
        <script src="{{ asset('dflip/js/libs/jquery.min.js') }}"></script>
    @endif
    <script src="{{ asset('dflip/js/dflip.min.js') }}"></script>

    {{-- Panzoom (vendored from npm @panzoom/panzoom) — powers the image mind-map viewer. --}}
    <script src="{{ asset('assets/plugins/panzoom/panzoom.min.js') }}"></script>

    {{-- markmap (d3 + markmap-view, vendored from npm) — renders interactive mind maps. --}}
    @if($isInteractiveMindmap)
        <script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>
    @endif

    <script>
        // ── Interactive mind map via markmap ──────────────────────────────
        (function () {
            var svg = document.getElementById('markmapSvg');
            var dataEl = document.getElementById('markmapData');
            var viewer = document.getElementById('markmapViewer');
            if (!svg || !dataEl || !window.markmap || !window.markmap.Markmap) { return; }

            var root;
            try { root = JSON.parse(dataEl.textContent); } catch (e) { return; }
            // Empty/degenerate tree → markmap's fit() has no content box to scale
            // against and would emit a NaN transform. Nothing to render anyway.
            if (!root || typeof root !== 'object') { return; }

            var mm = null;

            // markmap's autoFit divides the viewport by the SVG's box. If the SVG
            // has no layout yet (content loaded via AJAX into a not-yet-shown
            // container, pre-paint, etc.) that box is 0 and the root <g> gets
            // transform="translate(NaN,NaN) scale(NaN)". So only create once the
            // SVG actually has a non-zero size.
            function hasBox() {
                var r = svg.getBoundingClientRect();
                return r.width > 0 && r.height > 0;
            }

            function ensureCreated() {
                if (mm) { return true; }
                if (!hasBox()) { return false; }
                mm = window.markmap.Markmap.create(svg, {
                    autoFit: true,
                    duration: 250,
                    spacingVertical: 8,
                    spacingHorizontal: 80,
                    paddingX: 16,
                }, root);
                return true;
            }

            // Create as soon as the viewer has a real size, and keep the map
            // fitted as it resizes (e.g. entering fullscreen, hidden → shown).
            if (window.ResizeObserver) {
                var ro = new ResizeObserver(function () {
                    if (ensureCreated() && mm) { mm.fit(); }
                });
                ro.observe(viewer);
            }
            // Fallback for first paint when ResizeObserver doesn't fire eagerly.
            requestAnimationFrame(ensureCreated);

            viewer.querySelectorAll('[data-mk]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!ensureCreated() || !mm) { return; }
                    var a = btn.dataset.mk;
                    if (a === 'in')  { mm.rescale(1.25); }
                    if (a === 'out') { mm.rescale(0.8); }
                    if (a === 'fit') { mm.fit(); }
                    if (a === 'full') {
                        if (document.fullscreenElement) { document.exitFullscreen(); }
                        else if (viewer.requestFullscreen) { viewer.requestFullscreen(); }
                    }
                });
            });

            // Re-fit when entering/leaving fullscreen so the map fills the box.
            document.addEventListener('fullscreenchange', function () {
                if (mm) { setTimeout(function () { mm.fit(); }, 60); }
            });
        })();

        // ── Image mind map (Panzoom) ──────────────────────────────────────
        (function () {
            var stage = document.querySelector('#mindmapViewer .mindmap-stage');
            var img   = document.getElementById('mindmapImg');
            var viewer = document.getElementById('mindmapViewer');
            if (!stage || !img || !window.Panzoom) { return; }

            function init() {
                var pz = Panzoom(img, {
                    maxScale: 8,
                    minScale: 1,
                    contain: 'outside',
                    cursor: 'grab',
                });
                stage.addEventListener('wheel', pz.zoomWithWheel);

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

            // Panzoom needs the rendered image box; wait for it to load.
            if (img.complete && img.naturalWidth) { init(); }
            else { img.addEventListener('load', init, { once: true }); }
        })();

        // ── Casual screenshot / save guards ───────────────────────────────
        (function () {
            document.addEventListener('keydown', function (e) {
                var k = (e.key || '').toLowerCase();
                if ((e.ctrlKey || e.metaKey) && ['s', 'u', 'p'].includes(k)) { e.preventDefault(); }
                if (k === 'printscreen') { e.preventDefault(); }
            });
        })();

        // ── Main video via the Vimeo Player API ───────────────────────────
        (function () {
            if (!window.Vimeo || !Vimeo.Player) { return; }
            document.querySelectorAll('.main-vimeo[data-vimeo-id]').forEach(function (el) {
                if (el._vimeoInited) { return; }
                el._vimeoInited = true;
                new Vimeo.Player(el, {
                    id: parseInt(el.dataset.vimeoId, 10),
                    dnt: false, byline: false, portrait: false, title: false,
                    like: false, watch_later: false, share: false,
                    vimeo_logo: false, chromecast: false,
                });
            });
        })();

        // ── DFlip flipbook ────────────────────────────────────────────────
        (function () {
            var PAGE_URLS = @json($pdfPages);
            var loader = document.getElementById('df-loader');
            var mount  = document.getElementById('df_book');
            if (!mount || !PAGE_URLS.length) { return; }

            var book = null;   // the DFlip flipbook instance, once created

            function hideLoader() { if (loader) { loader.classList.add('is-hidden'); } }
            function bookHeight() { return Math.round(Math.min(Math.max(window.innerHeight * 0.78, 420), 900)); }

            function start() {
                if (!window.jQuery || !jQuery.fn.flipBook) {
                    hideLoader();
                    console.error('[dflip] plugin failed to load');
                    return;
                }
                // Create the flipbook instance (DFlip lazy-loads each page on
                // demand: current spread ± look-ahead) and keep the handle so we
                // can drive it afterwards — re-fit on resize, dispose on unload.
                book = jQuery(mount).flipBook(PAGE_URLS, {
                    height: bookHeight(),
                    webgl: true,
                    pageMode: 1,             // 1 = single page (no two-page spread)
                    singlePageMode: 0,       // 0 = auto behaviour while in single-page view
                    autoEnableOutline: false,
                    autoEnableThumbnail: false,
                    enableDownload: false,   // hide DFlip's download button
                    soundEnable: true,       // bundled page-turn sound
                    backgroundColor: '#1f1d2b',
                    paddingTop: 20, paddingBottom: 20, paddingLeft: 24, paddingRight: 24,
                    onReady: hideLoader,
                });
                mount._flipBook = book;       // expose the instance for debugging / external control
                setTimeout(hideLoader, 8000); // safety: drop the preloader even if onReady never fires
            }

            // Re-fit the book when the viewport changes — its height is otherwise
            // frozen at the value computed on first init. Debounced so a drag-
            // resize doesn't thrash the WebGL layout.
            var resizeTimer = null;
            window.addEventListener('resize', function () {
                if (!book || typeof book.resize !== 'function') { return; }
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () { book.resize(); }, 200);
            });

            // Release the WebGL context / DFlip resources when leaving the page.
            window.addEventListener('pagehide', function () {
                if (book && typeof book.dispose === 'function') { book.dispose(); book = null; }
            });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', start);
            } else {
                start();
            }
        })();

        // ── Instagram-style reel feed ─────────────────────────────────────
        // Full-screen vertical swipe feed: the slide in view autoplays, the rest
        // pause. The main viewer is never replaced.
        (function () {
            var feed = document.getElementById('reelFeed');
            if (!feed) { return; }
            var scroller = document.getElementById('reelScroller');
            var slides = Array.prototype.slice.call(scroller.querySelectorAll('.reel-slide'));
            if (!slides.length) { return; }

            // Mount the player for a slide and start playback. Vimeo reels are
            // driven by the Vimeo Player API; uploaded reels use a native <video>.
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
                        // Wait until the iframe is ready before seeking/playing — otherwise
                        // a freshly-created player (the one opened on tap) plays before it
                        // has loaded and stays black. If autoplay-with-sound is blocked,
                        // retry muted so the reel always starts.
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

            // Stop a slide: pause the Vimeo player (kept for fast resume), or tear
            // down the native <video> to release the stream.
            function deactivate(slide) {
                if (!slide.classList.contains('is-active')) { return; }
                slide.classList.remove('is-active');
                if (slide._player) { slide._player.pause().catch(function () {}); return; }
                var stage = slide.querySelector('.reel-slide__stage');
                if (stage) { stage.innerHTML = ''; }
            }

            // The slide that's ≥60% in view becomes the active one.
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
                var next = slides[slides.indexOf(active) + dir];
                if (next) { next.scrollIntoView({ behavior: 'smooth' }); }
            }

            document.addEventListener('click', function (e) {
                var tile = e.target.closest('.reel-play');
                if (tile) { e.preventDefault(); open(parseInt(tile.dataset.reelIndex, 10) || 0); return; }
                if (e.target.closest('[data-reel-close]')) { close(); return; }
                if (e.target.closest('[data-reel-next]')) { step(1); return; }
                if (e.target.closest('[data-reel-prev]')) { step(-1); return; }
            });

            document.addEventListener('keydown', function (e) {
                if (!feed.classList.contains('is-open')) { return; }
                if (e.key === 'Escape') { close(); }
                else if (e.key === 'ArrowDown') { step(1); e.preventDefault(); }
                else if (e.key === 'ArrowUp') { step(-1); e.preventDefault(); }
            });
        })();
    </script>
@endpush
