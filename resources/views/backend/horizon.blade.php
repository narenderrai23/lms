{{--
    Queue Manager — Laravel Horizon embedded inside the admin layout.

    Horizon is a self-contained Vue SPA served at its own path (route horizon.index,
    i.e. /admin/horizon). Rather than re-mount it here, we embed that page in a
    same-origin iframe so it renders inside the admin chrome (sidebar + header).
    The iframe request carries the admin session cookie, so Horizon's own
    super-admin gate still applies. This route is gated with can:viewHorizon, so
    only a super admin can reach the page in the first place.
--}}
@extends('backend.layouts.app')

@section('title')
    {{ __('Queue Manager') }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Queue Manager')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-stack-2">{{ __('Queue Manager') }}</x-backend.breadcrumb-item>

        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>
            <div class="mb-2 ms-2">
                <a href="{{ route('horizon.index') }}" target="_blank" rel="noopener"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-external-link me-2"></i>{{ __('Open full screen') }}
                </a>
            </div>
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card mb-0">
        <x-backend.section-header :title="__('Queue Manager')" icon="ti ti-stack-2" />
        <div class="card-body p-0">
            <iframe src="{{ route('horizon.index') }}" title="Laravel Horizon"
                    style="width:100%; height:calc(100vh - 230px); min-height:560px; border:0; display:block;">
            </iframe>
        </div>
    </div>
@endsection
