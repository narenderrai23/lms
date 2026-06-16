@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            @if (Route::has("backend.$module_name.trashed"))
                @can('restore_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.trashed") }}"
                           class="btn btn-white d-flex align-items-center">
                            <i class="ti ti-trash me-2"></i>{{ __('Trashed') }}
                        </a>
                    </div>
                @endcan
            @endif

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.create") }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@php
    // Type → Tabler icon (same mapping used in the student portal).
    $contentIcons = [
        'video'   => 'ti ti-player-play',
        'reel'    => 'ti ti-movie',
        'audio'   => 'ti ti-volume',
        'pdf'     => 'ti ti-file-text',
        'ppt'     => 'ti ti-presentation',
        'mindmap' => 'ti ti-sitemap',
        'notes'   => 'ti ti-file-text',
    ];

    // Type → accent colour for the content row icon chip.
    $contentColors = [
        'video'   => '#6366f1',
        'reel'    => '#ec4899',
        'audio'   => '#f59e0b',
        'pdf'     => '#ef4444',
        'ppt'     => '#f97316',
        'mindmap' => '#10b981',
        'notes'   => '#0ea5e9',
    ];

    $humanSize = function ($bytes) {
        if (! $bytes) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / (1024 ** $i), 1).' '.$units[$i];
    };

    // Header stats (relations are eager-loaded in the controller).
    $moduleCount  = $course->modules->count();
    $contentCount = $course->modules->sum(fn ($m) => $m->contents->count());
    $studentCount = $course->enrollments->count();
@endphp

@section('content')

{{-- ── Course hero ────────────────────────────────────────────────── --}}
@php
    $coverMedia = $course->getMedia($module_name)->first();
    $coverThumb = $coverMedia
        ? ($coverMedia->hasGeneratedConversion('thumb300') ? $coverMedia->getUrl('thumb300') : $coverMedia->getUrl())
        : null;
@endphp
<div class="card course-hero">
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row gap-4">
            {{-- Cover --}}
            <div class="course-hero__cover">
                @if($coverMedia)
                    <a href="{{ asset($coverMedia->getUrl()) }}" data-lightbox="image-set" data-title="{{ $course->title }}">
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
                            @if($course->status == 1)
                                <span class="badge bg-success-subtle text-success"><i class="ti ti-circle-filled me-1" style="font-size:8px;"></i>@lang('course::text.active')</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary"><i class="ti ti-circle-filled me-1" style="font-size:8px;"></i>@lang('course::text.inactive')</span>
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

                @if($course->summary)
                    <p class="text-muted mt-2 mb-3">{{ $course->summary }}</p>
                @endif

                {{-- Stat chips --}}
                <div class="course-stats">
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#eef2ff;color:#6366f1;"><i class="ti ti-list-check"></i></span>
                        <span><strong>{{ $moduleCount }}</strong><small>@lang('course::text.modules_and_content')</small></span>
                    </div>
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#ecfdf5;color:#10b981;"><i class="ti ti-files"></i></span>
                        <span><strong>{{ $contentCount }}</strong><small>@lang('course::text.content_title')</small></span>
                    </div>
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#fff7ed;color:#f97316;"><i class="ti ti-users"></i></span>
                        <span><strong>{{ $studentCount }}</strong><small>@lang('course::text.enrolled_students')</small></span>
                    </div>
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#fef2f2;color:#ef4444;"><i class="ti ti-calendar-week"></i></span>
                        <span><strong>{{ $course->duration_weeks }}</strong><small>@lang('course::text.duration_weeks')</small></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Reels ──────────────────────────────────────────────────────── --}}
@php
    $reels = $course->modules->flatMap->contents->where('type', 'reel')->values();
    $moduleTitles = $course->modules->pluck('title', 'id');
