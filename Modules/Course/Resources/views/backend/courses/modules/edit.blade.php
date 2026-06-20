@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.courses.show', $course->id) }}">{{ $course->title }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __('course::text.edit_module') }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            <div class="mb-2 ms-2">
                <a href="{{ route('backend.courses.modules.show', [$course->id, $courseModule->id]) }}"
                   class="btn btn-info d-flex align-items-center">
                    <i class="ti ti-eye me-2"></i>{{ __('course::text.view_module') }}
                </a>
            </div>
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@php
    // Type → Tabler icon / accent colour for the content rows (mirrors the
    // course show page so the manager looks identical in both places).
    $contentIcons = [
        'video' => 'ti ti-player-play',
        'reel' => 'ti ti-movie',
        'audio' => 'ti ti-volume',
        'pdf' => 'ti ti-file-text',
        'ppt' => 'ti ti-presentation',
        'mindmap' => 'ti ti-sitemap',
        'notes' => 'ti ti-file-text',
    ];

    $contentColors = [
        'video' => '#6366f1',
        'reel' => '#ec4899',
        'audio' => '#f59e0b',
        'pdf' => '#ef4444',
        'ppt' => '#f97316',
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
@endphp

@section('content')
    <div class="card">
        <x-backend.section-header :title="__('course::text.edit_module')" :icon="$module_icon">
            <a href="{{ route('backend.courses.show', $course->id) }}" class="btn btn-white btn-sm d-flex align-items-center">
                <i class="ti ti-arrow-back-up me-1"></i> {{ $course->title }}
            </a>
        </x-backend.section-header>

        <div class="card-body">
            <form action="{{ route('backend.courses.modules.update', [$course->id, $courseModule->id]) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label class="form-label">@lang('course::text.module_title')</label>
                        {!! field_required('required') !!}
                        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                            required value="{{ old('title', $courseModule->title) }}">
                        @error('title') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label">@lang('course::text.kind')</label>
                        {!! field_required('required') !!}
                        <select name="kind" class="form-select @error('kind') is-invalid @enderror" required>
                            @foreach (['theory', 'practical', 'live', 'assessment'] as $kind)
                                <option value="{{ $kind }}" @selected(old('kind', $courseModule->kind) === $kind)>
                                    @lang('course::text.kind_' . $kind)
                                </option>
                            @endforeach
                        </select>
                        @error('kind') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">@lang('course::text.module_summary')</label>
                        <textarea name="summary" rows="3"
                            class="form-control @error('summary') is-invalid @enderror">{{ old('summary', $courseModule->summary) }}</textarea>
                        @error('summary') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="requires_trainer_approval"
                                id="requires_trainer_approval" value="1"
                                @checked(old('requires_trainer_approval', $courseModule->requires_trainer_approval))>
                            <label class="form-check-label" for="requires_trainer_approval">
                                @lang('course::text.requires_trainer_approval')
                            </label>
                        </div>
                    </div>

                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-device-floppy"></i> @lang('course::text.save_changes')
                        </button>
                        <a href="{{ route('backend.courses.show', $course->id) }}" class="btn btn-white ms-1">
                            {{ __('Cancel') }}
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Module contents: add / edit / reorder / delete (shared with the course show page). --}}
    @include('course::backend.courses.partials.content-manager', [
        'course' => $course,
        'courseModule' => $courseModule,
    ])

    @include('course::backend.courses.partials.markmap-modal')
@endsection

@push('after-styles')
    @include('course::backend.courses.partials.content-styles')
@endpush

@push('after-scripts')
    @include('course::backend.courses.partials.content-scripts')
@endpush
