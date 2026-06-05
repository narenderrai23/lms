@extends('backend.layouts.app')

@section('title') {{ __('course::text.view_module') }} @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs :title="__('course::text.module_details')">
    <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item route='{{ route("backend.$module_name.index") }}' icon='{{ $module_icon }}'>
        {{ __('Courses') }}
    </x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item route='{{ route("backend.$module_name.show", $course->id) }}'>
        {{ $course->title }}
    </x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item type="active">{{ $courseModule->title }}</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@php
    // Type → Tabler icon (same mapping used on the course show page / student portal).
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
{{-- ── Module details ─────────────────────────────────────────────── --}}
<div class="card">
    <x-backend.section-header>
        <i class="ti ti-list-check"></i>
        {{ $courseModule->title }}
        <small class="text-muted">{{ __('course::text.module_details') }}</small>

        <x-slot name="toolbar">
            <x-backend.buttons.return-back :small="true" />
        </x-slot>
    </x-backend.section-header>

    <div class="card-body">
        <div class="row">
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.position')</label>
                <p class="form-control-plaintext">{{ $courseModule->position }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.kind')</label>
                <p class="form-control-plaintext">
                    <span class="badge bg-info">{{ __('course::text.kind_' . $courseModule->kind) }}</span>
                </p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.content_count')</label>
                <p class="form-control-plaintext">{{ $courseModule->contents->count() }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.requires_trainer_approval')</label>
                <p class="form-control-plaintext">
                    @if($courseModule->requires_trainer_approval)
                        <span class="badge bg-success">{{ __('Yes') }}</span>
                    @else
                        <span class="badge bg-secondary">{{ __('No') }}</span>
                    @endif
                </p>
            </div>
        </div>

        @if($courseModule->summary)
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label text-muted">@lang('course::text.module_summary')</label>
                    <p class="form-control-plaintext">{{ $courseModule->summary }}</p>
                </div>
            </div>
        @endif
    </div>
</div>

{{-- ── Module contents ────────────────────────────────────────────── --}}
<div class="card mt-3">
    <x-backend.section-header>
        <i class="ti ti-files"></i>
        @lang('course::text.module_contents')
        <small class="text-muted">({{ $courseModule->contents->count() }})</small>
    </x-backend.section-header>

    <div class="card-body">
        @forelse($courseModule->contents as $content)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <span class="badge bg-light text-dark me-2">{{ $content->position }}</span>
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
            </div>
        @empty
            <div class="alert alert-info mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_content')
            </div>
        @endforelse
    </div>
</div>
@endsection
