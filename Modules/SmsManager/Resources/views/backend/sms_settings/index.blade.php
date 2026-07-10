@extends('backend.layouts.app')

@section('title')
    {{ __($module_action) }} {{ __($module_title) }}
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
    <form action="{{ route('backend.sms-settings.store') }}" method="POST">
        @csrf

        {{-- ── SMS gateway ─────────────────────────────────────────────── --}}
        <div class="card">
            <x-backend.section-header :title="__('smsmanager::text.sms_gateway')" icon="ti ti-message-2" />

            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-sm-6 mb-3">
                        <label for="sms_url" class="form-label">@lang('smsmanager::text.sms_url')</label>
                        <input type="text" name="sms_url" id="sms_url" class="form-control"
                               value="{{ old('sms_url', $values['sms_url'] ?? '') }}" placeholder="https://gateway.example.com/api/sendsms">
                        <small class="form-text text-muted">@lang('smsmanager::text.sms_url_help')</small>
                    </div>

                    <div class="col-12 col-sm-3 mb-3">
                        <label for="sms_username" class="form-label">@lang('smsmanager::text.sms_username')</label>
                        <input type="text" name="sms_username" id="sms_username" class="form-control" autocomplete="off"
                               value="{{ old('sms_username', $values['sms_username'] ?? '') }}">
                    </div>

                    <div class="col-12 col-sm-3 mb-3">
                        <label for="sms_password" class="form-label">@lang('smsmanager::text.sms_password')</label>
                        <input type="password" name="sms_password" id="sms_password" class="form-control" autocomplete="new-password"
                               value="{{ old('sms_password', $values['sms_password'] ?? '') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-sm-6 mb-3">
                        <label for="sms_sender" class="form-label">@lang('smsmanager::text.sms_sender')</label>
                        <input type="text" name="sms_sender" id="sms_sender" class="form-control"
                               value="{{ old('sms_sender', $values['sms_sender'] ?? '') }}">
                    </div>

                    <div class="col-12 col-sm-6 mb-3">
                        <label for="sms_accusage" class="form-label">@lang('smsmanager::text.sms_accusage')</label>
                        <input type="text" name="sms_accusage" id="sms_accusage" class="form-control"
                               value="{{ old('sms_accusage', $values['sms_accusage'] ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- ── WhatsApp (Interakt) ─────────────────────────────────────── --}}
        <div class="card mt-3">
            <x-backend.section-header :title="__('smsmanager::text.whatsapp_gateway')" icon="ti ti-brand-whatsapp" />

            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-sm-4 mb-3">
                        <label for="interakt_api_key" class="form-label">@lang('smsmanager::text.interakt_api_key')</label>
                        <input type="password" name="interakt_api_key" id="interakt_api_key" class="form-control" autocomplete="new-password"
                               value="{{ old('interakt_api_key', $values['interakt_api_key'] ?? '') }}">
                    </div>

                    <div class="col-12 col-sm-5 mb-3">
                        <label for="interakt_login_otp_template" class="form-label">@lang('smsmanager::text.interakt_login_otp_template')</label>
                        <input type="text" name="interakt_login_otp_template" id="interakt_login_otp_template" class="form-control"
                               value="{{ old('interakt_login_otp_template', $values['interakt_login_otp_template'] ?? '') }}">
                        <small class="form-text text-muted">@lang('smsmanager::text.interakt_login_otp_template_help')</small>
                    </div>

                    <div class="col-12 col-sm-3 mb-3">
                        <label for="interakt_default_country_code" class="form-label">@lang('smsmanager::text.interakt_default_country_code')</label>
                        <input type="text" name="interakt_default_country_code" id="interakt_default_country_code" class="form-control"
                               value="{{ old('interakt_default_country_code', $values['interakt_default_country_code'] ?? '') }}" placeholder="91">
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="ti ti-device-floppy"></i> @lang('Save')
                </button>
            </div>
        </div>
    </form>

    {{-- ── Send a test SMS ────────────────────────────────────────────── --}}
    <div class="card mt-3">
        <x-backend.section-header :title="__('smsmanager::text.send_test_sms')" icon="ti ti-send" />

        <div class="card-body">
            <form action="{{ route('backend.sms-settings.test-sms') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-12 col-sm-6 col-md-4">
                    <input type="text" name="test_mobile" class="form-control"
                           placeholder="9000000001" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="ti ti-send"></i> @lang('smsmanager::text.send_test_sms')
                    </button>
                </div>
                <div class="col-12">
                    <small class="text-muted">@lang('smsmanager::text.send_test_sms_help')</small>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Send a test WhatsApp OTP ───────────────────────────────────── --}}
    <div class="card mt-3">
        <x-backend.section-header :title="__('smsmanager::text.send_test_whatsapp')" icon="ti ti-brand-whatsapp" />

        <div class="card-body">
            <form action="{{ route('backend.sms-settings.test-whatsapp') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-12 col-sm-6 col-md-4">
                    <input type="text" name="test_mobile" class="form-control"
                           placeholder="9000000001" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="ti ti-brand-whatsapp"></i> @lang('smsmanager::text.send_test_whatsapp')
                    </button>
                </div>
                <div class="col-12">
                    <small class="text-muted">@lang('smsmanager::text.send_test_whatsapp_help')</small>
                </div>
            </form>
        </div>
    </div>
@endsection
