@extends('backend.layouts.app')

@section('title', $module_title)

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="$module_title">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="{{ $module_icon }}">{{ $module_title }}</x-backend.breadcrumb-item>

        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    {{-- Assessment Test retakes — Vue island (migrated off Livewire). See
         resources/js/backend/quiz-retakes + QuizRetakesController. --}}
    <div id="quiz-retakes-app">
        <script type="application/json" id="quiz-retakes-data">
            @json($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
        </script>
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="ti ti-loader-2"></i>
                <div class="mt-2">{{ __('Loading…') }}</div>
            </div>
        </div>
    </div>
@endsection

@push('after-scripts')
    @vite('resources/js/backend/quiz-retakes/main.js')
@endpush
