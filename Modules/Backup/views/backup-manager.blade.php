@extends('backend.layouts.app')

@section('title', __('Backup'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Backup')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-archive">{{ __('Backup') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    {{-- Initial payload for the Vue island (never rendered visibly). --}}
    <script id="backup-data" type="application/json">
        {!! json_encode($initial, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}
    </script>

    {{-- Vue island mount point --}}
    <div id="backup-app"></div>
@endsection

@push('after-scripts')
    @vite('resources/js/backend/backup/main.js')
@endpush
