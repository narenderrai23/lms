{{-- OTP request for the admin, center and trainer panels — all three render
     `auth.otp-request` (HandlesOtpLogin::getAuthViewPrefix returns 'auth.').

     Bootstrap counterpart of the student page (student::auth.otp-request).
     Each channel owns its own <form> because the endpoint expects a different
     field per method: `email` for method=email, `mobile` for method=sms
     (see HandlesOtpLogin::sendOtp). Tabs are Bootstrap pills — the bundle is
     already loaded by the layout, so no custom JS is needed. --}}
@php
    $otpGuard = $guard ?? 'web';
    $emailOtp = \App\Support\LoginMethods::enabled($otpGuard, 'email_otp');
    $phoneOtp = \App\Support\LoginMethods::enabled($otpGuard, 'phone_otp');

    // After a failed send, old('method') keeps the user on the tab they used.
    $activeMethod = old('method', session('otp_method', $emailOtp ? 'email' : 'sms'));

    // Fall back when the remembered channel has since been disabled.
    if ($activeMethod === 'email' && ! $emailOtp) {
        $activeMethod = 'sms';
    } elseif ($activeMethod === 'sms' && ! $phoneOtp) {
        $activeMethod = 'email';
    }

    $bothMethods = $emailOtp && $phoneOtp;
@endphp

@extends('layouts.auth-head')

@section('title', __('OTP Login'))

@section('panel-bg', 'linear-gradient(135deg, #1a1f36 0%, #2d3561 100%)')
@section('btn-color', '#4f46e5')
@section('link-color', '#4f46e5')

@section('panel-content')
    <h1 class="text-white fs-40 fw-bold">
        {{ __('Secure sign in') }}<br>{{ __('with a one-time code.') }}
    </h1>
    <p class="text-white-50 fs-20 fw-semibold mb-0">
        {{ __('Choose Email or SMS and receive a one-time code to sign in.') }}
    </p>
@endsection

@push('after-styles')
<style>
    /* Accent matches the btn-color section defined above. Do not write that
       section name with a leading @ here — Blade parses directives inside
       <style> blocks and would silently open an unclosed output buffer. */
    .otp-badge {
        background-color: rgba(79, 70, 229, .1);
        color: #4f46e5;
        border-radius: 999px;
        padding: .375rem .75rem;
        font-size: 13px;
        font-weight: 600;
    }

    /* Channel tabs, styled as a segmented control. */
    .otp-method-tabs {
        background-color: #f1f2f6;
        border-radius: .75rem;
        padding: .25rem;
        gap: .25rem;
    }
    .otp-method-tabs .nav-link {
        border-radius: .5rem;
        color: #6b7280;
        font-weight: 600;
        font-size: .875rem;
        padding: .625rem .75rem;
        transition: background-color .15s ease-in-out, color .15s ease-in-out;
    }
    .otp-method-tabs .nav-link:hover {
        color: #4f46e5;
    }
    /* Beats Bootstrap's own `.nav-pills .nav-link.active` blue fill. */
    .otp-method-tabs.nav-pills .nav-link.active {
        background-color: #fff;
        color: #1a1f36;
        box-shadow: 0 1px 3px rgba(16, 24, 40, .12);
    }

    /* Trailing icon inside the text fields. */
    .otp-field {
        padding-right: 2.5rem;
    }
    .otp-field-icon {
        position: absolute;
        right: .875rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.125rem;
        color: #9ca3af;
        pointer-events: none;
    }
</style>
@endpush

