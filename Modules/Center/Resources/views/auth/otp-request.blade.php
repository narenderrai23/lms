{{-- Clinic OTP request — center-branded version of the shared `auth.otp-request`.
     Rendered by HandlesOtpLogin::showOtpRequestForm because the center
     LoginController::getAuthViewPrefix returns 'center::auth.'.

     Each channel owns its own <form> because the endpoint expects a different
     field per method: `email` for method=email, `mobile` for method=sms
     (see HandlesOtpLogin::sendOtp). Tabs are Bootstrap pills — the bundle is
     already loaded by the layout, so no custom JS is needed. --}}
@php
    $otpGuard = $guard ?? 'center';
    $emailOtp = \App\Support\LoginMethods::enabled($otpGuard, 'email_otp');
    $phoneOtp = \App\Support\LoginMethods::enabled($otpGuard, 'phone_otp');

    // After a failed send, old('method') keeps the user on the tab they used.
    // SMS is the preferred default channel when it is enabled.
    $activeMethod = old('method', session('otp_method', $phoneOtp ? 'sms' : 'email'));

    // Fall back when the remembered channel has since been disabled.
    if ($activeMethod === 'email' && ! $emailOtp) {
        $activeMethod = 'sms';
    } elseif ($activeMethod === 'sms' && ! $phoneOtp) {
        $activeMethod = 'email';
    }

    $bothMethods = $emailOtp && $phoneOtp;
@endphp

@extends('layouts.auth-head')

@section('title', __('Clinic OTP Login'))

{{-- Clinic — amber/orange gradient panel (matches center::auth.login) --}}
@section('panel-bg', 'linear-gradient(135deg, #7c3a00 0%, #e07b00 100%)')
@section('btn-color', '#e07b00')
@section('link-color', '#e07b00')

{{-- The layout paints bg.jpg (photo artwork with its own baked-in text) on the
     panel via an inline style; the pushed CSS below replaces it with a clean
     brand gradient so this content can own the panel. --}}
@section('panel-content')
    <div class="panel-deco panel-deco-1"></div>
    <div class="panel-deco panel-deco-2"></div>

    <div class="position-relative">
        <div class="panel-icon mx-auto mb-4">
            <i class="ti ti-building-hospital"></i>
        </div>
        <h1 class="text-white fs-40 fw-bold mb-2">
            Serve. Care.<br>Excel.
        </h1>
        <p class="panel-sub fs-16 fw-semibold mb-4">
            Appointments, staff and daily operations — one code away.
        </p>

        <div class="panel-points mx-auto text-start">
            <div class="panel-point">
                <i class="ti ti-calendar-heart"></i>{{ __('Manage appointments & schedules') }}
            </div>
            <div class="panel-point">
                <i class="ti ti-users-group"></i>{{ __('Coordinate your staff & trainers') }}
            </div>
            <div class="panel-point">
                <i class="ti ti-report-analytics"></i>{{ __('Track daily operations & reports') }}
            </div>
        </div>
    </div>
@endsection

