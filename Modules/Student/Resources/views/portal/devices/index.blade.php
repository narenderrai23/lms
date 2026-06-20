@extends('student::portal.layouts.app')

@section('title', 'Logged In Devices')

@section('content')

@php
    // Password confirmation only makes sense when the account has a password.
    // Students may have a null password (manual/optional), so for them we skip
    // the confirmation modal and submit the logout action directly.
    $hasPassword = (bool) (auth('student')->user()?->getAuthPassword());
@endphp

<div class="max-w-3xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="animate-fade-up">
        <h1 class="text-2xl font-extrabold">{{ __('Logged In Devices') }}</h1>
        <p class="text-slate-500 mt-1 text-sm">
            {{ __('Manage and log out your active sessions on other browsers and devices.') }}
        </p>
    </div>

    @if ($sessionDriver !== 'redis')
        <div class="rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 p-5 flex gap-3">
            <i class="ti ti-alert-triangle text-xl"></i>
            <div>
                <p class="font-semibold">{{ __('Device tracking is not enabled') }}</p>
                <p class="text-sm mt-1">{{ __('Set SESSION_DRIVER=redis to see your active devices here.') }}</p>
            </div>
        </div>
    @endif

    {{-- Sessions list --}}
    <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 overflow-hidden animate-fade-up" style="animation-delay: 80ms">
        @forelse ($sessions as $session)
            <div class="flex items-center gap-4 p-5 animate-fade-up {{ ! $loop->last ? 'border-b border-slate-100' : '' }}"
                 style="animation-delay: {{ 120 + $loop->index * 60 }}ms">
                <span class="grid place-items-center w-12 h-12 rounded-2xl shrink-0
                             {{ $session->is_current_device ? 'bg-brand-50 text-brand-600' : 'bg-slate-50 text-slate-500' }}">
                    <i class="{{ $session->device['icon'] }} text-2xl"></i>
                </span>

                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-sm">
                        {{ $session->device['platform'] }} · {{ $session->device['browser'] }}
                    </p>
                    <p class="text-xs text-slate-400 mt-0.5 flex flex-wrap gap-x-3 gap-y-1">
                        <span class="inline-flex items-center gap-1">
                            <i class="ti ti-map-pin"></i>
                            <span class="font-medium text-slate-500">{{ __('IP') }}:</span>
                            <span class="font-mono">{{ $session->ip_address ?? __('Unknown IP') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <i class="ti ti-clock"></i>
                            @if ($session->is_current_device)
                                <span class="text-emerald-600 font-semibold">{{ __('This device') }}</span>
                            @else
                                {{ __('Last active') }} {{ $session->last_active->diffForHumans() }}
                            @endif
                        </span>
                    </p>
                </div>

                @if ($session->is_current_device)
                    <span class="text-xs font-semibold px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 shrink-0">
                        {{ __('Current') }}
                    </span>
                @endif
            </div>
        @empty
            <div class="py-14 text-center">
                <i class="ti ti-devices text-5xl text-slate-300"></i>
                <h5 class="mt-3 font-semibold text-lg">{{ __('No active sessions found') }}</h5>
                <p class="text-slate-500 text-sm">{{ __('Your active devices will appear here.') }}</p>
            </div>
        @endforelse
    </div>

    {{-- Log out other devices --}}
    @if ($sessions->count() > 1)
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 160ms">
            <h3 class="font-bold">{{ __('Log out other devices') }}</h3>
            <p class="text-sm text-slate-500 mt-1">
                {{ __('If needed, you may log out of all of your other browser sessions across all of your devices. Your current session will remain active.') }}
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                @if ($hasPassword)
                    {{-- Account has a password → confirm via modal. --}}
                    <button type="button" onclick="window.openLogoutOthersModal()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold text-sm shadow-sm hover:bg-rose-700 transition">
                        <i class="ti ti-logout"></i>{{ __('Log out other browser sessions') }}
                    </button>
                    <button type="button" onclick="window.openLogoutAllModal()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-rose-200 bg-white text-rose-600 font-semibold text-sm hover:bg-rose-50 transition">
                        <i class="ti ti-power"></i>{{ __('Log out from all devices') }}
                    </button>
                @else
                    {{-- No password set → confirm with an emailed OTP code. --}}
                    <button type="button" onclick="window.openLogoutOthersOtpModal()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-rose-600 text-white font-semibold text-sm shadow-sm hover:bg-rose-700 transition">
                        <i class="ti ti-logout"></i>{{ __('Log out other browser sessions') }}
                    </button>
                    <button type="button" onclick="window.openLogoutAllOtpModal()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-rose-200 bg-white text-rose-600 font-semibold text-sm hover:bg-rose-50 transition">
                        <i class="ti ti-power"></i>{{ __('Log out from all devices') }}
                    </button>
                @endif
            </div>
        </div>

        @if ($hasPassword)
        {{-- Password confirmation modal — log out OTHER devices --}}
        <div id="logout-others-modal"
             onclick="if (event.target === this) window.closeLogoutOthersModal()"
             class="fixed inset-0 z-50 place-items-center bg-slate-900/40 p-4 {{ $errors->default->has('password') ? 'grid' : 'hidden' }}">
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl p-6">
                <h3 class="text-lg font-bold">{{ __('Log out other browser sessions') }}</h3>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('Please enter your password to confirm you would like to log out of your other browser sessions across all of your devices.') }}
                </p>

                <form action="{{ route('student.devices.logout-others') }}" method="POST" class="mt-4">
                    @csrf

                    <input type="password" name="password" autocomplete="current-password"
                           placeholder="{{ __('Password') }}"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm
                                  outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 @error('password') border-rose-400 @enderror">
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror

                    <div class="flex justify-end gap-3 mt-5">
                        <button type="button" onclick="window.closeLogoutOthersModal()"
                                class="px-4 py-2.5 rounded-full text-sm font-semibold text-slate-500 hover:bg-slate-50 transition">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                            {{ __('Log out other sessions') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Password confirmation modal — log out ALL devices (this one too) --}}
        <div id="logout-all-modal"
             onclick="if (event.target === this) window.closeLogoutAllModal()"
             class="fixed inset-0 z-50 place-items-center bg-slate-900/40 p-4 {{ $errors->logoutAll->has('password') ? 'grid' : 'hidden' }}">
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl p-6">
                <h3 class="text-lg font-bold">{{ __('Log out from all devices') }}</h3>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('This will sign you out everywhere, including this device. Enter your password to confirm.') }}
                </p>

                <form action="{{ route('student.devices.logout-all') }}" method="POST" class="mt-4">
                    @csrf

                    <input type="password" name="password" autocomplete="current-password"
                           placeholder="{{ __('Password') }}"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm
                                  outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 @error('password', 'logoutAll') border-rose-400 @enderror">
                    @error('password', 'logoutAll')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror

                    <div class="flex justify-end gap-3 mt-5">
                        <button type="button" onclick="window.closeLogoutAllModal()"
                                class="px-4 py-2.5 rounded-full text-sm font-semibold text-slate-500 hover:bg-slate-50 transition">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                            {{ __('Log out everywhere') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @else
        {{-- ════════ OTP confirmation modals (accounts with no password) ════════ --}}

        {{-- OTP modal — log out OTHER devices --}}
        <div id="logout-others-otp-modal"
             onclick="if (event.target === this) window.closeLogoutOthersOtpModal()"
             class="fixed inset-0 z-50 place-items-center bg-slate-900/40 p-4 {{ $errors->default->has('otp') ? 'grid' : 'hidden' }}">
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl p-6">
                <h3 class="text-lg font-bold">{{ __('Log out other browser sessions') }}</h3>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('We will email you a verification code to confirm logging out of your other browser sessions.') }}
                </p>

                <form action="{{ route('student.devices.logout-others') }}" method="POST" class="mt-4">
                    @csrf
                    <div class="flex gap-2">
                        <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                               placeholder="{{ __('6-digit code') }}"
                               class="flex-1 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm tracking-widest
                                      outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 @error('otp') border-rose-400 @enderror">
                        <button type="button" data-otp-send
                                class="shrink-0 px-4 py-2.5 rounded-xl border border-brand-200 text-brand-600 text-sm font-semibold hover:bg-brand-50 transition disabled:opacity-50">
                            {{ __('Send code') }}
                        </button>
                    </div>
                    <p data-otp-status class="text-xs text-slate-400 mt-1.5"></p>
                    @error('otp')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror

                    <div class="flex justify-end gap-3 mt-5">
                        <button type="button" onclick="window.closeLogoutOthersOtpModal()"
                                class="px-4 py-2.5 rounded-full text-sm font-semibold text-slate-500 hover:bg-slate-50 transition">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                            {{ __('Log out other sessions') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- OTP modal — log out ALL devices (this one too) --}}
        <div id="logout-all-otp-modal"
             onclick="if (event.target === this) window.closeLogoutAllOtpModal()"
             class="fixed inset-0 z-50 place-items-center bg-slate-900/40 p-4 {{ $errors->logoutAll->has('otp') ? 'grid' : 'hidden' }}">
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl p-6">
                <h3 class="text-lg font-bold">{{ __('Log out from all devices') }}</h3>
                <p class="text-sm text-slate-500 mt-1">
                    {{ __('This will sign you out everywhere, including this device. Enter the code we email you to confirm.') }}
                </p>

                <form action="{{ route('student.devices.logout-all') }}" method="POST" class="mt-4">
                    @csrf
                    <div class="flex gap-2">
                        <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                               placeholder="{{ __('6-digit code') }}"
                               class="flex-1 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm tracking-widest
                                      outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 @error('otp', 'logoutAll') border-rose-400 @enderror">
                        <button type="button" data-otp-send
                                class="shrink-0 px-4 py-2.5 rounded-xl border border-brand-200 text-brand-600 text-sm font-semibold hover:bg-brand-50 transition disabled:opacity-50">
                            {{ __('Send code') }}
                        </button>
                    </div>
                    <p data-otp-status class="text-xs text-slate-400 mt-1.5"></p>
                    @error('otp', 'logoutAll')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror

                    <div class="flex justify-end gap-3 mt-5">
                        <button type="button" onclick="window.closeLogoutAllOtpModal()"
                                class="px-4 py-2.5 rounded-full text-sm font-semibold text-slate-500 hover:bg-slate-50 transition">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                            {{ __('Log out everywhere') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    @endif
</div>

@push('after-scripts')
<script>
    // Plain-JS modal toggle for "Log out other browser sessions".
    // Deliberately framework-free so it can't be broken by Alpine load timing.
    window.openLogoutOthersModal = function () {
        var m = document.getElementById('logout-others-modal');
        if (!m) return;
        m.classList.remove('hidden');
        m.classList.add('grid');
        var pwd = m.querySelector('input[name="password"]');
        if (pwd) pwd.focus();
    };
    window.closeLogoutOthersModal = function () {
        var m = document.getElementById('logout-others-modal');
        if (!m) return;
        m.classList.add('hidden');
        m.classList.remove('grid');
    };
    window.openLogoutAllModal = function () {
        var m = document.getElementById('logout-all-modal');
        if (!m) return;
        m.classList.remove('hidden');
        m.classList.add('grid');
        var pwd = m.querySelector('input[name="password"]');
        if (pwd) pwd.focus();
    };
    window.closeLogoutAllModal = function () {
        var m = document.getElementById('logout-all-modal');
        if (!m) return;
        m.classList.add('hidden');
        m.classList.remove('grid');
    };
    // ── OTP modals (accounts with no password) ──────────────────────────
    function toggleModal(id, show) {
        var m = document.getElementById(id);
        if (!m) return;
        m.classList.toggle('hidden', !show);
        m.classList.toggle('grid', show);
        if (show) {
            var otp = m.querySelector('input[name="otp"]');
            if (otp) otp.focus();
        }
    }
    window.openLogoutOthersOtpModal  = function () { toggleModal('logout-others-otp-modal', true); };
    window.closeLogoutOthersOtpModal = function () { toggleModal('logout-others-otp-modal', false); };
    window.openLogoutAllOtpModal     = function () { toggleModal('logout-all-otp-modal', true); };
    window.closeLogoutAllOtpModal    = function () { toggleModal('logout-all-otp-modal', false); };

    // "Send code" — request an OTP by email, with a 30s resend cooldown.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-otp-send]');
        if (!btn) return;

        var form   = btn.closest('form');
        var status = form ? form.querySelector('[data-otp-status]') : null;
        var label  = btn.textContent;
        btn.disabled = true;

        fetch('{{ route('student.devices.send-otp') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
            if (status) {
                status.textContent = res.d.message || '';
                status.className = 'text-xs mt-1.5 ' + (res.ok ? 'text-emerald-600' : 'text-rose-600');
            }
            if (!res.ok) { btn.disabled = false; return; }

            // Resend cooldown countdown.
            var left = 30;
            btn.textContent = '{{ __('Resend') }} (' + left + ')';
            var timer = setInterval(function () {
                left--;
                if (left <= 0) {
                    clearInterval(timer);
                    btn.disabled = false;
                    btn.textContent = '{{ __('Resend code') }}';
                } else {
                    btn.textContent = '{{ __('Resend') }} (' + left + ')';
                }
            }, 1000);
        })
        .catch(function () {
            if (status) {
                status.textContent = '{{ __('Could not send the code. Please try again.') }}';
                status.className = 'text-xs text-rose-600 mt-1.5';
            }
            btn.disabled = false;
            btn.textContent = label;
        });
    });

    // Close any open modal on Escape.
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeLogoutOthersModal();
            window.closeLogoutAllModal();
            window.closeLogoutOthersOtpModal();
            window.closeLogoutAllOtpModal();
        }
    });
</script>
@endpush

@endsection
