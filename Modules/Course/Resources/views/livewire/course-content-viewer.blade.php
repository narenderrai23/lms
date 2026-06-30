{{--
 Livewire component view: the keyed media viewer.
 Component: Modules\Course\Livewire\CourseContentViewer (course.content-viewer)

 The single root element is `.protected-viewer`; the page-level JS orchestrator
 finds it by class and (re)mounts the right viewer library after each lesson
 swap, so this living inside its own component makes no difference to the JS.

 Variables (from CourseContentViewer::render()):
   $content        — current CourseContent model
   $released       — bool: module unlocked AND content released (gate)
   $streamUrl      — signed URL for protected streams (null if not released)
   $pdfPages       — Collection of signed page-image URLs (pdf/flipbook)
   $mindmapTree    — decoded markmap node tree (interactive mindmap only)
   $isInteractiveMindmap / $isImageMindmap / $isTextNotes / $isImageNotes — bool
   $textNotesHtml  — auto-linked HTML string for text notes
   $watermark      — "Name · enrollment_number" overlay string
--}}
<div class="protected-viewer position-relative bg-dark"
     wire:key="viewer-{{ $content->id }}"
     data-content-id="{{ $content->id }}"
     data-content-type="{{ $content->type }}"
     data-content-title="{{ $content->title }}"
     oncontextmenu="return false"
     onselectstart="return false"
     ondragstart="return false"
     style="overflow:hidden;">

    <div class="watermark" aria-hidden="true">{{ $watermark }}</div>

    @unless($released)
        {{-- Should be unreachable (the page gates navigation) — shown only if a
             tampered request reaches a locked/unreleased lesson directly. --}}
        <div class="p-4 text-light">{{ __('This lesson is not available.') }}</div>
    @else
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
                         lazy-loads page images on demand from the JSON below. --}}
                    <div id="df_book" class="df-book"></div>
                    {{-- Per-content page-image URLs live in the morphable DOM so
                         the orchestrator picks up the right pages after nav. --}}
                    <script type="application/json" class="js-pdf-pages">@json($pdfPages)</script>
                </div>

            @elseif($content->pages_status === 'failed')
                {{-- Conversion failed: best-effort fallback to the protected stream. --}}
                <iframe
                    src="{{ $streamUrl }}#toolbar=0&navpanes=0&scrollbar=0"
                    style="width:100%;height:75vh;border:0;background:#fff;"
                    sandbox="allow-same-origin allow-scripts"
                ></iframe>
            @else
                {{-- pending / processing: page images are still being generated.
                     Poll the server for readiness via Livewire instead of a hard
                     page reload, so the rest of the SPA state survives. --}}
                <div class="flipbook-preparing text-light" wire:poll.6s>
                    <div class="spinner-border mb-3" role="status" aria-hidden="true"></div>
                    <div>{{ __('Preparing document…') }}</div>
                    <small class="text-muted">{{ __('This page will refresh automatically.') }}</small>
                </div>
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
    @endunless
</div>
