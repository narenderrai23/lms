@extends('backend.layouts.app')

@section('title', __('course::text.manage_faq'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.manage_faq')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.courses.show', $course->id) }}">{{ $course->title }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-help">{{ $module->title }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    {{-- Course FAQ — Vue island (migrated off Livewire). See
         resources/js/backend/module-faq + ModuleFaqManagerController. --}}
    <div id="module-faq-app">
        <script type="application/json" id="module-faq-data">
            @json($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
        </script>
        <div class="card mt-3">
            <div class="card-body text-center text-muted py-5">
                <i class="ti ti-loader-2"></i>
                <div class="mt-2">{{ __('Loading…') }}</div>
            </div>
        </div>
    </div>
@endsection

@push('after-scripts')
    @vite('resources/js/backend/module-faq/main.js')
@endpush

@push('after-styles')
    <style>
        .faq-hero { background: linear-gradient(135deg, #0369a1 0%, #0ea5e9 50%, #38bdf8 100%); border: 0; }
        .faq-num { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #e0f2fe; color: #0284c7; font-weight: 700; }
        .faq-item { transition: box-shadow .15s ease, border-color .15s ease; }
        .faq-item:hover { border-color: #bae6fd !important; box-shadow: 0 2px 10px rgba(14, 165, 233, .08); }
        .faq-answer { white-space: pre-line; }
        .min-w-0 { min-width: 0; }
    </style>
@endpush
