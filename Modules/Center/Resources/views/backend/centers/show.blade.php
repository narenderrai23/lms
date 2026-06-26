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
@php $center->loadMissing('trainers'); @endphp
<x-backend.layouts.show :data="$center" :module_name="$module_name" :module_path="$module_path" :module_title="$module_title" :module_icon="$module_icon" :module_action="$module_action">
    <x-backend.section-show-table :data="$center" :module_name="$module_name" />

    {{-- Assigned trainers (many-to-many) --}}
    <div class="border rounded-3 p-3 mt-3">
        <div class="text-muted text-uppercase fw-semibold mb-2" style="font-size:.72rem;letter-spacing:.04em;">
            {{ __('center::text.trainers') }}
        </div>
        @forelse ($center->trainers as $trainer)
            <a href="{{ route('backend.trainers.show', $trainer->id) }}"
               class="badge bg-primary-subtle text-primary text-decoration-none me-1 mb-1">
                {{ $trainer->name }}@if($trainer->email) ({{ $trainer->email }})@endif
            </a>
        @empty
            <span class="text-muted">—</span>
        @endforelse
    </div>
</x-backend.layouts.show>
@endsection