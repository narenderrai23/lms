@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs :title="__($module_title)">
    <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item route='{{ route("backend.$module_name.index") }}' icon='{{ $module_icon }}'>
        {{ __($module_title) }}
    </x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item type="active">{{ __($module_action) }}</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header>
        <i class="{{ $module_icon }}"></i>
        {{ __($module_title) }}
        <small class="text-muted">{{ __($module_action) }}</small>

        <x-slot name="toolbar">
            <x-backend.buttons.return-back :small="true" />
            <a href="{{ route("backend.$module_name.show", $enrollment->id) }}" class="btn btn-info btn-sm">
                <i class="ti ti-eye"></i> @lang('course::text.action')
            </a>
        </x-slot>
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
