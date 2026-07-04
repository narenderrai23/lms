@extends('backend.layouts.app')

@section('title', $course->title . ' — ' . __('course::text.course_mindmap'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.course_mindmap')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.courses.index') }}">{{ __('Courses') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-sitemap">{{ $course->title }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.course_mindmap')" icon="ti ti-sitemap"
        :subtitle="$course->title">
        <a href="{{ route('backend.courses.show', $course->id) }}"
            class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
            <i class="ti ti-arrow-left"></i> {{ __('course::text.back_to_course') }}
        </a>
        <button type="button" id="course-mindmap-fit" class="btn btn-outline-secondary btn-sm"
            title="{{ __('course::text.fit_to_screen') }}">
            <i class="ti ti-focus-centered"></i>
        </button>
        <button type="button" id="course-mindmap-fullscreen" class="btn btn-outline-secondary btn-sm"
            title="{{ __('course::text.fullscreen') }}">
            <i class="ti ti-arrows-maximize"></i>
        </button>
    </x-backend.section-header>

    <div class="card-body">
        <div id="course-mindmap-wrap"
            style="height: calc(100vh - 240px); min-height: 480px; background: var(--bs-body-bg);">
            <svg id="course-mindmap-svg" style="width:100%; height:100%; display:block;"></svg>
        </div>
    </div>
</div>
@endsection

@push('after-scripts')
<script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
<script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>
<script>
    (function () {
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
        if (fitBtn) fitBtn.addEventListener('click', function () { mm.fit(); });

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
                if (icon) icon.className = full ? 'ti ti-arrows-minimize' : 'ti ti-arrows-maximize';
                refit();
            });
        }

        // Keep the map fitted when the window resizes.
        window.addEventListener('resize', refit);
    })();
</script>
@endpush
