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

    $humanSize = function ($bytes) {
        if (! $bytes) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / (1024 ** $i), 1).' '.$units[$i];
    };
@endphp

@section('content')
<div class="card">
    <x-backend.section-header :title="$course->title" :icon="$module_icon">
        @can('edit_' . $module_name)
            <x-backend.buttons.edit route='{{ route("backend.$module_name.edit", $course->id) }}'
                title="{{ __('Edit') }} {{ __($module_title) }}" :small="true" />
        @endcan
    </x-backend.section-header>

    <div class="card-body">
        {{-- ── Cover image / thumbnail ────────────────────────────── --}}
        @php $coverMedia = $course->getMedia($module_name)->first(); @endphp
        @if($coverMedia)
            {{-- Fall back to the original when the resized conversion hasn't been
                 generated yet (e.g. queued conversions without a running worker). --}}
            @php
                $coverThumb = $coverMedia->hasGeneratedConversion('thumb300')
                    ? $coverMedia->getUrl('thumb300')
                    : $coverMedia->getUrl();
            @endphp
            <div class="row">
                <div class="col-12 mb-3">
                    <figure class="figure">
                        <a href="{{ asset($coverMedia->getUrl()) }}"
                           data-lightbox="image-set" data-title="{{ $course->title }}">
                            <img src="{{ asset($coverThumb) }}"
                                 class="figure-img img-fluid img-thumbnail rounded" alt="{{ $course->title }}">
                        </a>
                    </figure>
                </div>
            </div>
            <x-library.lightbox />
        @endif

        {{-- ── Course summary ─────────────────────────────────────── --}}
        <div class="row">
            <div class="col-12 col-md-6 mb-3">
                <label class="form-label text-muted">@lang('course::text.slug')</label>
                <p class="form-control-plaintext">{{ $course->slug }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.duration_weeks')</label>
                <p class="form-control-plaintext">{{ $course->duration_weeks }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.status')</label>
                <p class="form-control-plaintext">
                    @if($course->status == 1)
                        <span class="badge bg-success">@lang('course::text.active')</span>
                    @else
                        <span class="badge bg-secondary">@lang('course::text.inactive')</span>
                    @endif
                </p>
            </div>
        </div>

        @if($course->summary)
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label text-muted">@lang('course::text.summary')</label>
                    <p class="form-control-plaintext">{{ $course->summary }}</p>
                </div>
            </div>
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
            <div class="border rounded mb-3 module-item" data-module-id="{{ $courseModule->id }}">
                <div class="d-flex justify-content-between align-items-center p-3 bg-light">
                    <div class="d-flex align-items-center">
                        <i class="ti ti-grip-vertical text-muted me-2 module-drag-handle"
                           role="button" title="@lang('course::text.drag_to_reorder')"
                           style="cursor: grab;"></i>
                        <div>
                            <strong><span class="module-position">{{ $courseModule->position }}</span>. {{ $courseModule->title }}</strong>
                            <span class="badge bg-info ms-2">{{ ucfirst($courseModule->kind) }}</span>
                            @if($courseModule->summary)
                                <div class="small text-muted">{{ $courseModule->summary }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('backend.courses.modules.show', [$course->id, $courseModule->id]) }}"
                           class="btn btn-outline-info btn-sm" title="{{ __('course::text.view_module') }}">
                            <i class="ti ti-eye"></i>
                        </a>
                        <button class="btn btn-outline-success btn-sm" type="button"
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
                                    <input type="file" name="file" class="form-control content-file-input" required>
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
                        <div class="content-item border-bottom" data-content-id="{{ $content->id }}">
                            <div class="d-flex justify-content-between align-items-center py-2">
                                <div class="d-flex align-items-center">
                                    <i class="ti ti-grip-vertical text-muted me-2 content-drag-handle"
                                       role="button" title="@lang('course::text.drag_to_reorder')"
                                       style="cursor: grab;"></i>
                                    <span>
                                    <i class="{{ $contentIcons[$content->type] ?? 'ti ti-file' }}"></i>
                                    <strong class="ms-1">{{ $content->title }}</strong>
                                    <span class="badge bg-secondary ms-2">{{ ucfirst($content->type) }}</span>
                                    @if($content->source === 'vimeo')
                                        <span class="badge bg-primary ms-2"><i class="ti ti-brand-vimeo"></i> @lang('course::text.source_vimeo')</span>
                                    @endif
                                    <small class="text-muted ms-2">
                                        @lang('course::text.release_day'): {{ $content->release_day }}
                                        @if($content->source === 'vimeo')
                                            · <a href="{{ $content->external_url }}" target="_blank" rel="noopener">@lang('course::text.vimeo_url')</a>
                                        @else
                                            · {{ $humanSize($content->size_bytes) }}
                                        @endif
                                        @if($content->downloadable)
                                            · <span class="badge bg-success">@lang('course::text.downloadable')</span>
                                        @endif
                                    </small>
                                    </span>
                                </div>
                                <div class="d-flex gap-2">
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
                                                <input type="file" name="file" class="form-control content-file-input">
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
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2">
                <div>
                    <strong>{{ $enrollment->student?->name ?? '—' }}</strong>
                    @if($enrollment->student?->enrollment_number)
                        <span class="badge bg-secondary ms-1">{{ $enrollment->student->enrollment_number }}</span>
                    @endif
                    {!! $enrollment->status_label !!}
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

{{-- Toggle between file-upload and Vimeo-link inputs per content form.
     Vimeo is only offered for video / reel types. --}}
<script>
    (function () {
        document.querySelectorAll('form .content-type-select').forEach(function (typeSelect) {
            var form       = typeSelect.closest('form');
            var sourceWrap = form.querySelector('.content-source-wrap');
            var source     = form.querySelector('.content-source-select');
            var fileWrap   = form.querySelector('.content-file-wrap');
            var fileInput  = form.querySelector('.content-file-input');
            var vimeoWrap  = form.querySelector('.content-vimeo-wrap');
            var vimeoInput = form.querySelector('.content-vimeo-input');

            // Edit forms keep the existing file when none is chosen, so the
            // file input must never be required there.
            var fileOptional = form.hasAttribute('data-file-optional');

            function sync() {
                var isVideo = ['video', 'reel'].includes(typeSelect.value);

                // Vimeo source only makes sense for playable video.
                sourceWrap.style.display = isVideo ? '' : 'none';
                if (!isVideo) {
                    source.value = 'upload';
                }

                var useVimeo = isVideo && source.value === 'vimeo';

                fileWrap.style.display = useVimeo ? 'none' : '';
                fileInput.disabled     = useVimeo;
                fileInput.required     = !useVimeo && !fileOptional;

                vimeoWrap.style.display = useVimeo ? '' : 'none';
                vimeoInput.disabled     = !useVimeo;
                vimeoInput.required     = useVimeo;
            }

            typeSelect.addEventListener('change', sync);
            source.addEventListener('change', sync);
            sync();
        });
    })();
</script>
@endsection

@push('after-scripts')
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
@endpush