@section('content')
    <div class="text-center mb-4">
        <span class="otp-badge d-inline-flex align-items-center gap-1 mb-3">
            <i class="ti ti-shield-lock"></i>{{ __('OTP Login') }}
        </span>
        <h2 class="fs-28 fw-bold mb-1">{{ __('Get a one-time code') }}</h2>
        <p class="text-muted mb-0">{{ __('Pick a channel and we will send you a 4-digit code.') }}</p>
        <x-auth-session-status class="text-center mt-2" :status="session('status')" />
    </div>

    <div>
        @if ($bothMethods)
    <ul class="nav nav-pills otp-method-tabs mb-4" role="tablist">
        <li class="nav-item flex-fill" role="presentation">
            <button type="button" role="tab"
                    class="nav-link w-100 d-flex align-items-center justify-content-center gap-2 {{ $activeMethod === 'email' ? 'active' : '' }}"
                    id="otp-tab-email" data-bs-toggle="pill" data-bs-target="#otp-pane-email"
                    aria-controls="otp-pane-email" aria-selected="{{ $activeMethod === 'email' ? 'true' : 'false' }}">
                <i class="ti ti-mail-filled"></i>{{ __('Email OTP') }}
            </button>
        </li>
        <li class="nav-item flex-fill" role="presentation">
            <button type="button" role="tab"
                    class="nav-link w-100 d-flex align-items-center justify-content-center gap-2 {{ $activeMethod === 'sms' ? 'active' : '' }}"
                    id="otp-tab-sms" data-bs-toggle="pill" data-bs-target="#otp-pane-sms"
                    aria-controls="otp-pane-sms" aria-selected="{{ $activeMethod === 'sms' ? 'true' : 'false' }}">
                <i class="ti ti-device-mobile"></i>{{ __('SMS OTP') }}
            </button>
        </li>
    </ul>
    @endif

    <div class="tab-content">
        {{-- ── Email pane ── --}}
        @if ($emailOtp)
        <div class="tab-pane fade {{ $activeMethod === 'email' ? 'show active' : '' }}"
             id="otp-pane-email" role="tabpanel" aria-labelledby="otp-tab-email">
            <form method="POST" action="{{ route($sendOtpRoute) }}">
                @csrf
                <input type="hidden" name="method" value="email">

                @if ($errors->any() && $activeMethod === 'email')
                    <div class="alert alert-danger py-2 px-3 mb-4 fs-14" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('Email Address') }}</label>
                    <div class="position-relative">
                        <input type="email" id="email" name="email"
                               value="{{ old('method') === 'email' ? old('email') : '' }}"
                               class="form-control otp-field @error('email') is-invalid @enderror"
                               required {{ $activeMethod === 'email' ? 'autofocus' : '' }}>
                        <i class="ti ti-mail otp-field-icon"></i>
                    </div>
                    @error('email')
                        <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn portal-btn text-white w-100 py-2 fs-16 fw-semibold d-flex align-items-center justify-content-center gap-2">
                    <i class="ti ti-send"></i>{{ __('Send Email OTP') }}
                </button>
            </form>
        </div>
        @endif

        {{-- ── SMS pane ── --}}
        @if ($phoneOtp)
        <div class="tab-pane fade {{ $activeMethod === 'sms' ? 'show active' : '' }}"
             id="otp-pane-sms" role="tabpanel" aria-labelledby="otp-tab-sms">
            <form method="POST" action="{{ route($sendOtpRoute) }}">
                @csrf
                <input type="hidden" name="method" value="sms">

                @if ($errors->any() && $activeMethod === 'sms')
                    <div class="alert alert-danger py-2 px-3 mb-4 fs-14" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label" for="mobile">{{ __('Mobile Number') }}</label>
                    <div class="position-relative">
                        <input type="tel" id="mobile" name="mobile"
                               value="{{ old('method') === 'sms' ? old('mobile') : '' }}"
                               inputmode="tel" pattern="[0-9+\s\-]*"
                               class="form-control otp-field @error('mobile') is-invalid @enderror"
                               required {{ $activeMethod === 'sms' ? 'autofocus' : '' }}>
                        <i class="ti ti-phone otp-field-icon"></i>
                    </div>
                    @error('mobile')
                        <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn portal-btn text-white w-100 py-2 fs-16 fw-semibold d-flex align-items-center justify-content-center gap-2">
                    <i class="ti ti-send"></i>{{ __('Send SMS OTP') }}
                </button>
            </form>
        </div>
        @endif
    </div>
    </div>

    @if (\App\Support\LoginMethods::passwordEnabled($otpGuard))
    <div class="text-center mt-4">
        <a href="{{ route($loginRoute) }}" class="portal-link text-decoration-none fw-semibold d-inline-flex align-items-center gap-1">
            <i class="ti ti-arrow-left"></i>{{ __('Back to password login') }}
        </a>
    </div>
    @endif
@endsection
