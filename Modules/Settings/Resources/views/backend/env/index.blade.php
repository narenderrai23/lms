@extends('backend.layouts.app')

@section('title')
    {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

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
    <div class="card">
        <x-backend.section-header :title="__($module_title)" :icon="$module_icon" />
        <div class="card-body">

            <div class="row mt-4">
                <div class="col">

                    <form action="{{ route('backend.settings.env.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card card-accent-primary mb-4">
                            <div class="card-header">
                                <i class="ti ti-bug"></i>
                                &nbsp;
                                {{ __('Debug Mode') }}
                            </div>

                            <div class="card-body">

                                <p class="text-muted">
                                    {{ __('When enabled, errors render a full stack trace instead of a generic error page. Useful while diagnosing a problem, but the trace also exposes environment variables and database credentials to anyone who can trigger an error.') }}
                                </p>

                                @if ($isProduction && $debugEnabled)
                                    <div class="alert alert-danger py-2 px-3 fs-14 d-flex align-items-center">
                                        <i class="ti ti-alert-triangle me-2"></i>
                                        <span>
                                            <strong>{{ __('Debug mode is ON in production.') }}</strong>
                                            {{ __('Error pages are currently leaking configuration details to visitors. Turn this off unless you are actively debugging.') }}
                                        </span>
                                    </div>
                                @elseif ($isProduction)
                                    <div class="alert alert-warning py-2 px-3 fs-14 d-flex align-items-center">
                                        <i class="ti ti-alert-triangle me-2"></i>
                                        <span>{{ __('This is a production environment. Only enable debug mode while actively diagnosing an issue, and turn it off afterwards.') }}</span>
                                    </div>
                                @endif

                                @error('app_debug')
                                    <div class="alert alert-danger py-2 px-3 fs-14">{{ $message }}</div>
                                @enderror

                                @php($checked = old('app_debug', $debugEnabled ? '1' : '0') === '1')

                                <div class="row mt-3">
                                    <div class="col">

                                        {{-- Paired hidden input so an unchecked switch still posts a 0. --}}
                                        <input type="hidden" name="app_debug" value="0">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox"
                                                   role="switch"
                                                   id="app_debug"
                                                   name="app_debug"
                                                   value="1"
                                                   {{ $checked ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="app_debug">
                                                {{ __('Enable debug mode') }}
                                            </label>
                                        </div>

                                        <p class="text-muted fs-13 mt-2 mb-0">
                                            {{ __('Current state:') }}
                                            <span class="badge {{ $debugEnabled ? 'bg-danger' : 'bg-success' }}">
                                                {{ $debugEnabled ? __('Enabled') : __('Disabled') }}
                                            </span>
                                            @if ($debugOverride === null)
                                                <span class="ms-1">{{ __('— following APP_DEBUG from .env.') }}</span>
                                            @else
                                                <span class="ms-1">
                                                    {{ __('— set from this screen, overriding APP_DEBUG=:env in .env.', [
                                                        'env' => $envDefault ? 'true' : 'false',
                                                    ]) }}
                                                </span>
                                            @endif
                                        </p>

                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="row m-b-md mt-4">
                            <div class="col-md-12 d-flex align-items-center flex-wrap">
                                <x-backend.buttons.save />

                                @if ($debugOverride !== null)
                                    {{-- Hands control back to .env rather than pinning a value in the DB. --}}
                                    <button type="submit" name="use_env_default" value="1"
                                            class="btn btn-white m-1 d-inline-flex align-items-center">
                                        <i class="ti ti-restore me-2"></i>{{ __('Reset to .env default') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
@endsection
