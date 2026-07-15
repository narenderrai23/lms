@extends('backend.layouts.app')

@section('title')
    {{ __($module_action) }} {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();" class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            @if (Route::has("backend.$module_name.trashed"))
                @can('restore_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.trashed") }}" class="btn btn-white d-flex align-items-center">
                            <i class="ti ti-trash me-2"></i>{{ __('Trashed') }}
                        </a>
                    </div>
                @endcan
            @endif

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.create") }}" class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }}
                        {{ __('Create') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@php
    $humanSize = function ($bytes) {
        if (!$bytes) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / 1024 ** $i, 1) . ' ' . $units[$i];
    };

    // Header stats (relations are eager-loaded in the controller).
    $moduleCount = $course->modules->count();
    $contentCount = $course->modules->sum(fn($m) => $m->contents->count());
    $studentCount = $course->enrollments->count();
@endphp

@section('content')

    {{-- ── Course hero ────────────────────────────────────────────────── --}}
    @include('course::backend.courses.partials.course-hero')

    {{-- ── Tabbed sections ─────────────────────────────────────────────── --}}
    <ul class="nav nav-tabs mt-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-modules" type="button" role="tab">
                <i class="ti ti-list-check"></i>@lang('course::text.modules_and_content')
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link d-inline-flex align-items-center gap-1" data-bs-toggle="tab" data-bs-target="#tab-reels"
                type="button" role="tab">
                <i class="ti ti-movie"></i>@lang('course::text.type_reel')
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-students" type="button" role="tab">
                <i class="ti ti-users"></i>@lang('course::text.enrolled_students')
                <span class="badge bg-primary ms-1">{{ $course->enrollments->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-assessments" type="button" role="tab">
                <i class="ti ti-clipboard-check"></i>@lang('course::text.assessment_tests')
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- The "Modules & Content" tab is a Vue island (migrated off Livewire);
             the remaining tabs are still Livewire managers pending their own step. --}}
        <div class="tab-pane fade show active" id="tab-modules" role="tabpanel">
            {{-- Vue mount point. The initial state is embedded as JSON (HEX flags
                 prevent a </script> breakout) and read by the app on boot; see
                 resources/js/backend/course-modules/main.js + CourseModulesPayload. --}}
            <div id="course-modules-app">
                <script type="application/json" id="course-modules-data">
                    @json($modulesPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
                </script>
                <div class="card mt-3">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-loader-2"></i>
                        <div class="mt-2">{{ __('Loading…') }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="tab-reels" role="tabpanel">
            {{-- Reels — Vue island (migrated off Livewire). See
                 resources/js/backend/course-reels + CourseReelsPayload. --}}
            <div id="course-reels-app">
                <script type="application/json" id="course-reels-data">
                    @json($reelsPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
                </script>
                <div class="card mt-3">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-loader-2"></i>
                        <div class="mt-2">{{ __('Loading…') }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="tab-students" role="tabpanel">
            {{-- Enrolled Students — Vue island (migrated off Livewire). See
                 resources/js/backend/course-enrollments + CourseEnrollmentsPayload. --}}
            <div id="course-enrollments-app">
                <script type="application/json" id="course-enrollments-data">
                    @json($enrollmentsPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
                </script>
                <div class="card mt-3">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-loader-2"></i>
                        <div class="mt-2">{{ __('Loading…') }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="tab-assessments" role="tabpanel">
            {{-- Assessment Tests — Vue island (migrated off Livewire). See
                 resources/js/backend/course-assessments + CourseAssessmentsPayload. --}}
            <div id="course-assessments-app">
                <script type="application/json" id="course-assessments-data">
                    @json($assessmentsPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
                </script>
                <div class="card mt-3">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-loader-2"></i>
                        <div class="mt-2">{{ __('Loading…') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>{{-- /tab-content --}}

    {{-- Shared mind-map outline preview, opened as a popup from any outline editor. --}}
    <div class="modal fade" id="markmap-preview-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-inline-flex align-items-center gap-2">
                        <i class="ti ti-sitemap"></i> @lang('course::text.mindmap_outline')
                    </h5>
                    <div class="d-inline-flex align-items-center gap-2 ms-auto">
                        <button type="button"
                            class="btn btn-outline-secondary btn-sm markmap-fullscreen-btn"
                            title="@lang('course::text.fullscreen')">
                            <i class="ti ti-arrows-maximize"></i>
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="@lang('course::text.exit_fullscreen')"></button>
                    </div>
                </div>
                <div class="modal-body p-0">
                    <div class="content-markmap-preview" style="height:90vh;">
                        <svg class="content-markmap-preview-svg"
                            style="width:100%;height:100%;display:block;"></svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('after-styles')
    <link href="{{ asset('assets/plugins/uppy/uppy.min.css') }}" rel="stylesheet">
    @include('course::backend.courses.partials.show-styles')
@endpush

@push('after-scripts')
    <script>
        // Explicitly wire the course-show nav tabs so they work even if the
        // Bootstrap data-api click is intercepted by this page's drag-drop /
        // upload handlers. Also remembers the open tab via the URL hash.
        (function() {
            function initTabs() {
                var triggers = document.querySelectorAll('.nav-tabs [data-bs-toggle="tab"]');
                if (!triggers.length || !window.bootstrap || !bootstrap.Tab) {
                    return;
                }

                triggers.forEach(function(btn) {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        bootstrap.Tab.getOrCreateInstance(btn).show();
                        if (btn.dataset.bsTarget) {
                            history.replaceState(null, '', btn.dataset.bsTarget);
                        }
                    });
                });

                // The per-module "Add Assessment Test" buttons live in the Modules
                // Vue island; they switch to this tab + dispatch the window
                // 'lms:add-assessment' event that the Assessments island listens for.

                // Re-open the tab named in the URL hash (e.g. #tab-students) on load.
                if (location.hash) {
                    var active = document.querySelector('.nav-tabs [data-bs-target="' + location.hash + '"]');
                    if (active) {
                        bootstrap.Tab.getOrCreateInstance(active).show();
                    }
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTabs);
            } else {
                initTabs();
            }
        })();
    </script>

    {{-- ── "Modules & Content" Vue island ─────────────────────────────────
         Vendored libraries the island reads off window.*: chunked upload (Uppy),
         drag-reorder (SortableJS) and the mind-map outline preview (d3 +
         markmap-view). Loaded synchronously so they're present before the
         deferred @vite module executes. --}}
    <script src="{{ asset('assets/plugins/uppy/uppy.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/sortablejs/Sortable.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>

    <script>
        // Mind-map outline live preview — the Vue content form calls
        // window.LmsMarkmapPreview.show(body, title); it renders the markmap into
        // the shared #markmap-preview-modal already present on this page.
        (function () {
            var PREVIEW_URL = @json(route('backend.courses.mindmap-preview'));
            var meta = document.querySelector('meta[name="csrf-token"]');
            var token = meta ? meta.getAttribute('content') : '';
            var modalEl = document.getElementById('markmap-preview-modal');
            if (!modalEl) { return; }
            var svg = modalEl.querySelector('.content-markmap-preview-svg');
            var mm = null, pendingBody = '', pendingTitle = '';

            function fetchTree(body, title) {
                return fetch(PREVIEW_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: JSON.stringify({ body: body, title: title }),
                }).then(function (r) { if (!r.ok) { throw new Error('Preview failed'); } return r.json(); }).then(function (j) { return j.tree; });
            }

            function render() {
                if (!window.markmap || !window.markmap.Markmap) { return; }
                fetchTree(pendingBody, pendingTitle).then(function (tree) {
                    if (!mm) {
                        mm = window.markmap.Markmap.create(svg, { autoFit: true, duration: 250, spacingVertical: 8, spacingHorizontal: 80, paddingX: 16 }, tree);
                    } else {
                        mm.setData(tree);
                    }
                    setTimeout(function () { if (mm) { mm.fit(); } }, 80);
                }).catch(function () {/* transient — keep the last good render */});
            }

            modalEl.addEventListener('shown.bs.modal', render);

            var dialog = modalEl.querySelector('.modal-dialog');
            var fsBtn = modalEl.querySelector('.markmap-fullscreen-btn');
            if (dialog && fsBtn) {
                fsBtn.addEventListener('click', function () {
                    var full = dialog.classList.toggle('modal-fullscreen');
                    fsBtn.querySelector('i').className = full ? 'ti ti-arrows-minimize' : 'ti ti-arrows-maximize';
                    setTimeout(function () { if (mm) { mm.fit(); } }, 80);
                });
                modalEl.addEventListener('hidden.bs.modal', function () {
                    dialog.classList.remove('modal-fullscreen');
                    fsBtn.querySelector('i').className = 'ti ti-arrows-maximize';
                });
            }

            window.LmsMarkmapPreview = {
                show: function (body, title) {
                    pendingBody = body || '';
                    pendingTitle = title || '';
                    if (window.bootstrap && window.bootstrap.Modal) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                },
            };
        })();
    </script>

    @vite([
        'resources/js/backend/course-modules/main.js',
        'resources/js/backend/course-reels/main.js',
        'resources/js/backend/course-enrollments/main.js',
        'resources/js/backend/course-assessments/main.js',
    ])
@endpush
