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
    @php
        $coverMedia = $course->getMedia($module_name)->first();
        $coverThumb = $coverMedia
            ? ($coverMedia->hasGeneratedConversion('thumb300')
                ? $coverMedia->getUrl('thumb300')
                : $coverMedia->getUrl())
            : null;
    @endphp
    <div class="card course-hero">
        <div class="card-body">
            <div class="d-flex flex-column flex-lg-row gap-4">
                {{-- Cover --}}
                <div class="course-hero__cover">
                    @if ($coverMedia)
                        <a href="{{ asset($coverMedia->getUrl()) }}" data-lightbox="image-set"
                            data-title="{{ $course->title }}">
                            <img src="{{ asset($coverThumb) }}" alt="{{ $course->title }}">
                        </a>
                        <x-library.lightbox />
                    @else
                        <div class="course-hero__cover-empty">
                            <i class="{{ $module_icon }}"></i>
                        </div>
                    @endif
                </div>

                {{-- Title + meta --}}
                <div class="flex-fill min-w-0">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h3 class="course-hero__title mb-1">{{ $course->title }}</h3>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                @if ($course->status == 1)
                                    <span class="badge bg-success-subtle text-success"><i class="ti ti-circle-filled me-1"
                                            style="font-size:8px;"></i>@lang('course::text.active')</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary"><i
                                            class="ti ti-circle-filled me-1"
                                            style="font-size:8px;"></i>@lang('course::text.inactive')</span>
                                @endif
                                <span class="text-muted small"><i class="ti ti-link me-1"></i>{{ $course->slug }}</span>
                            </div>
                        </div>
                        @can('edit_' . $module_name)
                            <a href="{{ route("backend.$module_name.edit", $course->id) }}"
                                class="btn btn-primary btn-sm flex-shrink-0">
                                <i class="ti ti-pencil me-1"></i>{{ __('Edit') }}
                            </a>
                        @endcan
                    </div>

                    @if ($course->summary)
                        <p class="text-muted mt-2 mb-3">{{ $course->summary }}</p>
                    @endif

                    {{-- Stat chips --}}
                    <div class="course-stats">
                        <div class="course-stat">
                            <span class="course-stat__icon" style="background:#eef2ff;color:#6366f1;"><i
                                    class="ti ti-list-check"></i></span>
                            <span><strong>{{ $moduleCount }}</strong><small>@lang('course::text.modules_and_content')</small></span>
                        </div>
                        <div class="course-stat">
                            <span class="course-stat__icon" style="background:#ecfdf5;color:#10b981;"><i
                                    class="ti ti-files"></i></span>
                            <span><strong>{{ $contentCount }}</strong><small>@lang('course::text.content_title')</small></span>
                        </div>
                        <div class="course-stat">
                            <span class="course-stat__icon" style="background:#fff7ed;color:#f97316;"><i
                                    class="ti ti-users"></i></span>
                            <span><strong>{{ $studentCount }}</strong><small>@lang('course::text.enrolled_students')</small></span>
                        </div>
                        <div class="course-stat">
                            <span class="course-stat__icon" style="background:#fef2f2;color:#ef4444;"><i
                                    class="ti ti-calendar-week"></i></span>
                            <span><strong>{{ $course->duration_weeks }}</strong><small>@lang('course::text.duration_weeks')</small></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
        {{-- ── Modules & Content ──────────────────────────────────────────── --}}
        <div class="tab-pane fade show active" id="tab-modules" role="tabpanel">
            <div class="card mt-3">
                <x-backend.section-header :title="__('course::text.modules_and_content')" icon="ti ti-list-check">
                    @if ($course->modules->isNotEmpty())
                        <button class="btn btn-outline-secondary btn-sm" type="button" id="modules-collapse-all"
                            data-collapse-label="{{ __('course::text.collapse_all') }}"
                            data-expand-label="{{ __('course::text.expand_all') }}">
                            <i class="ti ti-chevrons-up"></i> <span class="label">@lang('course::text.collapse_all')</span>
                        </button>
                    @endif
                    <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
                        data-bs-target="#add-module-form">
                        <i class="ti ti-plus"></i> @lang('course::text.add_module')
                    </button>
                </x-backend.section-header>

                <div class="card-body">

                    {{-- Add module --}}
                    <div class="collapse mb-4" id="add-module-form">
                        <div class="border rounded p-3 bg-light">
                            <form action="{{ route('backend.courses.modules.store', $course->id) }}" method="POST">
                                @csrf
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-5">
                                        <label class="form-label">@lang('course::text.module_title')</label>
                                        {!! field_required('required') !!}
                                        <input type="text" name="title" class="form-control" required
                                            value="{{ old('title') }}">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label">@lang('course::text.kind')</label>
                                        <select name="kind" class="form-select">
                                            <option value="theory">@lang('course::text.kind_theory')</option>
                                            <option value="practical">@lang('course::text.kind_practical')</option>
                                            <option value="live">@lang('course::text.kind_live')</option>
                                            <option value="assessment">@lang('course::text.kind_assessment')</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">@lang('course::text.module_summary')</label>
                                        <input type="text" name="summary" class="form-control"
                                            value="{{ old('summary') }}">
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input"
                                                name="requires_trainer_approval" id="requires_trainer_approval"
                                                value="1">
                                            <label class="form-check-label" for="requires_trainer_approval">
                                                @lang('course::text.requires_trainer_approval')
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 mt-2">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="ti ti-device-floppy"></i> @lang('course::text.add_module')
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Module list (drag the handle to reorder) --}}
                    <div id="modules-sortable"
                        data-reorder-url="{{ route('backend.courses.modules.reorder', $course->id) }}">
                        @forelse($course->modules as $courseModule)
                            <div class="module-card mb-3 module-item" data-module-id="{{ $courseModule->id }}">
                                <div class="module-card__head">
                                    <div class="d-flex align-items-center min-w-0">
                                        <i class="ti ti-grip-vertical module-drag-handle" role="button"
                                            title="@lang('course::text.drag_to_reorder')"></i>
                                        <span
                                            class="module-card__num module-position">{{ $courseModule->position }}</span>
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center flex-wrap gap-2">
                                                <strong class="text-truncate">{{ $courseModule->title }}</strong>
                                                <span
                                                    class="badge module-kind module-kind--{{ $courseModule->kind }}">{{ ucfirst($courseModule->kind) }}</span>
                                                <span
                                                    class="badge bg-light text-muted border">{{ $courseModule->contents->count() }}
                                                    @lang('course::text.content_title')</span>
                                                @if ($courseModule->requires_trainer_approval)
                                                    <span class="badge bg-warning-subtle text-warning"
                                                        title="@lang('course::text.requires_trainer_approval')">
                                                        <i class="ti ti-shield-check"></i>
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($courseModule->summary)
                                                <div class="small text-muted text-truncate">{{ $courseModule->summary }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-outline-secondary btn-sm module-collapse-toggle"
                                            type="button" data-bs-toggle="collapse"
                                            data-bs-target="#module-body-{{ $courseModule->id }}" aria-expanded="true"
                                            title="{{ __('course::text.toggle_content') }}">
                                            <i class="ti ti-chevron-up"></i>
                                        </button>
                                        <a href="{{ route('backend.courses.modules.show', [$course->id, $courseModule->id]) }}"
                                            class="btn btn-outline-info btn-sm"
                                            title="{{ __('course::text.view_module') }}">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                        <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#add-content-{{ $courseModule->id }}">
                                            <i class="ti ti-plus"></i> @lang('course::text.add_content')
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#edit-module-{{ $courseModule->id }}"
                                            title="{{ __('course::text.edit_module') }}">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        <form
                                            action="{{ route('backend.courses.modules.destroy', [$course->id, $courseModule->id]) }}"
                                            method="POST"
                                            onsubmit="return confirm('{{ __('course::text.confirm_delete_module') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                {{-- Edit this module --}}
                                <div class="collapse" id="edit-module-{{ $courseModule->id }}">
                                    <div class="p-3 border-bottom bg-light">
                                        <form
                                            action="{{ route('backend.courses.modules.update', [$course->id, $courseModule->id]) }}"
                                            method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-2 align-items-end">
                                                <div class="col-12 col-md-5">
                                                    <label class="form-label">@lang('course::text.module_title')</label>
                                                    {!! field_required('required') !!}
                                                    <input type="text" name="title" class="form-control" required
                                                        value="{{ old('title', $courseModule->title) }}">
                                                </div>
                                                <div class="col-12 col-md-3">
                                                    <label class="form-label">@lang('course::text.kind')</label>
                                                    <select name="kind" class="form-select">
                                                        @foreach (['theory', 'practical', 'live', 'assessment'] as $kind)
                                                            <option value="{{ $kind }}"
                                                                @selected(old('kind', $courseModule->kind) === $kind)>
                                                                @lang('course::text.kind_' . $kind)
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <label class="form-label">@lang('course::text.module_summary')</label>
                                                    <input type="text" name="summary" class="form-control"
                                                        value="{{ old('summary', $courseModule->summary) }}">
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input type="checkbox" class="form-check-input"
                                                            name="requires_trainer_approval"
                                                            id="requires_trainer_approval_edit_{{ $courseModule->id }}"
                                                            value="1" @checked(old('requires_trainer_approval', $courseModule->requires_trainer_approval))>
                                                        <label class="form-check-label"
                                                            for="requires_trainer_approval_edit_{{ $courseModule->id }}">
                                                            @lang('course::text.requires_trainer_approval')
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="ti ti-device-floppy"></i> @lang('course::text.save_changes')
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                {{-- Add content to this module --}}
                                <div class="collapse" id="add-content-{{ $courseModule->id }}">
                                    <div class="p-3 border-bottom">
                                        <form
                                            action="{{ route('backend.courses.modules.contents.store', [$course->id, $courseModule->id]) }}"
                                            method="POST" enctype="multipart/form-data">
                                            @csrf
                                            <div class="row g-2 align-items-end">
                                                <div class="col-12 col-md-4">
                                                    <label class="form-label">@lang('course::text.content_title')</label>
                                                    {!! field_required('required') !!}
                                                    <input type="text" name="title" class="form-control" required>
                                                </div>
                                                <div class="col-12 col-md-3">
                                                    <label class="form-label">@lang('course::text.type')</label>
                                                    {!! field_required('required') !!}
                                                    <select name="type" class="form-select content-type-select"
                                                        required>
                                                        <option value="video">@lang('course::text.type_video')</option>
                                                        <option value="reel">@lang('course::text.type_reel')</option>
                                                        <option value="audio">@lang('course::text.type_audio')</option>
                                                        <option value="pdf">@lang('course::text.type_pdf')</option>
                                                        <option value="mindmap">@lang('course::text.type_mindmap')</option>
                                                        <option value="notes">@lang('course::text.type_notes')</option>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-2 content-source-wrap">
                                                    <label class="form-label">@lang('course::text.source')</label>
                                                    {!! field_required('required') !!}
                                                    <select name="source" class="form-select content-source-select"
                                                        required>
                                                        <option value="upload">@lang('course::text.source_upload')</option>
                                                        <option value="vimeo" class="src-vimeo">@lang('course::text.source_vimeo')</option>
                                                        <option value="markmap" class="src-markmap">@lang('course::text.source_markmap')</option>
                                                        <option value="text" class="src-text">@lang('course::text.source_text')</option>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-5 content-file-wrap">
                                                    <label class="form-label">@lang('course::text.file')</label>
                                                    {!! field_required('required') !!}
                                                    {{-- Large files upload in chunks via Uppy; the assembled
                                            file is claimed by the server through this token. --}}
                                                    <input type="hidden" name="upload_token"
                                                        class="content-upload-token">
                                                    <div class="content-uppy"></div>
                                                </div>
                                                <div class="col-12 content-markmap-wrap" style="display:none;">
                                                    <label class="form-label">@lang('course::text.mindmap_outline')</label>
                                                    {!! field_required('required') !!}
                                                    <textarea name="body" rows="8"
                                                        class="form-control content-markmap-input"
                                                        placeholder="# Pico Laser&#10;## Primary Uses&#10;- Pigmentation&#10;- Tattoo Removal&#10;  - Black Tattoos&#10;## What it is NOT for&#10;- Hair Reduction"
                                                        disabled>{{ old('body') }}</textarea>
                                                    <small class="text-muted">@lang('course::text.mindmap_outline_hint')</small>
                                                    <div class="mt-2 d-flex gap-2">
                                                        <button type="button"
                                                            class="btn btn-outline-secondary btn-sm content-markmap-preview-btn">
                                                            <i class="ti ti-eye"></i>
                                                            @lang('course::text.preview')
                                                        </button>
                                                        <button type="button"
                                                            class="btn btn-outline-secondary btn-sm content-markmap-expand-btn">
                                                            <i class="ti ti-arrows-maximize"></i>
                                                            @lang('course::text.fullscreen')
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-12 content-text-wrap" style="display:none;">
                                                    <label class="form-label">@lang('course::text.notes_text')</label>
                                                    {!! field_required('required') !!}
                                                    <textarea name="body" rows="8"
                                                        class="form-control content-text-input"
                                                        disabled>{{ old('body') }}</textarea>
                                                    <small class="text-muted">@lang('course::text.notes_text_hint')</small>
                                                </div>
                                                <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
                                                    <label class="form-label">@lang('course::text.vimeo_url')</label>
                                                    {!! field_required('required') !!}
                                                    <input type="text" name="vimeo_url"
                                                        class="form-control content-vimeo-input"
                                                        placeholder="https://vimeo.com/123456789" disabled>
                                                    <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                                                </div>
                                                <div class="col-6 col-md-3">
                                                    <label class="form-label">@lang('course::text.release_day')</label>
                                                    <input type="number" name="release_day" class="form-control"
                                                        min="1" value="1">
                                                </div>
                                                <div class="col-12 mt-2">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="ti ti-upload"></i> @lang('course::text.upload_content')
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                {{-- Collapsible body: content list + assessment test --}}
                                <div class="collapse show" id="module-body-{{ $courseModule->id }}">

                                {{-- Content list (drag the handle to reorder) --}}
                                <div class="p-3 contents-sortable"
                                    data-reorder-url="{{ route('backend.courses.modules.contents.reorder', [$course->id, $courseModule->id]) }}">
                                    @forelse($courseModule->contents as $content)
                                        @php $accent = $contentColors[$content->type] ?? '#64748b'; @endphp
                                        <div class="content-item content-row" data-content-id="{{ $content->id }}">
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <div class="d-flex align-items-center min-w-0">
                                                    <i class="ti ti-grip-vertical content-drag-handle" role="button"
                                                        title="@lang('course::text.drag_to_reorder')"></i>
                                                    <span class="content-row__icon"
                                                        style="background:{{ $accent }}1a;color:{{ $accent }};">
                                                        <i
                                                            class="{{ $contentIcons[$content->type] ?? 'ti ti-file' }}"></i>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                                            <strong class="text-truncate">{{ $content->title }}</strong>
                                                            <span class="badge content-type-badge"
                                                                style="background:{{ $accent }}1a;color:{{ $accent }};">{{ ucfirst($content->type) }}</span>
                                                            @if ($content->source === 'vimeo')
                                                                <span class="badge bg-primary-subtle text-primary"><i
                                                                        class="ti ti-brand-vimeo"></i>
                                                                    @lang('course::text.source_vimeo')</span>
                                                            @endif
                                                        </div>
                                                        <small class="text-muted">
                                                            <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'):
                                                            {{ $content->release_day }}
                                                            @if ($content->source === 'vimeo')
                                                                · <a href="{{ $content->external_url }}" target="_blank"
                                                                    rel="noopener">@lang('course::text.vimeo_url')</a>
                                                            @else
                                                                · {{ $humanSize($content->size_bytes) }}
                                                            @endif
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="d-flex gap-1 flex-shrink-0">
                                                    <button class="btn btn-outline-primary btn-sm" type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#edit-content-{{ $content->id }}"
                                                        title="{{ __('course::text.edit_content') }}">
                                                        <i class="ti ti-pencil"></i>
                                                    </button>
                                                    <form
                                                        action="{{ route('backend.courses.modules.contents.destroy', [$course->id, $courseModule->id, $content->id]) }}"
                                                        method="POST"
                                                        onsubmit="return confirm('{{ __('course::text.confirm_delete_content') }}');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                                            <i class="ti ti-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>

                                            {{-- Edit this content. Reuses the .content-* classes so the
                                    same type/source toggle script drives this form too. --}}
                                            <div class="collapse pb-3" id="edit-content-{{ $content->id }}">
                                                <div class="border rounded p-3 bg-light">
                                                    <form
                                                        action="{{ route('backend.courses.modules.contents.update', [$course->id, $courseModule->id, $content->id]) }}"
                                                        method="POST" enctype="multipart/form-data" data-file-optional>
                                                        @csrf
                                                        <div class="row g-2 align-items-end">
                                                            <div class="col-12 col-md-4">
                                                                <label class="form-label">@lang('course::text.content_title')</label>
                                                                {!! field_required('required') !!}
                                                                <input type="text" name="title" class="form-control"
                                                                    required value="{{ old('title', $content->title) }}">
                                                            </div>
                                                            <div class="col-12 col-md-3">
                                                                <label class="form-label">@lang('course::text.type')</label>
                                                                {!! field_required('required') !!}
                                                                <select name="type"
                                                                    class="form-select content-type-select" required>
                                                                    @foreach (['video', 'reel', 'audio', 'pdf', 'mindmap', 'notes'] as $t)
                                                                        <option value="{{ $t }}"
                                                                            @selected(old('type', $content->type) === $t)>
                                                                            @lang('course::text.type_' . $t)
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            <div class="col-12 col-md-2 content-source-wrap">
                                                                <label class="form-label">@lang('course::text.source')</label>
                                                                {!! field_required('required') !!}
                                                                <select name="source"
                                                                    class="form-select content-source-select" required>
                                                                    <option value="upload" @selected(old('source', $content->source) === 'upload')>
                                                                        @lang('course::text.source_upload')</option>
                                                                    <option value="vimeo" class="src-vimeo" @selected(old('source', $content->source) === 'vimeo')>
                                                                        @lang('course::text.source_vimeo')</option>
                                                                    <option value="markmap" class="src-markmap" @selected(old('source', $content->source) === 'markmap')>
                                                                        @lang('course::text.source_markmap')</option>
                                                                    <option value="text" class="src-text" @selected(old('source', $content->source) === 'text')>
                                                                        @lang('course::text.source_text')</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-12 col-md-5 content-file-wrap">
                                                                <label class="form-label">@lang('course::text.file')</label>
                                                                <input type="hidden" name="upload_token"
                                                                    class="content-upload-token">
                                                                <div class="content-uppy"></div>
                                                                @if ($content->source === 'upload' && $content->storage_path)
                                                                    <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                                                                        <a href="{{ route('backend.courses.modules.contents.preview', [$course->id, $courseModule->id, $content->id]) }}"
                                                                            target="_blank" rel="noopener"
                                                                            class="btn btn-outline-secondary btn-sm">
                                                                            <i class="ti ti-eye"></i> @lang('course::text.preview')
                                                                        </a>
                                                                        <small class="text-muted">@lang('course::text.keep_file_hint')</small>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            <div class="col-12 content-markmap-wrap" style="display:none;">
                                                                <label class="form-label">@lang('course::text.mindmap_outline')</label>
                                                                {!! field_required('required') !!}
                                                                <textarea name="body" rows="8"
                                                                    class="form-control content-markmap-input"
                                                                    disabled>{{ old('body', $content->body) }}</textarea>
                                                                <small class="text-muted">@lang('course::text.mindmap_outline_hint')</small>
                                                                <div class="mt-2 d-flex gap-2">
                                                                    <button type="button"
                                                                        class="btn btn-outline-secondary btn-sm content-markmap-preview-btn">
                                                                        <i class="ti ti-eye"></i>
                                                                        @lang('course::text.preview')
                                                                    </button>
                                                                    <button type="button"
                                                                        class="btn btn-outline-secondary btn-sm content-markmap-expand-btn">
                                                                        <i class="ti ti-arrows-maximize"></i>
                                                                        @lang('course::text.fullscreen')
                                                                    </button>
                                                                </div>
                                                            </div>
                                                            <div class="col-12 content-text-wrap" style="display:none;">
                                                                <label class="form-label">@lang('course::text.notes_text')</label>
                                                                {!! field_required('required') !!}
                                                                <textarea name="body" rows="8"
                                                                    class="form-control content-text-input"
                                                                    disabled>{{ old('body', $content->body) }}</textarea>
                                                                <small class="text-muted">@lang('course::text.notes_text_hint')</small>
                                                            </div>
                                                            <div class="col-12 col-md-5 content-vimeo-wrap"
                                                                style="display:none;">
                                                                <label class="form-label">@lang('course::text.vimeo_url')</label>
                                                                {!! field_required('required') !!}
                                                                <input type="text" name="vimeo_url"
                                                                    class="form-control content-vimeo-input"
                                                                    placeholder="https://vimeo.com/123456789"
                                                                    value="{{ old('vimeo_url', $content->external_url) }}"
                                                                    disabled>
                                                                <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                                                            </div>
                                                            <div class="col-6 col-md-3">
                                                                <label class="form-label">@lang('course::text.release_day')</label>
                                                                <input type="number" name="release_day"
                                                                    class="form-control" min="1"
                                                                    value="{{ old('release_day', $content->release_day) }}">
                                                            </div>
                                                            <div class="col-12 mt-2">
                                                                <button type="submit" class="btn btn-primary btn-sm">
                                                                    <i class="ti ti-device-floppy"></i> @lang('course::text.save_changes')
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-muted mb-0">@lang('course::text.no_content')</p>
                                    @endforelse
                                </div>

                                {{-- Module Assessment Test --}}
                                <div class="px-3 pb-3">
                                    @if ($courseModule->quiz)
                                        @php
                                            $mq = $courseModule->quiz;
                                            $mqPerAttempt = $mq->question_count
                                                ? min($mq->question_count, $mq->questions_count)
                                                : $mq->questions_count;
                                        @endphp
                                        <div
                                            class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <span
                                                    class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                                                    style="width:34px;height:34px;background:#eef2ff;color:#6366f1;">
                                                    <i class="ti ti-clipboard-check"></i>
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                                        <strong class="text-truncate">{{ $mq->title }}</strong>
                                                        <span
                                                            class="badge bg-info">{{ $mq->questions_count }} @lang('course::text.questions')</span>
                                                        <span class="badge bg-primary">{{ $mqPerAttempt }}
                                                            @lang('course::text.per_attempt')</span>
                                                        <span class="badge bg-light text-dark border">{{ $mq->pass_percentage }}%
                                                            @lang('course::text.pass_mark')</span>
                                                        <span
                                                            class="badge bg-{{ $mq->is_published ? 'success' : 'secondary' }}">
                                                            {{ $mq->is_published ? __('course::text.published') : __('course::text.draft') }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                <a href="{{ route('backend.courses.quizzes.questions.index', [$course->id, $mq->id]) }}"
                                                    class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1"
                                                    title="{{ __('course::text.manage_questions') }}">
                                                    <i class="ti ti-list-details"></i> @lang('course::text.manage_questions')
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        <div
                                            class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle"
                                            style="border-style:dashed !important;">
                                            <span class="text-muted small">
                                                <i class="ti ti-clipboard-off me-1"></i>@lang('course::text.no_module_quiz')
                                            </span>
                                            @can('edit_' . $module_name)
                                                <a href="#tab-assessments"
                                                    class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 js-add-assessment"
                                                    data-module-id="{{ $courseModule->id }}">
                                                    <i class="ti ti-plus"></i> @lang('course::text.add_assessment_test')
                                                </a>
                                            @endcan
                                        </div>
                                    @endif
                                </div>
                                </div>{{-- /module-body --}}
                            </div>
                        @empty
                            <div class="alert alert-info mb-0">
                                <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
                            </div>
                        @endforelse

                    </div>
                </div>
            </div>
        </div>
        {{-- /tab-modules --}}
        <div class="tab-pane fade" id="tab-reels" role="tabpanel">

            {{-- ── Reels ──────────────────────────────────────────────────────── --}}
            @php
                $reels = $course->modules->flatMap->contents->where('type', 'reel')->values();
                $moduleTitles = $course->modules->pluck('title', 'id');
            @endphp
            <div class="card mt-3">
                <x-backend.section-header :title="__('course::text.type_reel')" icon="ti ti-movie">
                    @if ($course->modules->isNotEmpty())
                        <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
                            data-bs-target="#add-reel-form">
                            <i class="ti ti-plus"></i> @lang('course::text.type_reel')
                        </button>
                    @endif
                </x-backend.section-header>

                <div class="card-body">
                    @if ($course->modules->isEmpty())
                        <div class="alert alert-info mb-0">
                            <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
                        </div>
                    @else
                        {{-- Upload a reel. Reuses the shared .content-* hooks so the same Uppy
                uploader + Vimeo toggle + submit-gating script drives this form.
                The chosen module sets the form action (the store route needs it). --}}
                        <div class="collapse mb-3" id="add-reel-form">
                            <div class="border rounded p-3 bg-light">
                                <form id="reel-upload-form" method="POST" enctype="multipart/form-data"
                                    action="{{ route('backend.courses.modules.contents.store', [$course->id, $course->modules->first()->id]) }}"
                                    data-action-template="{{ route('backend.courses.modules.contents.store', [$course->id, '__MODULE__']) }}">
                                    @csrf
                                    {{-- Type is fixed to reel; kept as a .content-type-select so the
                            toggle script shows the upload/Vimeo source options. --}}
                                    <select name="type" class="content-type-select d-none">
                                        <option value="reel" selected>reel</option>
                                    </select>

                                    <div class="row g-2 align-items-end">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label">@lang('course::text.content_title')</label>
                                            {!! field_required('required') !!}
                                            <input type="text" name="title" class="form-control" required
                                                value="{{ old('title') }}">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label">@lang('course::text.modules_and_content')</label>
                                            {!! field_required('required') !!}
                                            <select class="form-select reel-module-select" required>
                                                @foreach ($course->modules as $m)
                                                    <option value="{{ $m->id }}">{{ $m->position }}.
                                                        {{ $m->title }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-2 content-source-wrap">
                                            <label class="form-label">@lang('course::text.source')</label>
                                            {!! field_required('required') !!}
                                            <select name="source" class="form-select content-source-select" required>
                                                <option value="upload">@lang('course::text.source_upload')</option>
                                                <option value="vimeo">@lang('course::text.source_vimeo')</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-5 content-file-wrap">
                                            <label class="form-label">@lang('course::text.file')</label>
                                            {!! field_required('required') !!}
                                            <input type="hidden" name="upload_token" class="content-upload-token">
                                            <div class="content-uppy"></div>
                                        </div>
                                        <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
                                            <label class="form-label">@lang('course::text.vimeo_url')</label>
                                            {!! field_required('required') !!}
                                            <input type="text" name="vimeo_url"
                                                class="form-control content-vimeo-input"
                                                placeholder="https://vimeo.com/123456789" disabled>
                                            <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label">@lang('course::text.release_day')</label>
                                            <input type="number" name="release_day" class="form-control" min="1"
                                                value="1">
                                        </div>
                                        <div class="col-12 mt-2">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="ti ti-upload"></i> @lang('course::text.upload_content')
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Existing reels across the course --}}
                        @forelse($reels as $reel)
                            @php $accent = $contentColors['reel']; @endphp
                            <div class="content-row">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center min-w-0">
                                        <span class="content-row__icon"
                                            style="background:{{ $accent }}1a;color:{{ $accent }};">
                                            <i class="{{ $contentIcons['reel'] }}"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center flex-wrap gap-2">
                                                <strong class="text-truncate">{{ $reel->title }}</strong>
                                                @if ($reel->source === 'vimeo')
                                                    <span class="badge bg-primary-subtle text-primary"><i
                                                            class="ti ti-brand-vimeo"></i> @lang('course::text.source_vimeo')</span>
                                                @endif
                                            </div>
                                            <small class="text-muted">
                                                <i
                                                    class="ti ti-list-check me-1"></i>{{ $moduleTitles[$reel->course_module_id] ?? '—' }}
                                                · <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'):
                                                {{ $reel->release_day }}
                                                @if ($reel->source === 'vimeo')
                                                    · <a href="{{ $reel->external_url }}" target="_blank"
                                                        rel="noopener">@lang('course::text.vimeo_url')</a>
                                                @else
                                                    · {{ $humanSize($reel->size_bytes) }}
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-outline-primary btn-sm" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#edit-content-{{ $reel->id }}"
                                            title="{{ __('course::text.edit_content') }}">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        <form
                                            action="{{ route('backend.courses.modules.contents.destroy', [$course->id, $reel->course_module_id, $reel->id]) }}"
                                            method="POST"
                                            onsubmit="return confirm('{{ __('course::text.confirm_delete_content') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted mb-0">@lang('course::text.no_content')</p>
                        @endforelse
                    @endif
                </div>
            </div>


        </div>{{-- /tab-reels --}}
        <div class="tab-pane fade" id="tab-students" role="tabpanel">

            {{-- ── Enrolled Students ──────────────────────────────────────────── --}}
            <div class="card mt-3">
                <x-backend.section-header :title="__('course::text.enrolled_students')" icon="ti ti-users">
                    @can('add_enrollments')
                        @if ($availableStudents->isNotEmpty())
                            <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
                                data-bs-target="#enroll-student-form">
                                <i class="ti ti-user-plus"></i> @lang('course::text.enroll_student')
                            </button>
                        @endif
                    @endcan
                </x-backend.section-header>

                <div class="card-body">
                    @can('add_enrollments')
                        @if ($availableStudents->isNotEmpty())
                            <div class="collapse mb-4" id="enroll-student-form">
                                <div class="border rounded p-3 bg-light">
                                    <form action="{{ route('backend.enrollments.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                                        <input type="hidden" name="redirect" value="course">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-12 col-md-5">
                                                <label class="form-label">@lang('course::text.student')</label>
                                                {!! field_required('required') !!}
                                                <select name="student_id" class="form-select" required>
                                                    <option value="">{{ __('course::text.select_student') }}
                                                    </option>
                                                    @foreach ($availableStudents as $student)
                                                        <option value="{{ $student->id }}">
                                                            {{ $student->name }}
                                                            @if ($student->enrollment_number)
                                                                ({{ $student->enrollment_number }})
                                                            @endif
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label">@lang('course::text.started_at')</label>
                                                <input type="date" name="started_at" class="form-control"
                                                    value="{{ now()->toDateString() }}">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label">@lang('course::text.expires_at')</label>
                                                <input type="date" name="expires_at" class="form-control">
                                            </div>
                                            <input type="hidden" name="status" value="1">
                                            <div class="col-12 col-md-2">
                                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                                    <i class="ti ti-user-plus"></i> @lang('course::text.enroll')
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @endcan

                    @forelse($course->enrollments as $enrollment)
                        <div
                            class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2 enroll-row">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span
                                    class="enroll-avatar">{{ strtoupper(mb_substr($enrollment->student?->name ?? '?', 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <strong>{{ $enrollment->student?->name ?? '—' }}</strong>
                                    @if ($enrollment->student?->enrollment_number)
                                        <span
                                            class="badge bg-secondary ms-1">{{ $enrollment->student->enrollment_number }}</span>
                                    @endif
                                    {!! $enrollment->status_label !!}
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress" style="height:16px;width:120px;">
                                    @php $pct = $enrollment->progressPercent(); @endphp
                                    <div class="progress-bar bg-success" style="width: {{ $pct }}%;">
                                        {{ $pct }}%</div>
                                </div>
                                <a href="{{ route('backend.enrollments.show', $enrollment->id) }}"
                                    class="btn btn-info btn-sm" title="@lang('course::text.view_progress')">
                                    <i class="ti ti-eye"></i>
                                </a>
                                @can('delete_enrollments')
                                    <form action="{{ route('backend.enrollments.destroy', $enrollment->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('{{ __('course::text.confirm_unenroll') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect" value="course">
                                        <button class="btn btn-outline-danger btn-sm" title="@lang('course::text.unenroll')">
                                            <i class="ti ti-user-minus"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="alert alert-info mb-0">
                            <i class="ti ti-info-circle"></i> @lang('course::text.no_enrollments')
                        </div>
                    @endforelse
                </div>
            </div>

        </div>{{-- /tab-students --}}
        <div class="tab-pane fade" id="tab-assessments" role="tabpanel">

            {{-- ── Assessment Tests ───────────────────────────────────────────── --}}
            @php
                $moduleQuizzes = $course->modules->filter(fn($m) => $m->quiz);
                $finalQuizzes = $course->quizzes->whereNull('course_module_id');
                $noQuizModules = $course->modules->filter(fn($m) => !$m->quiz);

                // Effective questions a student sees per attempt (random subset, or all).
                $presented = fn($q) => $q->question_count
                    ? min($q->question_count, $q->questions_count)
                    : $q->questions_count;

                $allQuizzes = $moduleQuizzes->map(fn($m) => $m->quiz)->concat($finalQuizzes);
                $testCount = $allQuizzes->count();
                $publishedCount = $allQuizzes->where('is_published', true)->count();
                $totalQuestions = $allQuizzes->sum('questions_count');
                $perAttempt = $allQuizzes->sum($presented);
            @endphp
            <div class="card mt-3">
                <x-backend.section-header :title="__('course::text.assessment_tests')" icon="ti ti-clipboard-check">
                    @can('edit_' . $module_name)
                        <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
                            data-bs-target="#add-quiz-form">
                            <i class="ti ti-plus"></i> @lang('course::text.add_assessment_test')
                        </button>
                    @endcan
                </x-backend.section-header>

                <div class="card-body">
                    @can('edit_' . $module_name)
                        {{-- Add Assessment Test --}}
                        <div class="collapse mb-4" id="add-quiz-form">
                            <div class="border rounded p-3 bg-light">
                                @include('assessment::backend.partials.assessment-form', [
                                    'course' => $course,
                                    'quiz' => null,
                                    'moduleOptions' => $noQuizModules,
                                    'action' => route('backend.courses.quizzes.store', $course->id),
                                ])
                            </div>
                        </div>
                    @endcan

                    @if ($moduleQuizzes->isEmpty() && $finalQuizzes->isEmpty())
                        <div class="alert alert-info mb-0">
                            <i class="ti ti-info-circle"></i> @lang('course::text.no_quizzes')
                        </div>
                    @else
                        {{-- Summary tiles --}}
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-lg-3">
                                <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                                        style="width:40px;height:40px;background:#eef2ff;color:#6366f1;"><i
                                            class="ti ti-clipboard-check"></i></span>
                                    <span class="lh-sm"><strong class="d-block">{{ $testCount }}</strong><small
                                            class="text-muted">@lang('course::text.assessment_tests')</small></span>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                                        style="width:40px;height:40px;background:#ecfeff;color:#06b6d4;"><i
                                            class="ti ti-help"></i></span>
                                    <span class="lh-sm"><strong
                                            class="d-block">{{ $totalQuestions }}</strong><small
                                            class="text-muted">@lang('course::text.total_questions')</small></span>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                                        style="width:40px;height:40px;background:#fff7ed;color:#f97316;"><i
                                            class="ti ti-dice"></i></span>
                                    <span class="lh-sm"><strong class="d-block">{{ $perAttempt }}</strong><small
                                            class="text-muted">@lang('course::text.questions_per_attempt')</small></span>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="d-flex align-items-center gap-2 p-3 rounded border bg-light-subtle h-100">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                                        style="width:40px;height:40px;background:#ecfdf5;color:#10b981;"><i
                                            class="ti ti-list-check"></i></span>
                                    <span class="lh-sm"><strong
                                            class="d-block">{{ $moduleQuizzes->count() }}/{{ $course->modules->count() }}</strong><small
                                            class="text-muted">@lang('course::text.coverage')</small></span>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>@lang('course::text.assessment_test')</th>
                                        <th>@lang('course::text.scope')</th>
                                        <th class="text-center">@lang('course::text.questions')</th>
                                        <th class="text-center">@lang('course::text.per_attempt')</th>
                                        <th class="text-center">@lang('course::text.pass_mark')</th>
                                        <th class="text-center">@lang('course::text.time_limit')</th>
                                        <th class="text-center">@lang('course::text.status')</th>
                                        @can('edit_' . $module_name)
                                            <th class="text-end">@lang('course::text.action')</th>
                                        @endcan
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($moduleQuizzes as $m)
                                        @php $q = $m->quiz; @endphp
                                        <tr>
                                            <td><i
                                                    class="ti ti-clipboard-check text-primary me-1"></i>{{ $q->title }}
                                            </td>
                                            <td><span class="badge bg-light text-dark">{{ $m->position }}.
                                                    {{ $m->title }}</span></td>
                                            <td class="text-center"><span
                                                    class="badge bg-info">{{ $q->questions_count }}</span></td>
                                            <td class="text-center">
                                                <span class="badge bg-primary">{{ $presented($q) }}</span>
                                                @if ($presented($q) < $q->questions_count)
                                                    <small class="text-muted d-block">@lang('course::text.random_subset')</small>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ $q->pass_percentage }}%</td>
                                            <td class="text-center">
                                                {{ $q->time_limit_minutes ? $q->time_limit_minutes . ' ' . __('course::text.minutes') : '—' }}
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-{{ $q->is_published ? 'success' : 'secondary' }}">
                                                    {{ $q->is_published ? __('course::text.published') : __('course::text.draft') }}
                                                </span>
                                            </td>
                                            @can('edit_' . $module_name)
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('backend.courses.quizzes.questions.index', [$course->id, $q->id]) }}"
                                                        class="btn btn-outline-info btn-sm"
                                                        title="{{ __('course::text.manage_questions') }}">
                                                        <i class="ti ti-list-details"></i>
                                                    </a>
                                                    <button class="btn btn-outline-primary btn-sm" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#edit-quiz-{{ $q->id }}"
                                                        title="{{ __('course::text.edit_assessment_test') }}">
                                                        <i class="ti ti-pencil"></i>
                                                    </button>
                                                    <form
                                                        action="{{ route('backend.courses.quizzes.destroy', [$course->id, $q->id]) }}"
                                                        method="POST" class="d-inline"
                                                        onsubmit="return confirm('{{ __('course::text.confirm_delete_quiz') }}');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                                            title="{{ __('Delete') }}">
                                                            <i class="ti ti-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            @endcan
                                        </tr>
                                        @can('edit_' . $module_name)
                                            <tr class="collapse" id="edit-quiz-{{ $q->id }}">
                                                <td colspan="8" class="bg-light">
                                                    @include('assessment::backend.partials.assessment-form', [
                                                        'course' => $course,
                                                        'quiz' => $q,
                                                        'moduleOptions' => $noQuizModules->concat([$m])->sortBy('position'),
                                                        'action' => route('backend.courses.quizzes.update', [$course->id, $q->id]),
                                                    ])
                                                </td>
                                            </tr>
                                        @endcan
                                    @endforeach

                                    @foreach ($finalQuizzes as $q)
                                        <tr>
                                            <td><i class="ti ti-award text-warning me-1"></i>{{ $q->title }}</td>
                                            <td><span
                                                    class="badge bg-warning-subtle text-warning">@lang('course::text.course_level')</span>
                                            </td>
                                            <td class="text-center"><span
                                                    class="badge bg-info">{{ $q->questions_count }}</span></td>
                                            <td class="text-center">
                                                <span class="badge bg-primary">{{ $presented($q) }}</span>
                                                @if ($presented($q) < $q->questions_count)
                                                    <small class="text-muted d-block">@lang('course::text.random_subset')</small>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ $q->pass_percentage }}%</td>
                                            <td class="text-center">
                                                {{ $q->time_limit_minutes ? $q->time_limit_minutes . ' ' . __('course::text.minutes') : '—' }}
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-{{ $q->is_published ? 'success' : 'secondary' }}">
                                                    {{ $q->is_published ? __('course::text.published') : __('course::text.draft') }}
                                                </span>
                                            </td>
                                            @can('edit_' . $module_name)
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('backend.courses.quizzes.questions.index', [$course->id, $q->id]) }}"
                                                        class="btn btn-outline-info btn-sm"
                                                        title="{{ __('course::text.manage_questions') }}">
                                                        <i class="ti ti-list-details"></i>
                                                    </a>
                                                    <button class="btn btn-outline-primary btn-sm" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#edit-quiz-{{ $q->id }}"
                                                        title="{{ __('course::text.edit_assessment_test') }}">
                                                        <i class="ti ti-pencil"></i>
                                                    </button>
                                                    <form
                                                        action="{{ route('backend.courses.quizzes.destroy', [$course->id, $q->id]) }}"
                                                        method="POST" class="d-inline"
                                                        onsubmit="return confirm('{{ __('course::text.confirm_delete_quiz') }}');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                                            title="{{ __('Delete') }}">
                                                            <i class="ti ti-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            @endcan
                                        </tr>
                                        @can('edit_' . $module_name)
                                            <tr class="collapse" id="edit-quiz-{{ $q->id }}">
                                                <td colspan="8" class="bg-light">
                                                    @include('assessment::backend.partials.assessment-form', [
                                                        'course' => $course,
                                                        'quiz' => $q,
                                                        'moduleOptions' => $noQuizModules->sortBy('position'),
                                                        'action' => route('backend.courses.quizzes.update', [$course->id, $q->id]),
                                                    ])
                                                </td>
                                            </tr>
                                        @endcan
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fw-semibold border-top">
                                        <td colspan="2" class="text-end">@lang('course::text.total'):</td>
                                        <td class="text-center"><span class="badge bg-dark">{{ $totalQuestions }}</span>
                                        </td>
                                        <td class="text-center"><span
                                                class="badge bg-primary">{{ $perAttempt }}</span></td>
                                        <td colspan="{{ auth()->user()?->can('edit_' . $module_name) ? 4 : 3 }}"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        @if ($noQuizModules->isNotEmpty())
                            <p class="text-muted fs-12 mt-2 mb-0">
                                <i class="ti ti-info-circle"></i>
                                @lang('course::text.modules_without_quiz', ['count' => $noQuizModules->count()])
                            </p>
                        @endif
                    @endif
                </div>
            </div>

            {{-- ── Assessment Test retakes ────────────────────────────────────── --}}
            @if ($course->quizzes->isNotEmpty())
                <div class="card mt-3">
                    <x-backend.section-header :title="__('course::text.retake_assignments')" icon="ti ti-refresh" />

                    <div class="card-body">
                        @can('edit_' . $module_name)
                            @if ($course->enrollments->isNotEmpty())
                                {{-- Grant a retake --}}
                                <form action="{{ route('backend.courses.quiz-retakes.store', $course->id) }}" method="POST"
                                    class="row g-2 align-items-end mb-4">
                                    @csrf
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-muted">@lang('course::text.assessment_test')</label>
                                        <select name="module_assessment_id" class="form-select form-select-sm" required>
                                            <option value="">{{ __('Select') }}…</option>
                                            @foreach ($course->quizzes->sortBy('course_module_id') as $q)
                                                <option value="{{ $q->id }}">{{ $q->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-muted">@lang('course::text.student')</label>
                                        <select name="student_id" class="form-select form-select-sm" required>
                                            <option value="">{{ __('Select') }}…</option>
                                            @foreach ($course->enrollments->sortBy(fn($e) => $e->student?->name) as $enrollment)
                                                @if ($enrollment->student)
                                                    <option value="{{ $enrollment->student->id }}">
                                                        {{ $enrollment->student->name }}@if ($enrollment->student->enrollment_number)
                                                            ({{ $enrollment->student->enrollment_number }})
                                                        @endif
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label text-muted">@lang('course::text.note') <span
                                                class="text-muted">({{ __('optional') }})</span></label>
                                        <input type="text" name="note" maxlength="255"
                                            class="form-control form-control-sm" placeholder="@lang('course::text.retake_note_ph')">
                                    </div>
                                    <div class="col-12 col-md-1">
                                        <button type="submit"
                                            class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                                            <i class="ti ti-plus"></i>@lang('course::text.grant')
                                        </button>
                                    </div>
                                </form>
                            @endif
                        @endcan

                        {{-- Outstanding grants --}}
                        @if ($retakeGrants->isEmpty())
                            <div class="alert alert-light border mb-0">
                                <i class="ti ti-info-circle"></i> @lang('course::text.no_pending_retakes')
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>@lang('course::text.student')</th>
                                            <th>@lang('course::text.assessment_test')</th>
                                            <th>@lang('course::text.granted_by')</th>
                                            <th>@lang('course::text.granted_on')</th>
                                            <th class="text-end">@lang('course::text.action')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($retakeGrants as $grant)
                                            <tr>
                                                <td>
                                                    <i
                                                        class="ti ti-user me-1 text-muted"></i>{{ $grant->student?->name ?? '—' }}
                                                    @if ($grant->student?->enrollment_number)
                                                        <small
                                                            class="text-muted">({{ $grant->student->enrollment_number }})</small>
                                                    @endif
                                                </td>
                                                <td>{{ $grant->quiz?->title ?? '—' }}</td>
                                                <td>
                                                    <span
                                                        class="badge bg-{{ $grant->granted_by_type === 'trainer' ? 'info' : 'secondary' }}">{{ ucfirst($grant->granted_by_type) }}</span>
                                                    {{ $grant->granted_by_name }}
                                                    @if ($grant->note)
                                                        <i class="ti ti-message-2 ms-1 text-muted"
                                                            title="{{ $grant->note }}"></i>
                                                    @endif
                                                </td>
                                                <td>{{ $grant->created_at?->format('d M Y, g:i A') }}</td>
                                                <td class="text-end">
                                                    @can('edit_' . $module_name)
                                                        <form
                                                            action="{{ route('backend.courses.quiz-retakes.destroy', $grant->id) }}"
                                                            method="POST"
                                                            onsubmit="return confirm('{{ __('course::text.confirm_revoke_retake') }}');"
                                                            class="d-inline">
                                                            @csrf @method('DELETE')
                                                            <button type="submit"
                                                                class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                                                                <i class="ti ti-x"></i>@lang('course::text.revoke')
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>{{-- /tab-assessments --}}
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
    <style>
        /* Dark canvas for the mind-map preview; markmap node labels render as
           HTML, so a light foreground colour is enough to read them. */
        .content-markmap-preview {
            background: #0f172a;
            border-color: #1e293b !important;
            color: #e2e8f0;
        }

        /* markmap tints each label with its branch colour, which is unreadable
           on the dark canvas — force every node label to a light foreground.
           The coloured branch lines/circles are SVG strokes and keep their hue. */
        .content-markmap-preview-svg foreignObject,
        .content-markmap-preview-svg foreignObject * {
            color: #e2e8f0 !important;
        }

        .content-markmap-preview-svg foreignObject a {
            color: #fb923c !important;
        }

        /* Native-fullscreen outline editor: the wrap fills the screen and the
           textarea grows to take all the room left under its label/toolbar. */
        .content-markmap-wrap:fullscreen {
            background: #fff;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            overflow: auto;
        }

        .content-markmap-wrap:fullscreen .content-markmap-input {
            flex: 1 1 auto;
            height: auto !important;
            resize: none;
        }

        .content-uppy {
            margin-top: 2px;
            --uppy-accent: #f97316;
            --uppy-accent-soft: #fff7ed;
        }

        .content-uppy .uppy-Dashboard-inner {
            width: 100% !important;
            min-height: 240px;
            border: 0;
            border-radius: 14px;
            background: linear-gradient(180deg, #fafbff 0%, #f4f6fb 100%);
        }

        /* Drop area: dashed, rounded, lifts on hover/drag */
        .content-uppy .uppy-Dashboard-AddFiles {
            margin: 12px;
            border: 2px dashed #d4d9e6;
            border-radius: 12px;
            background: #fff;
            transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
        }

        .content-uppy .uppy-Dashboard-inner:hover .uppy-Dashboard-AddFiles,
        .content-uppy .uppy-Dashboard--isDraggingOver .uppy-Dashboard-AddFiles {
            border-color: var(--uppy-accent);
            background: var(--uppy-accent-soft);
            box-shadow: 0 6px 18px -10px rgba(249, 115, 22, .55);
        }

        /* Cloud-upload glyph above the prompt */
        .content-uppy .uppy-Dashboard-AddFiles-title::before {
            content: "";
            display: block;
            width: 46px;
            height: 46px;
            margin: 0 auto 12px;
            background: var(--uppy-accent);
            border-radius: 50%;
            -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/%3E%3Cpolyline points='17 8 12 3 7 8'/%3E%3Cline x1='12' y1='3' x2='12' y2='15'/%3E%3C/svg%3E") center / 22px no-repeat;
            mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/%3E%3Cpolyline points='17 8 12 3 7 8'/%3E%3Cline x1='12' y1='3' x2='12' y2='15'/%3E%3C/svg%3E") center / 22px no-repeat;
            opacity: .95;
        }

        .content-uppy .uppy-Dashboard-AddFiles-title {
            font-size: 15px;
            font-weight: 600;
            color: #334155;
        }

        /* "browse files" link in brand colour */
        .content-uppy .uppy-Dashboard-browse {
            color: var(--uppy-accent);
            font-weight: 600;
            text-decoration: none;
            border-bottom: 1px solid transparent;
        }

        .content-uppy .uppy-Dashboard-browse:hover,
        .content-uppy .uppy-Dashboard-browse:focus {
            border-bottom-color: var(--uppy-accent);
        }

        .content-uppy .uppy-Dashboard-note {
            color: #94a3b8;
            font-size: 12px;
        }

        /* Match Uppy's primary actions to the brand */
        .content-uppy .uppy-StatusBar-actionBtn--upload,
        .content-uppy .uppy-Dashboard-Item-action--copyLink:hover {
            background-color: var(--uppy-accent);
        }

        .content-uppy .uppy-StatusBar.is-uploading .uppy-StatusBar-progress {
            background-color: var(--uppy-accent);
        }

        .min-w-0 {
            min-width: 0;
        }

        /* ── Course hero ─────────────────────────────────────────────── */
        .course-hero__cover {
            flex: 0 0 240px;
            max-width: 240px;
        }

        .course-hero__cover img,
        .course-hero__cover-empty {
            width: 100%;
            aspect-ratio: 16 / 10;
            object-fit: cover;
            border-radius: 12px;
            display: block;
        }

        .course-hero__cover-empty {
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%);
            color: #a5b4fc;
            font-size: 48px;
        }

        .course-hero__title {
            font-weight: 700;
            color: #1f2937;
        }

        @media (max-width: 991px) {
            .course-hero__cover {
                max-width: 100%;
                flex-basis: auto;
            }
        }

        /* Stat chips */
        .course-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .course-stat {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border: 1px solid #eef0f5;
            border-radius: 12px;
            background: #fff;
            min-width: 140px;
        }

        .course-stat__icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            font-size: 18px;
            flex: 0 0 auto;
        }

        .course-stat strong {
            display: block;
            font-size: 18px;
            line-height: 1.1;
            color: #1f2937;
        }

        .course-stat small {
            color: #8b90a0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        /* ── Module cards ────────────────────────────────────────────── */
        .module-card {
            border: 1px solid #e9eaf2;
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
        }

        .module-card.sortable-ghost {
            opacity: .5;
        }

        .module-card__head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: linear-gradient(0deg, #fbfbfe, #f7f7fc);
            border-bottom: 1px solid #eef0f7;
        }

        /* Chevron icon (ti-chevron-up / ti-chevron-down) is swapped in JS on collapse. */

        .module-card__num {
            flex: 0 0 28px;
            height: 28px;
            margin-right: 10px;
            display: grid;
            place-items: center;
            background: #362F75;
            color: #fff;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
        }

        .module-drag-handle,
        .content-drag-handle {
            color: #b9bccb;
            cursor: grab;
            margin-right: 8px;
            flex: 0 0 auto;
        }

        .module-drag-handle:hover,
        .content-drag-handle:hover {
            color: #6b7280;
        }

        .module-kind {
            font-weight: 600;
        }

        .module-kind--theory {
            background: #eef2ff;
            color: #4f46e5;
        }

        .module-kind--practical {
            background: #ecfdf5;
            color: #059669;
        }

        .module-kind--live {
            background: #fef2f2;
            color: #dc2626;
        }

        .module-kind--assessment {
            background: #fff7ed;
            color: #ea580c;
        }

        /* ── Content rows ────────────────────────────────────────────── */
        .content-row {
            padding: 10px 4px;
            border-bottom: 1px solid #f1f2f7;
        }

        .content-row:last-child {
            border-bottom: 0;
        }

        .content-row.sortable-ghost {
            opacity: .5;
        }

        .content-row__icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            margin-right: 12px;
            display: grid;
            place-items: center;
            font-size: 18px;
            flex: 0 0 auto;
        }

        .content-type-badge {
            font-weight: 600;
        }

        /* ── Enrolled students ───────────────────────────────────────── */
        .enroll-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            background: #ecebf3;
            color: #362F75;
            font-weight: 700;
            font-size: 14px;
        }
    </style>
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

    <script src="{{ asset('assets/plugins/uppy/uppy.min.js') }}"></script>
    <script>
        /**
         * Per-content-form behaviour:
         *  - toggle file-upload vs Vimeo-link inputs (Vimeo only for video/reel),
         *  - drive a chunked Uppy (S3-multipart → our private-disk endpoints) uploader,
         *  - gate the submit button until a required upload has completed.
         * Uppy is initialised lazily when a form's collapse opens.
         */
        (function() {
            var meta = document.querySelector('meta[name="csrf-token"]');
            var CSRF = meta ? meta.getAttribute('content') : '';
            var MP_BASE = @json(url('admin/chunk-upload/multipart'));
            var CREATE_URL = @json(route('backend.chunk-upload.create'));
            var MAX_BYTES = 512000 * 1024; // 500 MB
            var Bundle = window.Uppy || {};
            var UppyCore = Bundle.Uppy,
                Dashboard = Bundle.Dashboard,
                AwsS3 = Bundle.AwsS3;

            function jsonHeaders() {
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF
                };
            }

            // Enable/disable a form's submit based on source + upload state.
            function updateSubmit(form) {
                var submit = form.querySelector('button[type="submit"]');
                if (!submit) return;
                var source = form.querySelector('.content-source-select');
                var tokenEl = form.querySelector('.content-upload-token');
                var fileOptional = form.hasAttribute('data-file-optional');

                if (source && (source.value === 'vimeo' || source.value === 'markmap' || source.value === 'text')) {
                    // Vimeo link / interactive outline / typed notes need no file upload.
                    submit.disabled = false;
                    return;
                }
                if (form._uppyUploading) {
                    submit.disabled = true;
                    return;
                }
                if (fileOptional) {
                    submit.disabled = false;
                    return;
                } // edit: keep existing file
                submit.disabled = !(tokenEl && tokenEl.value); // add: a new upload is required
            }

            // Lazily create one Uppy instance per form (once).
            function initUppy(form) {
                if (form._uppyInited || !UppyCore || !AwsS3 || !Dashboard) return;
                var mount = form.querySelector('.content-uppy');
                var tokenEl = form.querySelector('.content-upload-token');
                if (!mount || !tokenEl) return;
                form._uppyInited = true;

                var uppy = new UppyCore({
                    autoProceed: true,
                    restrictions: {
                        maxNumberOfFiles: 1,
                        maxFileSize: MAX_BYTES
                    },
                });

                uppy.use(Dashboard, {
                    inline: true,
                    target: mount,
                    height: 240,
                    proudlyDisplayPoweredByUppy: false,
                    showProgressDetails: true,
                    note: 'Up to 500 MB · large files upload in chunks and resume on interruption.',
                });

                uppy.use(AwsS3, {
                    shouldUseMultipart: function() {
                        return true;
                    },
                    getChunkSize: function() {
                        return 5 * 1024 * 1024;
                    }, // 5 MB parts
                    createMultipartUpload: function(file) {
                        return fetch(CREATE_URL, {
                                method: 'POST',
                                headers: jsonHeaders(),
                                body: JSON.stringify({
                                    filename: file.name,
                                    type: file.type
                                }),
                            }).then(function(r) {
                                return r.json();
                            })
                            .then(function(d) {
                                return {
                                    uploadId: d.uploadId,
                                    key: d.key
                                };
                            });
                    },
                    signPart: function(file, data) {
                        return fetch(MP_BASE + '/' + data.uploadId + '/' + data.partNumber, {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF
                            },
                        }).then(function(r) {
                            return r.json();
                        });
                    },
                    listParts: function(file, data) {
                        return fetch(MP_BASE + '/' + data.uploadId, {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF
                            },
                        }).then(function(r) {
                            return r.json();
                        });
                    },
                    completeMultipartUpload: function(file, data) {
                        return fetch(MP_BASE + '/' + data.uploadId + '/complete', {
                                method: 'POST',
                                headers: jsonHeaders(),
                                body: JSON.stringify({
                                    parts: data.parts
                                }),
                            }).then(function(r) {
                                return r.json();
                            })
                            .then(function(d) {
                                tokenEl.value = data.uploadId;
                                return {
                                    location: d.location
                                };
                            });
                    },
                    abortMultipartUpload: function(file, data) {
                        return fetch(MP_BASE + '/' + data.uploadId, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF
                            },
                        }).then(function() {});
                    },
                });

                uppy.on('file-added', function() {
                    tokenEl.value = '';
                    form._uppyUploading = true;
                    updateSubmit(form);
                });
                uppy.on('upload', function() {
                    form._uppyUploading = true;
                    updateSubmit(form);
                });
                uppy.on('complete', function() {
                    form._uppyUploading = false;
                    updateSubmit(form);
                });
                uppy.on('upload-error', function() {
                    form._uppyUploading = false;
                    updateSubmit(form);
                });
                uppy.on('error', function() {
                    form._uppyUploading = false;
                    updateSubmit(form);
                });
                uppy.on('file-removed', function() {
                    tokenEl.value = '';
                    form._uppyUploading = false;
                    updateSubmit(form);
                });

                form._uppy = uppy;
            }

            // ── File ⇄ Vimeo toggle (Vimeo only for video/reel) ───────────────────
            document.querySelectorAll('form .content-type-select').forEach(function(typeSelect) {
                var form = typeSelect.closest('form');
                var sourceWrap = form.querySelector('.content-source-wrap');
                var source = form.querySelector('.content-source-select');
                var fileWrap = form.querySelector('.content-file-wrap');
                var vimeoWrap = form.querySelector('.content-vimeo-wrap');
                var vimeoInput = form.querySelector('.content-vimeo-input');
                var vimeoOpt = source ? source.querySelector('.src-vimeo') : null;
                var markmapOpt = source ? source.querySelector('.src-markmap') : null;
                var markmapWrap = form.querySelector('.content-markmap-wrap');
                var markmapInput = form.querySelector('.content-markmap-input');
                var textOpt = source ? source.querySelector('.src-text') : null;
                var textWrap = form.querySelector('.content-text-wrap');
                var textInput = form.querySelector('.content-text-input');

                function sync() {
                    var type = typeSelect.value;
                    var isVideo = ['video', 'reel'].includes(type);
                    var isMindmap = type === 'mindmap';
                    var isNotes = type === 'notes';

                    // Each alternate source applies to one content family only.
                    if (vimeoOpt) vimeoOpt.hidden = !isVideo;
                    if (markmapOpt) markmapOpt.hidden = !isMindmap;
                    if (textOpt) textOpt.hidden = !isNotes;
                    // Reset to plain upload when the current source isn't valid here.
                    if (source.value === 'vimeo' && !isVideo) source.value = 'upload';
                    if (source.value === 'markmap' && !isMindmap) source.value = 'upload';
                    if (source.value === 'text' && !isNotes) source.value = 'upload';

                    // The source picker only matters when there's a real choice.
                    sourceWrap.style.display = (isVideo || isMindmap || isNotes) ? '' : 'none';

                    var useVimeo = isVideo && source.value === 'vimeo';
                    var useMarkmap = isMindmap && source.value === 'markmap';
                    var useText = isNotes && source.value === 'text';

                    fileWrap.style.display = (useVimeo || useMarkmap || useText) ? 'none' : '';
                    vimeoWrap.style.display = useVimeo ? '' : 'none';
                    vimeoInput.disabled = !useVimeo;
                    vimeoInput.required = useVimeo;
                    if (markmapWrap) {
                        markmapWrap.style.display = useMarkmap ? '' : 'none';
                        markmapInput.disabled = !useMarkmap;
                        markmapInput.required = useMarkmap;
                    }
                    if (textWrap) {
                        textWrap.style.display = useText ? '' : 'none';
                        textInput.disabled = !useText;
                        textInput.required = useText;
                    }
                    updateSubmit(form);
                }

                typeSelect.addEventListener('change', sync);
                source.addEventListener('change', sync);
                sync();
            });

            // ── Init Uppy when a content form's collapse opens ────────────────────
            document.querySelectorAll('.collapse').forEach(function(col) {
                if (!col.querySelector('.content-uppy')) return;
                col.addEventListener('shown.bs.collapse', function() {
                    col.querySelectorAll('form').forEach(function(form) {
                        if (form.querySelector('.content-uppy')) {
                            initUppy(form);
                            updateSubmit(form);
                        }
                    });
                });
            });
        })();
    </script>
    <script src="{{ asset('assets/plugins/sortablejs/Sortable.min.js') }}"></script>
    <script>
        (function() {
            var token = document.querySelector('meta[name="csrf-token"]');
            token = token ? token.getAttribute('content') : '';

            // POST the new order to the given endpoint; revert visual state on failure.
            function persist(url, order, onError) {
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        order: order
                    }),
                }).then(function(res) {
                    if (!res.ok) throw new Error('Reorder failed (' + res.status + ')');
                }).catch(function(e) {
                    if (typeof onError === 'function') onError(e);
                    // Re-sync the page so the UI never lies about persisted order.
                    window.location.reload();
                });
            }

            // Renumber the visible "1. 2. 3." labels after a module drag.
            function renumberModules(container) {
                container.querySelectorAll(':scope > .module-item .module-position')
                    .forEach(function(el, i) {
                        el.textContent = i + 1;
                    });
            }

            // ── Modules ───────────────────────────────────────────────────────
            var modulesEl = document.getElementById('modules-sortable');
            if (modulesEl && window.Sortable) {
                Sortable.create(modulesEl, {
                    handle: '.module-drag-handle',
                    draggable: '.module-item',
                    animation: 150,
                    ghostClass: 'bg-light',
                    onEnd: function() {
                        var order = Array.prototype.map.call(
                            modulesEl.querySelectorAll(':scope > .module-item'),
                            function(el) {
                                return parseInt(el.dataset.moduleId, 10);
                            }
                        );
                        renumberModules(modulesEl);
                        persist(modulesEl.dataset.reorderUrl, order);
                    },
                });
            }

            // ── Content within each module ────────────────────────────────────
            if (window.Sortable) {
                document.querySelectorAll('.contents-sortable').forEach(function(listEl) {
                    Sortable.create(listEl, {
                        handle: '.content-drag-handle',
                        draggable: '.content-item',
                        animation: 150,
                        ghostClass: 'bg-light',
                        onEnd: function() {
                            var order = Array.prototype.map.call(
                                listEl.querySelectorAll(':scope > .content-item'),
                                function(el) {
                                    return parseInt(el.dataset.contentId, 10);
                                }
                            );
                            persist(listEl.dataset.reorderUrl, order);
                        },
                    });
                });
            }
        })();
    </script>
    <script>
        // Point the reel-upload form at the store route of the chosen module
        // (the route carries the module id, which a single static action can't).
        (function() {
            var form = document.getElementById('reel-upload-form');
            if (!form) return;
            var select = form.querySelector('.reel-module-select');
            var template = form.getAttribute('data-action-template');
            if (!select || !template) return;

            function apply() {
                form.setAttribute('action', template.replace('__MODULE__', select.value));
            }
            select.addEventListener('change', apply);
            apply();
        })();
    </script>

    {{-- Collapse / expand every module body at once. --}}
    <script>
        (function() {
            var btn = document.getElementById('modules-collapse-all');
            if (!btn) return;

            var label = btn.querySelector('.label');
            var icon = btn.querySelector('.ti');
            var collapseLabel = btn.getAttribute('data-collapse-label');
            var expandLabel = btn.getAttribute('data-expand-label');

            function bodies() {
                return document.querySelectorAll('#modules-sortable [id^="module-body-"]');
            }

            // Reflect "are all currently expanded?" onto the button's mode.
            function syncButton() {
                var all = bodies();
                if (!all.length) return;
                var anyOpen = Array.prototype.some.call(all, function(el) {
                    return el.classList.contains('show');
                });
                if (label) label.textContent = anyOpen ? collapseLabel : expandLabel;
                if (icon) icon.className = 'ti ' + (anyOpen ? 'ti-chevrons-up' : 'ti-chevrons-down');
            }

            btn.addEventListener('click', function() {
                var all = bodies();
                if (!all.length) return;
                // If anything is open, collapse everything; otherwise expand all.
                var collapse = Array.prototype.some.call(all, function(el) {
                    return el.classList.contains('show');
                });
                Array.prototype.forEach.call(all, function(el) {
                    var instance = bootstrap.Collapse.getOrCreateInstance(el, {
                        toggle: false
                    });
                    collapse ? instance.hide() : instance.show();
                });
            });

            // Swap a single module's chevron: up when open, down when closed.
            function setToggleIcon(bodyEl, open) {
                var toggle = document.querySelector(
                    '.module-collapse-toggle[data-bs-target="#' + bodyEl.id + '"]');
                if (!toggle) return;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                var i = toggle.querySelector('.ti');
                if (i) i.className = 'ti ' + (open ? 'ti-chevron-up' : 'ti-chevron-down');
            }

            // Keep the "collapse all" button and each chevron in step when a
            // single module is toggled on its own (or via collapse-all).
            document.querySelectorAll('#modules-sortable [id^="module-body-"]').forEach(function(el) {
                el.addEventListener('shown.bs.collapse', function() {
                    syncButton();
                    setToggleIcon(el, true);
                });
                el.addEventListener('hidden.bs.collapse', function() {
                    syncButton();
                    setToggleIcon(el, false);
                });
            });

            syncButton();
        })();
    </script>

    {{-- Mind-map outline preview (markmap), opened in a popup from any outline editor. --}}
    <script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>
    <script>
        // Clicking an outline editor's "Preview" button opens a shared popup and
        // renders the outline as an interactive markmap. The outline is parsed
        // server-side by the same service the portal uses, so the preview is
        // faithful to what students will see.
        (function() {
            var PREVIEW_URL = @json(route('backend.courses.mindmap-preview'));
            var token = document.querySelector('meta[name="csrf-token"]');
            token = token ? token.getAttribute('content') : '';

            var modalEl = document.getElementById('markmap-preview-modal');
            if (!modalEl || !window.markmap || !window.markmap.Markmap || !window.bootstrap) {
                return; // markmap/bootstrap assets failed to load — leave the textarea as-is.
            }

            var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            var svg = modalEl.querySelector('.content-markmap-preview-svg');
            var mm = null;            // markmap instance, created on first render
            var activeInput = null;   // outline textarea of the editor that opened the popup
            var activeTitle = null;

            // Fetch the node tree for an outline + title from the server.
            function fetchTree(body, title) {
                return fetch(PREVIEW_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        body: body,
                        title: title
                    }),
                }).then(function(res) {
                    if (!res.ok) throw new Error('Preview failed (' + res.status + ')');
                    return res.json();
                }).then(function(json) {
                    return json.tree;
                });
            }

            function render() {
                if (!activeInput) return;
                fetchTree(activeInput.value, activeTitle ? activeTitle.value : '')
                    .then(function(tree) {
                        if (!mm) {
                            mm = window.markmap.Markmap.create(svg, {
                                autoFit: true,
                                duration: 250,
                                spacingVertical: 8,
                                spacingHorizontal: 80,
                                paddingX: 16,
                            }, tree);
                        } else {
                            mm.setData(tree);
                        }
                        // Re-fit once layout settles — the first render can
                        // measure the canvas before it has its final size.
                        setTimeout(function() {
                            if (mm) mm.fit();
                        }, 80);
                    })
                    .catch(function() {/* transient — keep the last good render */});
            }

            document.querySelectorAll('.content-markmap-preview-btn').forEach(function(btn) {
                var wrap = btn.closest('.content-markmap-wrap');
                var form = btn.closest('form');
                if (!wrap || !form) return;

                var input = wrap.querySelector('.content-markmap-input');
                if (!input) return;
                var titleInput = form.querySelector('input[name="title"]');

                btn.addEventListener('click', function() {
                    activeInput = input;
                    activeTitle = titleInput;
                    modal.show();
                });
            });

            // Render once the popup is fully shown, when the SVG has its final size.
            modalEl.addEventListener('shown.bs.modal', render);

            // Toggle the popup between windowed and full-screen, refitting the
            // markmap to the new canvas size each time.
            var dialog = modalEl.querySelector('.modal-dialog');
            var fsBtn = modalEl.querySelector('.markmap-fullscreen-btn');
            if (dialog && fsBtn) {
                fsBtn.addEventListener('click', function() {
                    var full = dialog.classList.toggle('modal-fullscreen');
                    fsBtn.querySelector('i').className =
                        full ? 'ti ti-arrows-minimize' : 'ti ti-arrows-maximize';
                    setTimeout(function() {
                        if (mm) mm.fit();
                    }, 80);
                });
                // Always reopen windowed.
                modalEl.addEventListener('hidden.bs.modal', function() {
                    dialog.classList.remove('modal-fullscreen');
                    fsBtn.querySelector('i').className = 'ti ti-arrows-maximize';
                });
            }

            // Expand the outline editor itself to native full screen, so there is
            // room to write long outlines. Escape (or the button) exits.
            var FS_OPEN = @json(__('course::text.fullscreen'));
            var FS_EXIT = @json(__('course::text.exit_fullscreen'));
            var expandButtons = document.querySelectorAll('.content-markmap-expand-btn');
            expandButtons.forEach(function(btn) {
                var wrap = btn.closest('.content-markmap-wrap');
                if (!wrap) return;

                btn.addEventListener('click', function() {
                    if (document.fullscreenElement === wrap) {
                        document.exitFullscreen();
                    } else if (wrap.requestFullscreen) {
                        wrap.requestFullscreen();
                    }
                });
            });

            // Keep every expand button's label/icon in sync with the actual
            // fullscreen state (the event reliably fires on the document).
            document.addEventListener('fullscreenchange', function() {
                expandButtons.forEach(function(btn) {
                    var wrap = btn.closest('.content-markmap-wrap');
                    var full = wrap && document.fullscreenElement === wrap;
                    btn.querySelector('i').className =
                        full ? 'ti ti-arrows-minimize' : 'ti ti-arrows-maximize';
                    btn.lastChild.textContent = ' ' + (full ? FS_EXIT : FS_OPEN);
                });
            });
        })();
    </script>
@endpush
