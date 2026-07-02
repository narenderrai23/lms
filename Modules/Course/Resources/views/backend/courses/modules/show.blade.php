@extends('backend.layouts.app')

@section('title') {{ __('course::text.view_module') }} @endsection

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

            @isset($courseModule)
                <div class="mb-2 ms-2">
                    <a href="{{ route('backend.courses.modules.edit', [$course->id, $courseModule->id]) }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-pencil me-2"></i>{{ __('course::text.edit_module') }}
                    </a>
                </div>
            @endisset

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
    // Icons/colours for content rows now come from the ContentType enum (used by
    // the content-manager partial). Only the byte formatter stays local.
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
    <x-backend.section-header :title="$courseModule->title" icon="ti ti-list-check" />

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

{{-- ── Module contents: add / edit / preview / reorder / delete ─────────
     Reuses the shared content-manager partial (same component the course
     show + module edit pages use), so this page gets the Add Content form,
     a per-row Edit form and the per-row Preview link for uploaded files. --}}
@include('course::backend.courses.partials.content-manager', [
    'course'       => $course,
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