@push('after-styles')
<style>
    /* Accent matches the clinic amber set in the sections above. Do not write
       a section name with a leading @ here — Blade parses directives inside
       <style> blocks and would silently open an unclosed output buffer. */

    /* The layout hardcodes bg.jpg as an inline style on the panel; !important
       is the only way to beat an inline declaration from a stylesheet. */
    .portal-panel {
        background-image: linear-gradient(135deg, #6b3200 0%, #b35c00 55%, #e07b00 100%) !important;
        overflow: hidden; /* keeps the deco circles inside the panel */
    }

    /* Soft translucent circles behind the panel copy. */
    .panel-deco {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, .08);
        pointer-events: none;
    }
    .panel-deco-1 { width: 340px; height: 340px; top: -90px; right: -90px; }
    .panel-deco-2 { width: 260px; height: 260px; bottom: -70px; left: -70px; }

    .panel-icon {
        width: 88px;
        height: 88px;
        border-radius: 24px;
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .25);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: #fff;
    }

    .panel-sub {
        color: rgba(255, 255, 255, .75);
    }

    .panel-points {
        max-width: 320px;
        display: flex;
        flex-direction: column;
        gap: .75rem;
    }
    .panel-point {
        display: flex;
        align-items: center;
        gap: .65rem;
        color: #fff;
        font-weight: 600;
        font-size: .9rem;
        background: rgba(255, 255, 255, .1);
        border: 1px solid rgba(255, 255, 255, .15);
        border-radius: .75rem;
        padding: .6rem .9rem;
    }
    .panel-point .ti {
        font-size: 1.15rem;
        color: #ffe3bf;
    }

    .otp-badge {
        background-color: #fff3e0;
        color: #e07b00;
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
        color: #e07b00;
    }
    /* Beats Bootstrap's own `.nav-pills .nav-link.active` blue fill. */
    .otp-method-tabs.nav-pills .nav-link.active {
        background-color: #fff;
        color: #7c3a00;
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

    .otp-hint {
        color: #6b7280;
        font-size: 13px;
    }
    .otp-hint .ti {
        color: #e07b00;
    }

    /* Groups the channel tabs and form so they read as one unit. */
    .otp-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
    }

    .otp-icon-circle {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: linear-gradient(135deg, #7c3a00 0%, #e07b00 100%);
        color: #fff;
        font-size: 1.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px rgba(224, 123, 0, .3);
    }
</style>
@endpush

@section('content')
{{-- Single wrapper: the layout's flex column is justify-content-between, so
     multiple top-level blocks here would be spread down the whole viewport. --}}
<div class="w-100">
    <div class="text-center mb-4">
        <div class="otp-icon-circle mb-3">
            <i class="ti ti-shield-lock"></i>
        </div>
        <div>
            <span class="otp-badge d-inline-flex align-items-center gap-1 mb-2">
                <i class="ti ti-building-hospital"></i>{{ __('Clinic Portal') }}
            </span>
        </div>
        <h2 class="fs-28 fw-bold mb-1">{{ __('Sign in with a code') }}</h2>
        <p class="text-muted mb-0">{{ __('Pick a channel and we will send you a 4-digit code.') }}</p>
        <x-auth-session-status class="text-center mt-2" :status="session('status')" />
    </div>

    <div class="otp-card">
        @if ($bothMethods)
        <ul class="nav nav-pills otp-method-tabs mb-4" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
                <button type="button" role="tab"
                        class="nav-link w-100 d-flex align-items-center justify-content-center gap-2 {{ $activeMethod === 'sms' ? 'active' : '' }}"
                        id="otp-tab-sms" data-bs-toggle="pill" data-bs-target="#otp-pane-sms"
                        aria-controls="otp-pane-sms" aria-selected="{{ $activeMethod === 'sms' ? 'true' : 'false' }}">
                    <i class="ti ti-device-mobile"></i>{{ __('SMS OTP') }}
                </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
                <button type="button" role="tab"
                        class="nav-link w-100 d-flex align-items-center justify-content-center gap-2 {{ $activeMethod === 'email' ? 'active' : '' }}"
                        id="otp-tab-email" data-bs-toggle="pill" data-bs-target="#otp-pane-email"
                        aria-controls="otp-pane-email" aria-selected="{{ $activeMethod === 'email' ? 'true' : 'false' }}">
                    <i class="ti ti-mail-filled"></i>{{ __('Email OTP') }}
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
                                   placeholder="center@example.com"
                                   class="form-control otp-field @error('email') is-invalid @enderror"
                                   required {{ $activeMethod === 'email' ? 'autofocus' : '' }}>
                            <i class="ti ti-mail otp-field-icon"></i>
                        </div>
                        @error('email')
                            <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn portal-btn text-white w-100 py-2 fs-16 fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="ti ti-send"></i>{{ __('Email me the code') }}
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
                        <i class="ti ti-send"></i>{{ __('Text me the code') }}
                    </button>
                </form>
            </div>
            @endif
        </div>
    </div>

    <p class="otp-hint d-flex align-items-center justify-content-center gap-1 mt-3 mb-0">
        <i class="ti ti-shield-lock"></i>{{ __('Your code works once and expires in 10 minutes.') }}
    </p>

    @if (\App\Support\LoginMethods::passwordEnabled($otpGuard))
    <div class="text-center mt-4">
        <a href="{{ route($loginRoute) }}" class="portal-link text-decoration-none fw-semibold d-inline-flex align-items-center gap-1">
            <i class="ti ti-arrow-left"></i>{{ __('Back to password login') }}
        </a>
    </div>
    @endif
</div>
@endsection
