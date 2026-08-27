{{-- Admin OTP verify — rendered as `auth.otp-verify` because the admin
     LoginController::getAuthViewPrefix returns 'auth.'. The trainer and center
     guards have their own branded copies of this page in their modules
     (trainer::auth.otp-verify / center::auth.otp-verify).

     All backend wiring is preserved: hidden `identifier`/`method`/`otp_code`
     fields posted to $authenticateOtpRoute (see HandlesOtpLogin::verifyOtp).
     The digit boxes are a front-end nicety only — the server reads the hidden
     otp_code field, which the inline script keeps in sync. --}}
@php
    $channelLabel = $method === 'sms' ? __('SMS') : __('Email');
    $maskedTarget = $method === 'sms'
        ? preg_replace('/.(?=.{4})/', '•', $identifier)
        : (function ($e) {
            [$user, $domain] = array_pad(explode('@', $e, 2), 2, '');
            $maskedUser = strlen($user) <= 2 ? $user : substr($user, 0, 2) . str_repeat('•', max(strlen($user) - 2, 1));
            return $maskedUser . ($domain !== '' ? '@' . $domain : '');
        })($identifier);
@endphp

@extends('layouts.auth-head')

@section('title', __('Verify Admin OTP'))

{{-- Admin — dark navy panel (matches auth.login) --}}
@section('panel-bg', 'linear-gradient(135deg, #1a1f36 0%, #2d3561 100%)')
@section('btn-color', '#4f46e5')
@section('link-color', '#4f46e5')

{{-- The layout paints bg.jpg (photo artwork with its own baked-in text) on the
     panel via an inline style; the pushed CSS below replaces it with a clean
     brand gradient so this content can own the panel. --}}
@section('panel-content')
    <div class="panel-deco panel-deco-1"></div>
    <div class="panel-deco panel-deco-2"></div>

    <div class="position-relative">
        <div class="panel-icon mx-auto mb-4">
            <i class="ti ti-lock-check"></i>
        </div>
        <h1 class="text-white fs-40 fw-bold mb-2">
            One code away<br>from your dashboard.
        </h1>
        <p class="panel-sub fs-16 fw-semibold mb-4">
            Enter the 4-digit code we just sent you to finish signing in.
        </p>

        <div class="panel-points mx-auto text-start">
            <div class="panel-point">
                <i class="ti ti-shield-check"></i>{{ __('Works once, then it is discarded') }}
            </div>
            <div class="panel-point">
                <i class="ti ti-clock-hour-4"></i>{{ __('Valid for the next 10 minutes') }}
            </div>
            <div class="panel-point">
                <i class="ti ti-eye-off"></i>{{ __('Never share your code with anyone') }}
            </div>
        </div>
    </div>
@endsection

