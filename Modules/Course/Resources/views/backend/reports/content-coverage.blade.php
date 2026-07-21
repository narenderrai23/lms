@extends('backend.layouts.app')

@section('title', __('Content Coverage Report'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Content Coverage Report')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-checklist">{{ __('Content Coverage') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Content Coverage Report')" icon="ti ti-checklist" />

    <div class="card-body">
        {{-- Vue island. The whole report is embedded as JSON and filtered in the
             browser — the catalogue is small enough that shipping it once beats a
             round trip per filter change. HEX flags prevent a </script> breakout. --}}
        <div id="content-coverage-app">
            <script type="application/json" id="content-coverage-data">
                @json($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
            </script>

            {{-- Shown until the bundle boots, and if JS is unavailable. --}}
            <div class="text-muted">
                <span class="spinner-border spinner-border-sm me-2" role="status"></span>
                {{ __('Loading report…') }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('after-scripts')
    @vite('resources/js/backend/content-coverage/main.js')
@endpush