@endphp
<div class="card mt-3">
    <x-backend.section-header :title="__('course::text.type_reel')" icon="ti ti-movie">
        @if($course->modules->isNotEmpty())
            <button class="btn btn-success btn-sm" type="button"
                    data-bs-toggle="collapse" data-bs-target="#add-reel-form">
                <i class="ti ti-plus"></i> @lang('course::text.type_reel')
            </button>
        @endif
    </x-backend.section-header>

    <div class="card-body">
        @if($course->modules->isEmpty())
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
                        <select name="type" class="content-type-select d-none"><option value="reel" selected>reel</option></select>

                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-4">
                                <label class="form-label">@lang('course::text.content_title')</label>
                                {!! field_required('required') !!}
                                <input type="text" name="title" class="form-control" required value="{{ old('title') }}">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">@lang('course::text.modules_and_content')</label>
                                {!! field_required('required') !!}
                                <select class="form-select reel-module-select" required>
                                    @foreach($course->modules as $m)
                                        <option value="{{ $m->id }}">{{ $m->position }}. {{ $m->title }}</option>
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
                                <input type="text" name="vimeo_url" class="form-control content-vimeo-input"
                                       placeholder="https://vimeo.com/123456789" disabled>
                                <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('course::text.release_day')</label>
                                <input type="number" name="release_day" class="form-control" min="1" value="1">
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
                            <span class="content-row__icon" style="background:{{ $accent }}1a;color:{{ $accent }};">
                                <i class="{{ $contentIcons['reel'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <strong class="text-truncate">{{ $reel->title }}</strong>
                                    @if($reel->source === 'vimeo')
                                        <span class="badge bg-primary-subtle text-primary"><i class="ti ti-brand-vimeo"></i> @lang('course::text.source_vimeo')</span>
                                    @endif
                                    @if($reel->downloadable)
                                        <span class="badge bg-success-subtle text-success"><i class="ti ti-download me-1"></i>@lang('course::text.downloadable')</span>
                                    @endif
                                </div>
                                <small class="text-muted">
                                    <i class="ti ti-list-check me-1"></i>{{ $moduleTitles[$reel->course_module_id] ?? '—' }}
                                    · <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'): {{ $reel->release_day }}
                                    @if($reel->source === 'vimeo')
                                        · <a href="{{ $reel->external_url }}" target="_blank" rel="noopener">@lang('course::text.vimeo_url')</a>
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
                            <form action="{{ route('backend.courses.modules.contents.destroy', [$course->id, $reel->course_module_id, $reel->id]) }}"
                                  method="POST" onsubmit="return confirm('{{ __('course::text.confirm_delete_content') }}');">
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