@push('after-styles')
<style>
    /* Accent matches the admin indigo set in the sections above. Do not write
       a section name with a leading @ here — Blade parses directives inside
       <style> blocks and would silently open an unclosed output buffer. */

    /* The layout hardcodes bg.jpg as an inline style on the panel; !important
       is the only way to beat an inline declaration from a stylesheet. */
    .portal-panel {
        background-image: linear-gradient(135deg, #14182b 0%, #2d3561 55%, #4f46e5 100%) !important;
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
        color: #c7d2fe;
    }

    .otp-badge {
        background-color: #eef2ff;
        color: #4f46e5;
        border-radius: 999px;
        padding: .375rem .75rem;
        font-size: 13px;
        font-weight: 600;
    }

    .otp-digit {
        width: 56px;
        height: 56px;
        font-size: 24px;
        font-weight: 600;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        transition: all .15s ease;
        padding: 0;
    }
    .otp-digit:focus {
        border-color: #4f46e5;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, .18);
        outline: none;
    }
    .otp-digit.filled {
        border-color: #4f46e5;
        background: #eef2ff;
        color: #1a1f36;
    }
    .otp-digit.is-invalid {
        border-color: #dc3545;
    }
    @media (max-width: 380px) {
        .otp-digit { width: 48px; height: 48px; font-size: 20px; }
    }

    /* Groups the code inputs and submit so they read as one unit. */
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
        background: linear-gradient(135deg, #1a1f36 0%, #4f46e5 100%);
        color: #fff;
        font-size: 1.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px rgba(79, 70, 229, .3);
    }
</style>
@endpush

@section('content')
{{-- Single wrapper: the layout's flex column is justify-content-between, so
     multiple top-level blocks here would be spread down the whole viewport. --}}
<div class="w-100">
    <div class="text-center mb-4">
        <div class="otp-icon-circle mb-3">
            <i class="ti {{ $method === 'sms' ? 'ti-device-mobile-message' : 'ti-mail-opened' }}"></i>
        </div>
        <div>
            <span class="otp-badge d-inline-flex align-items-center gap-1 mb-2">
                <i class="ti ti-shield-check"></i>{{ $channelLabel }} {{ __('OTP') }}
            </span>
        </div>
        <h2 class="fs-28 fw-bold mb-1">{{ __('Enter your code') }}</h2>
        <p class="text-muted mb-1">
            {{ __('We sent a 4-digit code via') }} <strong>{{ $channelLabel }}</strong> {{ __('to') }}
        </p>
        <p class="fw-semibold text-dark mb-0">{{ $maskedTarget }}</p>
        <x-auth-session-status class="text-center mt-2" :status="session('status')" />
    </div>

    <form method="POST" action="{{ route($authenticateOtpRoute) }}" id="otpVerifyForm">
        @csrf

        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 mb-4 fs-14" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <input type="hidden" name="identifier" value="{{ $identifier }}">
        <input type="hidden" name="method" value="{{ $method }}">
        <input type="hidden" name="otp_code" id="otp_code" value="{{ old('otp_code') }}">

        <div class="otp-card">
            <div class="mb-4">
                <label class="form-label d-block text-center mb-3">{{ __('One-Time Code') }}</label>
                <div class="d-flex justify-content-center gap-2">
                    @for ($i = 0; $i < 4; $i++)
                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                               class="otp-digit form-control text-center @error('otp_code') is-invalid @enderror"
                               data-otp-index="{{ $i }}" autocomplete="one-time-code"
                               {{ $i === 0 ? 'autofocus' : '' }} aria-label="{{ __('Digit') }} {{ $i + 1 }}">
                    @endfor
                </div>
                @error('otp_code')
                    <div class="invalid-feedback d-block mt-2 text-center">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn portal-btn text-white w-100 py-2 fs-16 fw-semibold d-flex align-items-center justify-content-center gap-2">
                <i class="ti ti-login"></i>{{ __('Verify & Sign In') }}
            </button>
        </div>
    </form>

    <div class="text-center mt-4 text-muted fs-14">
        {{ __("Didn't receive the code?") }}
        <a href="{{ route('admin.login.otp.request') }}" class="portal-link text-decoration-none fw-semibold">{{ __('Resend') }}</a>
    </div>

    <div class="text-center mt-2">
        <a href="{{ route($loginRoute) }}" class="portal-link text-decoration-none fs-13 d-inline-flex align-items-center gap-1">
            <i class="ti ti-arrow-left"></i>{{ __('Back to login') }}
        </a>
    </div>
</div>

@push('after-scripts')
<script>
(function () {
    const digits = document.querySelectorAll('.otp-digit');
    const hidden = document.getElementById('otp_code');
    const form   = document.getElementById('otpVerifyForm');

    const sync = () => {
        const value = Array.from(digits).map(d => d.value).join('');
        hidden.value = value;
        digits.forEach(d => d.classList.toggle('filled', d.value !== ''));
        return value;
    };

    // After a failed submit old('otp_code') survives in the hidden field —
    // spread it back over the boxes so the user sees what they typed.
    const prefill = (hidden.value || '').toString().slice(0, digits.length);
    if (prefill) {
        prefill.split('').forEach((ch, i) => { if (digits[i]) digits[i].value = ch; });
        sync();
    }

    digits.forEach((input, idx) => {
        input.addEventListener('input', (e) => {
            const v = e.target.value.replace(/\D/g, '');
            e.target.value = v.slice(-1);
            if (e.target.value && idx < digits.length - 1) digits[idx + 1].focus();
            if (sync().length === digits.length) form.submit();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !e.target.value && idx > 0) {
                digits[idx - 1].focus();
                digits[idx - 1].value = '';
                sync();
            }
            if (e.key === 'ArrowLeft' && idx > 0) digits[idx - 1].focus();
            if (e.key === 'ArrowRight' && idx < digits.length - 1) digits[idx + 1].focus();
        });

        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, digits.length);
            if (!text) return;
            text.split('').forEach((ch, i) => { if (digits[i]) digits[i].value = ch; });
            digits[Math.min(text.length, digits.length - 1)].focus();
            if (sync().length === digits.length) form.submit();
        });
    });
})();
</script>
@endpush
@endsection
