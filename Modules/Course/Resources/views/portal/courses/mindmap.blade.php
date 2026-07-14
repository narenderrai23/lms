@extends('student::portal.layouts.app')

@section('title', $course->title . ' — ' . __('course::text.course_mindmap'))

{{--
 Student-facing full-course mind map (student.portal.courses.mindmap).
 The counterpart to backend.courses.mindmap — same CourseMindmap tree, rendered
 with the markmap-view client that is already loaded globally by the portal
 layout (d3 + markmap-view, near </body>). Because those libs load AFTER the
 @stack('after-scripts') block, the init below waits for window `load` so
 window.markmap is defined.
--}}

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.portal.courses.index') }}">{{ __('My Courses') }}</a>
        <span class="sep">/</span>
        <a href="{{ route('student.portal.courses.show', $course->id) }}">{{ $course->title }}</a>
        <span class="sep">/</span>
        <span>{{ __('course::text.course_mindmap') }}</span>
    </div>

    <div class="lms-page-head">
        <h1>{{ __('course::text.course_mindmap') }}</h1>
    </div>

    <div class="lms-card animate-fade-in" style="overflow:hidden;">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-100">
            <div class="flex items-center gap-2 font-bold text-sm text-[#362F75] min-w-0">
                <i class="ti ti-sitemap text-lg leading-none"></i>
                <span class="truncate">{{ $course->title }}</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="course-mindmap-fit" class="mindmap-portal-btn"
                        title="{{ __('course::text.fit_to_screen') }}">
                    <i class="ti ti-focus-centered leading-none"></i>
                </button>
                <button type="button" id="course-mindmap-fullscreen" class="mindmap-portal-btn"
                        title="{{ __('course::text.fullscreen') }}">
                    <i class="ti ti-arrows-maximize leading-none"></i>
                </button>
            </div>
        </div>

        <div id="course-mindmap-wrap"
             style="height: calc(100vh - 260px); min-height: 420px; background:#fff;">
            <svg id="course-mindmap-svg" style="width:100%; height:100%; display:block;"></svg>
        </div>
    </div>
@endsection

@push('after-styles')
<style>
    .mindmap-portal-btn {
        display: inline-flex; align-items: center; justify-content: center;
        width: 34px; height: 34px; border-radius: 8px;
        color: #362F75; background: #f4f3fb; border: 1px solid #dcdaf0;
        font-size: 17px; cursor: pointer;
        transition: background .15s, color .15s, border-color .15s;
    }
    .mindmap-portal-btn:hover { background: #362F75; color: #fff; border-color: #362F75; }
    /* Dark node text on the white portal card (the layout's .markmap-svg rule
       is for the dark in-lesson mind-map viewer; this map lives on a light card). */
    #course-mindmap-svg text { fill: #2c2b3f; }
    #course-mindmap-svg a { color: #E75524; }
    #course-mindmap-wrap:fullscreen { background: #fff; height: 100vh; }
</style>
@endpush

@push('after-scripts')
<script>
    // markmap-view (window.markmap) + d3 are loaded by the layout AFTER this
    // stack, so defer init until everything has loaded.
    window.addEventListener('load', function () {
        var tree = @json($tree);
        var svg = document.getElementById('course-mindmap-svg');
        if (!svg || !window.markmap || !window.markmap.Markmap) {
            return;
        }

        var mm = window.markmap.Markmap.create(svg, {
            autoFit: true,
            duration: 250,
            spacingVertical: 10,
            spacingHorizontal: 90,
            paddingX: 20,
            initialExpandLevel: -1, // whole chain expanded on load
        }, tree);

        var refit = function () { setTimeout(function () { mm.fit(); }, 80); };
        refit();

        var fitBtn = document.getElementById('course-mindmap-fit');
        if (fitBtn) { fitBtn.addEventListener('click', function () { mm.fit(); }); }

        // Fullscreen the map container (falls back gracefully if unsupported).
        var wrap = document.getElementById('course-mindmap-wrap');
        var fsBtn = document.getElementById('course-mindmap-fullscreen');
        if (fsBtn && wrap) {
            fsBtn.addEventListener('click', function () {
                if (!document.fullscreenElement && wrap.requestFullscreen) {
                    wrap.requestFullscreen();
                } else if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            });
            document.addEventListener('fullscreenchange', function () {
                var full = document.fullscreenElement === wrap;
                var icon = fsBtn.querySelector('i');
                if (icon) { icon.className = full ? 'ti ti-arrows-minimize leading-none' : 'ti ti-arrows-maximize leading-none'; }
                refit();
            });
        }

        window.addEventListener('resize', refit);
    });
</script>
@endpush