{{-- ── Modules & Content ──────────────────────────────────────────── --}}
<div class="card mt-3">
    <x-backend.section-header :title="__('course::text.modules_and_content')" icon="ti ti-list-check">
        <button class="btn btn-success btn-sm" type="button"
                data-bs-toggle="collapse" data-bs-target="#add-module-form">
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
                            <input type="text" name="summary" class="form-control" value="{{ old('summary') }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="requires_trainer_approval"
                                       id="requires_trainer_approval" value="1">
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
        <div id="modules-sortable" data-reorder-url="{{ route('backend.courses.modules.reorder', $course->id) }}">
        @forelse($course->modules as $courseModule)
            <div class="module-card mb-3 module-item" data-module-id="{{ $courseModule->id }}">
                <div class="module-card__head">
                    <div class="d-flex align-items-center min-w-0">
                        <i class="ti ti-grip-vertical module-drag-handle"
                           role="button" title="@lang('course::text.drag_to_reorder')"></i>
                        <span class="module-card__num module-position">{{ $courseModule->position }}</span>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <strong class="text-truncate">{{ $courseModule->title }}</strong>
                                <span class="badge module-kind module-kind--{{ $courseModule->kind }}">{{ ucfirst($courseModule->kind) }}</span>
                                <span class="badge bg-light text-muted border">{{ $courseModule->contents->count() }} @lang('course::text.content_title')</span>
                                @if($courseModule->requires_trainer_approval)
                                    <span class="badge bg-warning-subtle text-warning" title="@lang('course::text.requires_trainer_approval')">
                                        <i class="ti ti-shield-check"></i>
                                    </span>
                                @endif
                            </div>
                            @if($courseModule->summary)
                                <div class="small text-muted text-truncate">{{ $courseModule->summary }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        <a href="{{ route('backend.courses.modules.show', [$course->id, $courseModule->id]) }}"
                           class="btn btn-outline-info btn-sm" title="{{ __('course::text.view_module') }}">
                            <i class="ti ti-eye"></i>
                        </a>
                        <button class="btn btn-success btn-sm" type="button"
                                data-bs-toggle="collapse" data-bs-target="#add-content-{{ $courseModule->id }}">
                            <i class="ti ti-plus"></i> @lang('course::text.add_content')
                        </button>
                        <button class="btn btn-outline-primary btn-sm" type="button"
                                data-bs-toggle="collapse" data-bs-target="#edit-module-{{ $courseModule->id }}"
                                title="{{ __('course::text.edit_module') }}">
                            <i class="ti ti-pencil"></i>
                        </button>
                        <form action="{{ route('backend.courses.modules.destroy', [$course->id, $courseModule->id]) }}"
                              method="POST" onsubmit="return confirm('{{ __('course::text.confirm_delete_module') }}');">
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
                        <form action="{{ route('backend.courses.modules.update', [$course->id, $courseModule->id]) }}"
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
                                        @foreach(['theory', 'practical', 'live', 'assessment'] as $kind)
                                            <option value="{{ $kind }}" @selected(old('kind', $courseModule->kind) === $kind)>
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
                                        <input type="checkbox" class="form-check-input" name="requires_trainer_approval"
                                               id="requires_trainer_approval_edit_{{ $courseModule->id }}" value="1"
                                               @checked(old('requires_trainer_approval', $courseModule->requires_trainer_approval))>
                                        <label class="form-check-label" for="requires_trainer_approval_edit_{{ $courseModule->id }}">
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
                        <form action="{{ route('backend.courses.modules.contents.store', [$course->id, $courseModule->id]) }}"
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
                                    <select name="type" class="form-select content-type-select" required>
                                        <option value="video">@lang('course::text.type_video')</option>
                                        <option value="reel">@lang('course::text.type_reel')</option>
                                        <option value="audio">@lang('course::text.type_audio')</option>
                                        <option value="pdf">@lang('course::text.type_pdf')</option>
                                        <option value="ppt">@lang('course::text.type_ppt')</option>
                                        <option value="mindmap">@lang('course::text.type_mindmap')</option>
                                        <option value="notes">@lang('course::text.type_notes')</option>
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
                                    {{-- Large files upload in chunks via Uppy; the assembled
                                         file is claimed by the server through this token. --}}
                                    <input type="hidden" name="upload_token" class="content-upload-token">
                                    <div class="content-uppy"></div>
                                </div>
                                <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
                                    <label class="form-label">@lang('course::text.vimeo_url')</label>
                                    {!! field_required('required') !!}
                                    <input type="text" name="vimeo_url" class="form-control content-vimeo-input"
                                           placeholder="https://vimeo.com/123456789" disabled>
                                    <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">@lang('course::text.release_day')</label>
                                    <input type="number" name="release_day" class="form-control" min="1" value="1">
                                </div>
                                <div class="col-6 col-md-3 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input type="checkbox" class="form-check-input" name="downloadable"
                                               id="downloadable-{{ $courseModule->id }}" value="1">
                                        <label class="form-check-label" for="downloadable-{{ $courseModule->id }}">
                                            @lang('course::text.downloadable')
                                        </label>
                                    </div>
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

                {{-- Content list (drag the handle to reorder) --}}
                <div class="p-3 contents-sortable"
                     data-reorder-url="{{ route('backend.courses.modules.contents.reorder', [$course->id, $courseModule->id]) }}">
                    @forelse($courseModule->contents as $content)
                        @php $accent = $contentColors[$content->type] ?? '#64748b'; @endphp
                        <div class="content-item content-row" data-content-id="{{ $content->id }}">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center min-w-0">
                                    <i class="ti ti-grip-vertical content-drag-handle"
                                       role="button" title="@lang('course::text.drag_to_reorder')"></i>
                                    <span class="content-row__icon" style="background:{{ $accent }}1a;color:{{ $accent }};">
                                        <i class="{{ $contentIcons[$content->type] ?? 'ti ti-file' }}"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <strong class="text-truncate">{{ $content->title }}</strong>
                                            <span class="badge content-type-badge" style="background:{{ $accent }}1a;color:{{ $accent }};">{{ ucfirst($content->type) }}</span>
                                            @if($content->source === 'vimeo')
                                                <span class="badge bg-primary-subtle text-primary"><i class="ti ti-brand-vimeo"></i> @lang('course::text.source_vimeo')</span>
                                            @endif
                                            @if($content->downloadable)
                                                <span class="badge bg-success-subtle text-success"><i class="ti ti-download me-1"></i>@lang('course::text.downloadable')</span>
                                            @endif
                                        </div>
                                        <small class="text-muted">
                                            <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'): {{ $content->release_day }}
                                            @if($content->source === 'vimeo')
                                                · <a href="{{ $content->external_url }}" target="_blank" rel="noopener">@lang('course::text.vimeo_url')</a>
                                            @else
                                                · {{ $humanSize($content->size_bytes) }}
                                            @endif
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    <button class="btn btn-outline-primary btn-sm" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#edit-content-{{ $content->id }}"
                                            title="{{ __('course::text.edit_content') }}">
                                        <i class="ti ti-pencil"></i>
                                    </button>
                                    <form action="{{ route('backend.courses.modules.contents.destroy', [$course->id, $courseModule->id, $content->id]) }}"
                                          method="POST" onsubmit="return confirm('{{ __('course::text.confirm_delete_content') }}');">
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
                                    <form action="{{ route('backend.courses.modules.contents.update', [$course->id, $courseModule->id, $content->id]) }}"
                                          method="POST" enctype="multipart/form-data" data-file-optional>
                                        @csrf
                                        <div class="row g-2 align-items-end">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label">@lang('course::text.content_title')</label>
                                                {!! field_required('required') !!}
                                                <input type="text" name="title" class="form-control" required
                                                       value="{{ old('title', $content->title) }}">
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <label class="form-label">@lang('course::text.type')</label>
                                                {!! field_required('required') !!}
                                                <select name="type" class="form-select content-type-select" required>
                                                    @foreach(['video', 'reel', 'audio', 'pdf', 'ppt', 'mindmap', 'notes'] as $t)
                                                        <option value="{{ $t }}" @selected(old('type', $content->type) === $t)>
                                                            @lang('course::text.type_' . $t)
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-2 content-source-wrap">
                                                <label class="form-label">@lang('course::text.source')</label>
                                                {!! field_required('required') !!}
                                                <select name="source" class="form-select content-source-select" required>
                                                    <option value="upload" @selected(old('source', $content->source) === 'upload')>@lang('course::text.source_upload')</option>
                                                    <option value="vimeo" @selected(old('source', $content->source) === 'vimeo')>@lang('course::text.source_vimeo')</option>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-5 content-file-wrap">
                                                <label class="form-label">@lang('course::text.file')</label>
                                                <input type="hidden" name="upload_token" class="content-upload-token">
                                                <div class="content-uppy"></div>
                                                @if($content->source === 'upload' && $content->storage_path)
                                                    <small class="text-muted">@lang('course::text.keep_file_hint')</small>
                                                @endif
                                            </div>
                                            <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
                                                <label class="form-label">@lang('course::text.vimeo_url')</label>
                                                {!! field_required('required') !!}
                                                <input type="text" name="vimeo_url" class="form-control content-vimeo-input"
                                                       placeholder="https://vimeo.com/123456789"
                                                       value="{{ old('vimeo_url', $content->external_url) }}" disabled>
                                                <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label">@lang('course::text.release_day')</label>
                                                <input type="number" name="release_day" class="form-control" min="1"
                                                       value="{{ old('release_day', $content->release_day) }}">
                                            </div>
                                            <div class="col-6 col-md-3 d-flex align-items-end">
                                                <div class="form-check mb-2">
                                                    <input type="checkbox" class="form-check-input" name="downloadable"
                                                           id="downloadable-edit-{{ $content->id }}" value="1"
                                                           @checked(old('downloadable', $content->downloadable))>
                                                    <label class="form-check-label" for="downloadable-edit-{{ $content->id }}">
                                                        @lang('course::text.downloadable')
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
                        </div>
                    @empty
                        <p class="text-muted mb-0">@lang('course::text.no_content')</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="alert alert-info mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
            </div>
        @endforelse

    </div>
</div>

{{-- ── Enrolled Students ──────────────────────────────────────────── --}}
<div class="card mt-3">
    <x-backend.section-header :title="__('course::text.enrolled_students')" icon="ti ti-users">
        @can('add_enrollments')
            @if($availableStudents->isNotEmpty())
                <button class="btn btn-success btn-sm" type="button"
                        data-bs-toggle="collapse" data-bs-target="#enroll-student-form">
                    <i class="ti ti-user-plus"></i> @lang('course::text.enroll_student')
                </button>
            @endif
        @endcan
    </x-backend.section-header>

    <div class="card-body">
        @can('add_enrollments')
        @if($availableStudents->isNotEmpty())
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
                                <option value="">{{ __('course::text.select_student') }}</option>
                                @foreach($availableStudents as $student)
                                    <option value="{{ $student->id }}">
                                        {{ $student->name }}
                                        @if($student->enrollment_number) ({{ $student->enrollment_number }}) @endif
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
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2 enroll-row">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="enroll-avatar">{{ strtoupper(mb_substr($enrollment->student?->name ?? '?', 0, 1)) }}</span>
                    <div class="min-w-0">
                        <strong>{{ $enrollment->student?->name ?? '—' }}</strong>
                        @if($enrollment->student?->enrollment_number)
                            <span class="badge bg-secondary ms-1">{{ $enrollment->student->enrollment_number }}</span>
                        @endif
                        {!! $enrollment->status_label !!}
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress" style="height:16px;width:120px;">
                        @php $pct = $enrollment->progressPercent(); @endphp
                        <div class="progress-bar bg-success" style="width: {{ $pct }}%;">{{ $pct }}%</div>
                    </div>
                    <a href="{{ route('backend.enrollments.show', $enrollment->id) }}"
                       class="btn btn-info btn-sm" title="@lang('course::text.view_progress')">
                        <i class="ti ti-eye"></i>
                    </a>
                    @can('delete_enrollments')
                    <form action="{{ route('backend.enrollments.destroy', $enrollment->id) }}" method="POST"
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

@endsection

@push('after-styles')
<link href="{{ asset('assets/plugins/uppy/uppy.min.css') }}" rel="stylesheet">
<style>
    .content-uppy .uppy-Dashboard-inner { width: 100% !important; min-height: 240px; }
    .content-uppy { margin-top: 2px; }

    .min-w-0 { min-width: 0; }

    /* ── Course hero ─────────────────────────────────────────────── */
    .course-hero__cover { flex: 0 0 240px; max-width: 240px; }
    .course-hero__cover img,
    .course-hero__cover-empty {
        width: 100%; aspect-ratio: 16 / 10; object-fit: cover;
        border-radius: 12px; display: block;
    }
    .course-hero__cover-empty {
        display: grid; place-items: center;
        background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%);
        color: #a5b4fc; font-size: 48px;
    }
    .course-hero__title { font-weight: 700; color: #1f2937; }
    @media (max-width: 991px) { .course-hero__cover { max-width: 100%; flex-basis: auto; } }

    /* Stat chips */
    .course-stats { display: flex; flex-wrap: wrap; gap: 10px; }
    .course-stat {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 14px; border: 1px solid #eef0f5; border-radius: 12px;
        background: #fff; min-width: 140px;
    }
    .course-stat__icon {
        width: 38px; height: 38px; border-radius: 10px;
        display: grid; place-items: center; font-size: 18px; flex: 0 0 auto;
    }
    .course-stat strong { display: block; font-size: 18px; line-height: 1.1; color: #1f2937; }
    .course-stat small { color: #8b90a0; font-size: 11px; text-transform: uppercase; letter-spacing: .3px; }

    /* ── Module cards ────────────────────────────────────────────── */
    .module-card { border: 1px solid #e9eaf2; border-radius: 14px; overflow: hidden; background: #fff; }
    .module-card.sortable-ghost { opacity: .5; }
    .module-card__head {
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
        padding: 14px 16px;
        background: linear-gradient(0deg, #fbfbfe, #f7f7fc);
        border-bottom: 1px solid #eef0f7;
    }
    .module-card__num {
        flex: 0 0 28px; height: 28px; margin-right: 10px;
        display: grid; place-items: center;
        background: #362F75; color: #fff; border-radius: 8px;
        font-size: 13px; font-weight: 700;
    }
    .module-drag-handle, .content-drag-handle { color: #b9bccb; cursor: grab; margin-right: 8px; flex: 0 0 auto; }
    .module-drag-handle:hover, .content-drag-handle:hover { color: #6b7280; }

    .module-kind { font-weight: 600; }
    .module-kind--theory     { background: #eef2ff; color: #4f46e5; }
    .module-kind--practical  { background: #ecfdf5; color: #059669; }
    .module-kind--live       { background: #fef2f2; color: #dc2626; }
    .module-kind--assessment { background: #fff7ed; color: #ea580c; }

    /* ── Content rows ────────────────────────────────────────────── */
    .content-row { padding: 10px 4px; border-bottom: 1px solid #f1f2f7; }
    .content-row:last-child { border-bottom: 0; }
    .content-row.sortable-ghost { opacity: .5; }
    .content-row__icon {
        width: 36px; height: 36px; border-radius: 10px; margin-right: 12px;
        display: grid; place-items: center; font-size: 18px; flex: 0 0 auto;
    }
    .content-type-badge { font-weight: 600; }

    /* ── Enrolled students ───────────────────────────────────────── */
    .enroll-avatar {
        width: 36px; height: 36px; border-radius: 50%; flex: 0 0 auto;
        display: grid; place-items: center;
        background: #ecebf3; color: #362F75; font-weight: 700; font-size: 14px;
    }
</style>
@endpush

@push('after-scripts')
<script src="{{ asset('assets/plugins/uppy/uppy.min.js') }}"></script>
<script>
/**
 * Per-content-form behaviour:
 *  - toggle file-upload vs Vimeo-link inputs (Vimeo only for video/reel),
 *  - drive a chunked Uppy (S3-multipart → our private-disk endpoints) uploader,
 *  - gate the submit button until a required upload has completed.
 * Uppy is initialised lazily when a form's collapse opens.
 */
(function () {
    var meta = document.querySelector('meta[name="csrf-token"]');
    var CSRF = meta ? meta.getAttribute('content') : '';
    var MP_BASE = @json(url('admin/chunk-upload/multipart'));
    var CREATE_URL = @json(route('backend.chunk-upload.create'));
    var MAX_BYTES = 512000 * 1024; // 500 MB
    var Bundle = window.Uppy || {};
    var UppyCore = Bundle.Uppy, Dashboard = Bundle.Dashboard, AwsS3 = Bundle.AwsS3;

    function jsonHeaders() {
        return { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
    }

    // Enable/disable a form's submit based on source + upload state.
    function updateSubmit(form) {
        var submit = form.querySelector('button[type="submit"]');
        if (!submit) return;
        var source = form.querySelector('.content-source-select');
        var tokenEl = form.querySelector('.content-upload-token');
        var fileOptional = form.hasAttribute('data-file-optional');

        if (source && source.value === 'vimeo') { submit.disabled = false; return; }
        if (form._uppyUploading) { submit.disabled = true; return; }
        if (fileOptional) { submit.disabled = false; return; }   // edit: keep existing file
        submit.disabled = !(tokenEl && tokenEl.value);           // add: a new upload is required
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
            restrictions: { maxNumberOfFiles: 1, maxFileSize: MAX_BYTES },
        });

        uppy.use(Dashboard, {
            inline: true, target: mount, height: 240,
            proudlyDisplayPoweredByUppy: false,
            showProgressDetails: true,
            note: 'Up to 500 MB · large files upload in chunks and resume on interruption.',
        });

        uppy.use(AwsS3, {
            shouldUseMultipart: function () { return true; },
            getChunkSize: function () { return 5 * 1024 * 1024; }, // 5 MB parts
            createMultipartUpload: function (file) {
                return fetch(CREATE_URL, {
                    method: 'POST', headers: jsonHeaders(),
                    body: JSON.stringify({ filename: file.name, type: file.type }),
                }).then(function (r) { return r.json(); })
                  .then(function (d) { return { uploadId: d.uploadId, key: d.key }; });
            },
            signPart: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId + '/' + data.partNumber, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                }).then(function (r) { return r.json(); });
            },
            listParts: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                }).then(function (r) { return r.json(); });
            },
            completeMultipartUpload: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId + '/complete', {
                    method: 'POST', headers: jsonHeaders(),
                    body: JSON.stringify({ parts: data.parts }),
                }).then(function (r) { return r.json(); })
                  .then(function (d) { tokenEl.value = data.uploadId; return { location: d.location }; });
            },
            abortMultipartUpload: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId, {
                    method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                }).then(function () {});
            },
        });

        uppy.on('file-added', function () { tokenEl.value = ''; form._uppyUploading = true; updateSubmit(form); });
        uppy.on('upload', function () { form._uppyUploading = true; updateSubmit(form); });
        uppy.on('complete', function () { form._uppyUploading = false; updateSubmit(form); });
        uppy.on('upload-error', function () { form._uppyUploading = false; updateSubmit(form); });
        uppy.on('error', function () { form._uppyUploading = false; updateSubmit(form); });
        uppy.on('file-removed', function () { tokenEl.value = ''; form._uppyUploading = false; updateSubmit(form); });

        form._uppy = uppy;
    }

    // ── File ⇄ Vimeo toggle (Vimeo only for video/reel) ───────────────────
    document.querySelectorAll('form .content-type-select').forEach(function (typeSelect) {
        var form = typeSelect.closest('form');
        var sourceWrap = form.querySelector('.content-source-wrap');
        var source = form.querySelector('.content-source-select');
        var fileWrap = form.querySelector('.content-file-wrap');
        var vimeoWrap = form.querySelector('.content-vimeo-wrap');
        var vimeoInput = form.querySelector('.content-vimeo-input');

        function sync() {
            var isVideo = ['video', 'reel'].includes(typeSelect.value);
            sourceWrap.style.display = isVideo ? '' : 'none';
            if (!isVideo) { source.value = 'upload'; }

            var useVimeo = isVideo && source.value === 'vimeo';
            fileWrap.style.display = useVimeo ? 'none' : '';
            vimeoWrap.style.display = useVimeo ? '' : 'none';
            vimeoInput.disabled = !useVimeo;
            vimeoInput.required = useVimeo;
            updateSubmit(form);
        }

        typeSelect.addEventListener('change', sync);
        source.addEventListener('change', sync);
        sync();
    });

    // ── Init Uppy when a content form's collapse opens ────────────────────
    document.querySelectorAll('.collapse').forEach(function (col) {
        if (!col.querySelector('.content-uppy')) return;
        col.addEventListener('shown.bs.collapse', function () {
            col.querySelectorAll('form').forEach(function (form) {
                if (form.querySelector('.content-uppy')) { initUppy(form); updateSubmit(form); }
            });
        });
    });
})();
</script>
<script src="{{ asset('assets/plugins/sortablejs/Sortable.min.js') }}"></script>
<script>
    (function () {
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
                body: JSON.stringify({ order: order }),
            }).then(function (res) {
                if (!res.ok) throw new Error('Reorder failed (' + res.status + ')');
            }).catch(function (e) {
                if (typeof onError === 'function') onError(e);
                // Re-sync the page so the UI never lies about persisted order.
                window.location.reload();
            });
        }

        // Renumber the visible "1. 2. 3." labels after a module drag.
        function renumberModules(container) {
            container.querySelectorAll(':scope > .module-item .module-position')
                .forEach(function (el, i) { el.textContent = i + 1; });
        }

        // ── Modules ───────────────────────────────────────────────────────
        var modulesEl = document.getElementById('modules-sortable');
        if (modulesEl && window.Sortable) {
            Sortable.create(modulesEl, {
                handle: '.module-drag-handle',
                draggable: '.module-item',
                animation: 150,
                ghostClass: 'bg-light',
                onEnd: function () {
                    var order = Array.prototype.map.call(
                        modulesEl.querySelectorAll(':scope > .module-item'),
                        function (el) { return parseInt(el.dataset.moduleId, 10); }
                    );
                    renumberModules(modulesEl);
                    persist(modulesEl.dataset.reorderUrl, order);
                },
            });
        }

        // ── Content within each module ────────────────────────────────────
        if (window.Sortable) {
            document.querySelectorAll('.contents-sortable').forEach(function (listEl) {
                Sortable.create(listEl, {
                    handle: '.content-drag-handle',
                    draggable: '.content-item',
                    animation: 150,
                    ghostClass: 'bg-light',
                    onEnd: function () {
                        var order = Array.prototype.map.call(
                            listEl.querySelectorAll(':scope > .content-item'),
                            function (el) { return parseInt(el.dataset.contentId, 10); }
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
    (function () {
        var form = document.getElementById('reel-upload-form');
        if (!form) return;
        var select = form.querySelector('.reel-module-select');
        var template = form.getAttribute('data-action-template');
        if (!select || !template) return;

        function apply() { form.setAttribute('action', template.replace('__MODULE__', select.value)); }
        select.addEventListener('change', apply);
        apply();
    })();
</script>
@endpush