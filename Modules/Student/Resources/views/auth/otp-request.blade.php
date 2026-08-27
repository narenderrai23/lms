{{-- Student OTP request — extends the shared standalone Tailwind OTP layout.
     All backend wiring (guard detection, $sendOtpRoute / $loginRoute,
     email/mobile fields, validation, old() values, password-login fallback)
     is preserved. --}}
@php
    $otpGuard = $guard ?? 'student';
    $emailOtp = \App\Support\LoginMethods::enabled($otpGuard, 'email_otp');
    $phoneOtp = \App\Support\LoginMethods::enabled($otpGuard, 'phone_otp');

    // SMS is the preferred default channel when it is enabled.
    $activeMethod = old('method', session('otp_method', $phoneOtp ? 'sms' : 'email'));

    // If the remembered/chosen method is disabled, fall back to an enabled one.
    if ($activeMethod === 'email' && ! $emailOtp) {
        $activeMethod = 'sms';
    } elseif ($activeMethod === 'sms' && ! $phoneOtp) {
        $activeMethod = 'email';
    }

    $bothMethods = $emailOtp && $phoneOtp;
@endphp

@extends('student::auth.layouts.otp')

@section('title', __('Student OTP Login'))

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
    <p class="mx-auto mt-4 max-w-xs text-lg font-medium text-white/85">
        {{ __('Choose Email or SMS and receive a one-time code to sign in.') }}
    </p>
@endsection

@section('content')
    {{-- heading --}}
    <div class="mb-8 text-center">
        <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-brand/10 px-3 py-1.5 text-[13px] font-semibold text-brand">
            <i class="ti ti-shield-lock"></i>{{ __('Student OTP Login') }}
        </span>
        <h2 class="text-2xl font-bold text-slate-900">{{ __('Get a one-time code') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Pick a channel and we will send you a 4-digit code.') }}</p>
        <x-auth-session-status class="mt-3 text-center text-sm text-emerald-600" :status="session('status')" />
    </div>

    {{-- channel tabs --}}
    @if ($bothMethods)
    <div class="mb-6 grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1" role="tablist">
        <button type="button" data-otp-tab="sms"
                class="otp-tab flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-sm font-semibold transition
                       {{ $activeMethod === 'sms' ? 'bg-white text-brand-dark shadow-sm' : 'text-slate-500 hover:text-brand' }}">
            <i class="ti ti-device-mobile text-base"></i>{{ __('SMS OTP') }}
        </button>
        <button type="button" data-otp-tab="email"
                class="otp-tab flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-sm font-semibold transition
                       {{ $activeMethod === 'email' ? 'bg-white text-brand-dark shadow-sm' : 'text-slate-500 hover:text-brand' }}">
            <i class="ti ti-mail-filled text-base"></i>{{ __('Email OTP') }}
        </button>
    </div>
    @endif

    {{-- Email pane --}}
    @if ($emailOtp)
    <div data-otp-pane="email" class="{{ $activeMethod === 'email' ? '' : 'hidden' }}">
        <form method="POST" action="{{ route($sendOtpRoute) }}" class="space-y-5">
            @csrf
            <input type="hidden" name="method" value="email">

            @if ($errors->any() && $activeMethod === 'email')
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Email Address') }}</label>
                <div class="relative">
                    <input type="email" name="email" id="email"
                           value="{{ old('method') === 'email' ? old('email') : '' }}"
                           placeholder="student@example.com"
                           {{ $activeMethod === 'email' ? 'required autofocus' : '' }}
                           class="w-full rounded-lg border @error('email') border-red-400 @else border-slate-300 @enderror bg-white px-4 py-2.5 pr-11 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:ring-2 focus:ring-brand/30">
                    <i class="ti ti-mail pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>
                </div>
                @error('email')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:ring-2 focus:ring-brand/40">
                <i class="ti ti-send"></i>{{ __('Send Email OTP') }}
            </button>
        </form>
    </div>
    @endif

    {{-- SMS pane --}}
    @if ($phoneOtp)
    <div data-otp-pane="sms" class="{{ $activeMethod === 'sms' ? '' : 'hidden' }}">
        <form method="POST" action="{{ route($sendOtpRoute) }}" class="space-y-5">
            @csrf
            <input type="hidden" name="method" value="sms">

            @if ($errors->any() && $activeMethod === 'sms')
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="mobile" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Mobile Number') }}</label>
                <div class="relative">
                    <input type="tel" name="mobile" id="mobile"
                           value="{{ old('method') === 'sms' ? old('mobile') : '' }}"
                           placeholder="+91 9876543210"
                           inputmode="tel" pattern="[0-9+\s\-]*"
                           {{ $activeMethod === 'sms' ? 'required autofocus' : '' }}
                           class="w-full rounded-lg border @error('mobile') border-red-400 @else border-slate-300 @enderror bg-white px-4 py-2.5 pr-11 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand focus:ring-2 focus:ring-brand/30">
                    <i class="ti ti-phone pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>
                </div>
                @error('mobile')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:ring-2 focus:ring-brand/40">
                <i class="ti ti-send"></i>{{ __('Send SMS OTP') }}
            </button>
        </form>
    </div>
    @endif

    {{-- back to password login --}}
    @if (\App\Support\LoginMethods::passwordEnabled($otpGuard))
    <div class="mt-6 text-center">
        <a href="{{ route($loginRoute) }}" class="inline-flex items-center gap-1 text-[13px] font-medium text-brand hover:underline">
            <i class="ti ti-arrow-left"></i>{{ __('Back to password login') }}
        </a>
    </div>
    @endif
@endsection

@section('scripts')
    @if ($bothMethods)
    <script>
        (function () {
            const tabs  = document.querySelectorAll('[data-otp-tab]');
            const panes = document.querySelectorAll('[data-otp-pane]');

            function activate(method) {
                tabs.forEach(function (tab) {
                    const on = tab.dataset.otpTab === method;
                    tab.classList.toggle('bg-white', on);
                    tab.classList.toggle('text-brand-dark', on);
                    tab.classList.toggle('shadow-sm', on);
                    tab.classList.toggle('text-slate-500', !on);
                });
                panes.forEach(function (pane) {
                    const on = pane.dataset.otpPane === method;
                    pane.classList.toggle('hidden', !on);
                    if (on) {
                        const focusable = pane.querySelector('input:not([type=hidden])');
                        if (focusable) focusable.focus();
                    }
                });
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    activate(tab.dataset.otpTab);
                });
            });
        })();
    </script>
    @endif
@endsection
