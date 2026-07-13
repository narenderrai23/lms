{{--
    Log Viewer — admin-chromed wrapper.

    Embeds the opcodesio/log-viewer SPA (served at config('log-viewer.route_path'))
    in an iframe so it renders inside the backend admin layout with the normal
    sidebar/header. The iframe isolates the SPA's global Tailwind preflight from
    the admin theme (loading its CSS inline would reset the admin chrome).
--}}
@extends('backend.layouts.app')

@section('title', __('Log Viewer'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Log Viewer')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-file-text">{{ __('Log Viewer') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0">
            <div class="log-viewer-embed">
                <iframe src="{{ route('log-viewer.index') }}" title="{{ __('Log Viewer') }}"></iframe>
            </div>
        </div>
    </div>
@endsection

@push('after-styles')
    <style>
        /* Fill the content area below the admin header; the iframe carries its
           own scroll, so the SPA scrolls internally without moving the chrome. */
        .log-viewer-embed { height: calc(100vh - 190px); min-height: 560px; }
        .log-viewer-embed iframe { width: 100%; height: 100%; border: 0; display: block; }
    </style>
@endpush
