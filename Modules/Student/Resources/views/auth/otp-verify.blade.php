{{-- Student OTP verify — extends the shared standalone Tailwind OTP layout.
     All backend wiring ($authenticateOtpRoute, $loginRoute, $identifier,
     $method, otp_code hidden field, validation, old() values, resend link)
     is preserved. --}}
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

@extends('student::auth.layouts.otp')

@section('title', __('Verify Student OTP'))

@section('head')
    <style>
        /* Backdrop for the left brand panel. The brand gradient lives on the
           aside via @yield('panel-class'); this only sets the image. */
        .authentication-bg {
            background-image: url("{{ asset('assets/img/bg/attendance-bg-1.png') }}");
            background-position: center;
        }
    </style>
@endsection

@section('panel-class', 'bg-brand-dark authentication-bg')

@section('brand')
    <p class="text-lg font-medium text-white/90">
        {{ __('Enter the 4-digit code we just sent to complete your secure sign in.') }}
    </p>
@endsection

@section('content')
    {{-- heading --}}
    <div class="mb-8 text-center">
        <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-brand/10 px-3 py-1.5 text-[13px] font-semibold text-brand">
            <i class="ti ti-shield-check"></i>{{ $channelLabel }} {{ __('OTP') }}
        </span>
        <h2 class="text-2xl font-bold text-slate-900">{{ __('Enter your code') }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ __('We sent a 4-digit code via') }} <strong class="font-semibold text-slate-700">{{ $channelLabel }}</strong> {{ __('to') }}
        </p>
        <p class="mt-0.5 text-sm font-semibold text-slate-900">{{ $maskedTarget }}</p>
        <x-auth-session-status class="mt-3 text-center text-sm text-emerald-600" :status="session('status')" />
    </div>

    <form method="POST" action="{{ route($authenticateOtpRoute) }}" id="otpVerifyForm" class="space-y-5">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <input type="hidden" name="identifier" value="{{ $identifier }}">
        <input type="hidden" name="method" value="{{ $method }}">
        <input type="hidden" name="otp_code" id="otp_code" value="{{ old('otp_code') }}">

        <div>
            <label class="mb-3 block text-center text-sm font-medium text-slate-700">{{ __('One-Time Code') }}</label>
            <div class="flex justify-center gap-2 sm:gap-3">
                @for ($i = 0; $i < 4; $i++)
                    <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                           class="otp-digit h-14 w-12 rounded-xl border-[1.5px] @error('otp_code') border-red-400 @else border-slate-200 @enderror bg-slate-50 text-center text-2xl font-semibold text-slate-900 outline-none transition focus:border-brand focus:bg-white focus:ring-[3px] focus:ring-brand/20"
                           data-otp-index="{{ $i }}" autocomplete="one-time-code"
                           {{ $i === 0 ? 'autofocus' : '' }}>
                @endfor
            </div>
            @error('otp_code')
                <p class="mt-2 text-center text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:ring-2 focus:ring-brand/40">
            <i class="ti ti-login"></i>{{ __('Verify & Sign In') }}
        </button>
    </form>

    {{-- resend --}}
    <div class="mt-6 text-center text-sm text-slate-500">
        {{ __("Didn't receive the code?") }}
        <a href="{{ route('student.login.otp.request') }}" class="ml-1 font-semibold text-brand hover:underline">
            {{ __('Resend') }}
        </a>
    </div>

    {{-- back to login --}}
    <div class="mt-2 text-center">
        <a href="{{ route($loginRoute) }}" class="inline-flex items-center gap-1 text-[13px] font-medium text-brand hover:underline">
            <i class="ti ti-arrow-left"></i>{{ __('Back to login') }}
        </a>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('assets/js/otp.js') }}"></script>
    <script>
    (function () {
        const digits = document.querySelectorAll('.otp-digit');
        const hidden = document.getElementById('otp_code');
        const form   = document.getElementById('otpVerifyForm');

        const filledClasses = ['border-brand', 'bg-brand/10'];

        const sync = () => {
            const value = Array.from(digits).map(d => d.value).join('');
            hidden.value = value;
            digits.forEach(d => filledClasses.forEach(c => d.classList.toggle(c, d.value !== '')));
            return value;
        };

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
                const next = Math.min(text.length, digits.length - 1);
                digits[next].focus();
                if (sync().length === digits.length) form.submit();
            });
        });
    })();
    </script>
@endsection
