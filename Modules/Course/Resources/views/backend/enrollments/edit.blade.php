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

@section('content')
    <div class="card">
    <x-backend.section-header :title="__($module_title)" :icon="$module_icon">
        <a href="{{ route("backend.$module_name.show", $enrollment->id) }}" class="btn btn-info btn-sm">
            <i class="ti ti-eye"></i> @lang('course::text.action')
        </a>
    </x-backend.section-header>

    <div class="card-body">
        <div class="row mb-4">
            <div class="col-12 col-md-6">
                <label class="form-label text-muted">@lang('course::text.student')</label>
                <p class="form-control-plaintext">
                    {{ $enrollment->student?->name ?? '—' }}
                </p>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label text-muted">@lang('course::text.course')</label>
                <p class="form-control-plaintext">{{ $enrollment->course?->title ?? '—' }}</p>
            </div>
        </div>

        <form action="{{ route("backend.$module_name.update", $enrollment->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">@lang('course::text.started_at')</label>
                    <input type="date" name="started_at" class="form-control"
                           value="{{ old('started_at', $enrollment->started_at?->toDateString()) }}">
                    @error('started_at') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">@lang('course::text.expires_at')</label>
                    <input type="date" name="expires_at" class="form-control"
                           value="{{ old('expires_at', $enrollment->expires_at?->toDateString()) }}">
                    @error('expires_at') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">@lang('course::text.status')</label>
                    {!! field_required('required') !!}
                    <select name="status" class="form-select" required>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $enrollment->status) == $value)>
                                {{ __('course::text.status_' . strtolower($label)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-device-floppy"></i> @lang('course::text.save_changes')
                    </button>
                </div>
            </div>
        </form>
    </div>
    </div>
@endsection
