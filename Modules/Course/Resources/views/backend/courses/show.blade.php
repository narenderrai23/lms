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
    // Type → Tabler icon (same mapping used in the student portal).
    $contentIcons = [
        'video' => 'ti ti-player-play',
        'reel' => 'ti ti-movie',
        'audio' => 'ti ti-volume',
        'pdf' => 'ti ti-file-text',
        'mindmap' => 'ti ti-sitemap',
        'notes' => 'ti ti-file-text',
    ];

    // Type → accent colour for the content row icon chip.
    $contentColors = [
        'video' => '#6366f1',
        'reel' => '#ec4899',
        'audio' => '#f59e0b',
        'pdf' => '#ef4444',
        'mindmap' => '#10b981',
        'notes' => '#0ea5e9',
    ];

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

    @can('edit_courses')
        <div class="mt-3 d-flex align-items-center gap-2">
            <span class="badge bg-secondary-subtle text-secondary">{{ __('Classic page') }}</span>
            <a href="{{ route('backend.courses.show', $course->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="ti ti-bolt"></i> {{ __('Open Livewire page (default · no page reload)') }}
            </a>
        </div>
    @endcan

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
        {{-- Version 2: each tab body is a Livewire component (no page reload).
             The classic markup + its JS were replaced by these embeds. --}}
        <div class="tab-pane fade show active" id="tab-modules" role="tabpanel">
            <livewire:course.modules-manager :course-id="$course->id" :key="'modules-manager-'.$course->id" />
        </div>
        <div class="tab-pane fade" id="tab-reels" role="tabpanel">
            <livewire:course.reels-manager :course-id="$course->id" :key="'reels-manager-'.$course->id" />
        </div>
        <div class="tab-pane fade" id="tab-students" role="tabpanel">
            <livewire:course.enrollments-manager :course-id="$course->id" :key="'enrollments-manager-'.$course->id" />
        </div>
        <div class="tab-pane fade" id="tab-assessments" role="tabpanel">
            <livewire:course.assessments-manager :course-id="$course->id" :key="'assessments-manager-'.$course->id" />
            @if ($course->quizzes->isNotEmpty())
                <livewire:course.retakes-manager :course-id="$course->id" :key="'retakes-manager-'.$course->id" />
            @endif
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

                // Per-module "Add Assessment Test" buttons live outside .nav-tabs,
                // so Bootstrap's data-api can't drive them. Forward each to the
                // Assessments nav tab, open the create form and pre-select the module.
                document.querySelectorAll('.js-add-assessment').forEach(function(link) {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        var navBtn = document.querySelector('.nav-tabs [data-bs-target="#tab-assessments"]');
                        if (!navBtn) {
                            return;
                        }
                        bootstrap.Tab.getOrCreateInstance(navBtn).show();
                        history.replaceState(null, '', '#tab-assessments');

                        var form = document.getElementById('add-quiz-form');
                        if (form) {
                            bootstrap.Collapse.getOrCreateInstance(form).show();
                            var select = form.querySelector('select[name="course_module_id"]');
                            if (select && link.dataset.moduleId) {
                                select.value = link.dataset.moduleId;
                            }
                            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    });
                });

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

    {{-- Uppy / Sortable / type-source / chevron / markmap JS now live in the
       per-tab Livewire components (course.*-manager). --}}
@endpush
