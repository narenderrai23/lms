{{-- Admin login — same design system as the OTP pages (auth.otp-request /
     auth.otp-verify): branded gradient panel on the left, card-grouped form
     on the right. --}}
@extends('layouts.auth-head')

@section('title', __('Admin Login'))

{{-- Admin — dark navy panel --}}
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
            <i class="ti ti-layout-dashboard"></i>
        </div>
        <h1 class="text-white fs-40 fw-bold mb-2">
            Manage. Monitor.<br>Grow.
        </h1>
        <p class="panel-sub fs-16 fw-semibold mb-4">
            Your entire LMS — students, courses and centers — in one place.
        </p>

        <div class="panel-points mx-auto text-start">
            <div class="panel-point">
                <i class="ti ti-users-group"></i>{{ __('Students, trainers & users') }}
            </div>
            <div class="panel-point">
                <i class="ti ti-school"></i>{{ __('Courses & enrollments') }}
            </div>
            <div class="panel-point">
                <i class="ti ti-settings"></i>{{ __('Settings, backups & reports') }}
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

    .auth-badge {
        background-color: #eef2ff;
        color: #4f46e5;
        border-radius: 999px;
        padding: .375rem .75rem;
        font-size: 13px;
        font-weight: 600;
    }

    /* Trailing icon inside the email field. */
    .auth-field {
        padding-right: 2.5rem;
    }
    .auth-field-icon {
        position: absolute;
        right: .875rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.125rem;
        color: #9ca3af;
        pointer-events: none;
    }

    /* Groups the sign-in options so they read as one unit. */
    .auth-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
    }

    .auth-icon-circle {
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
@php($passwordLogin = \App\Support\LoginMethods::passwordEnabled('web'))
@php($otpLogin = \App\Support\LoginMethods::otpEnabled('web'))

{{-- Single wrapper: the layout's flex column is justify-content-between, so
     multiple top-level blocks here would be spread down the whole viewport. --}}
<div class="w-100">
    <div class="text-center mb-4">
        <div class="auth-icon-circle mb-3">
            <i class="ti ti-shield-lock"></i>
        </div>
        <div>
            <span class="auth-badge d-inline-flex align-items-center gap-1 mb-2">
                <i class="ti ti-layout-dashboard"></i>{{ __('Admin Portal') }}
            </span>
        </div>
        <h2 class="fs-28 fw-bold mb-1">{{ __('Welcome Back') }}</h2>
        <p class="text-muted mb-0">{{ __('Sign in to your admin account') }}</p>
        <x-auth-session-status class="text-center mt-2" :status="session('status')" />
    </div>

    <form action="{{ route('admin.login') }}" method="POST">
        @csrf

        <div class="auth-card">
            @if ($errors->any())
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
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                           class="form-control auth-field @error('email') is-invalid @enderror"
                           placeholder="admin@example.com" required autofocus>
                    <i class="ti ti-mail auth-field-icon"></i>
                </div>
                @error('email')
                    <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                @enderror
            </div>

            @if ($passwordLogin)
            <div class="mb-3">
                <label class="form-label" for="password">{{ __('Password') }}</label>
                <div class="pass-group">
                    <input type="password" name="password" id="password"
                           class="pass-input form-control @error('password') is-invalid @enderror" required>
                    <span class="ti toggle-password ti-eye-off"></span>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="form-check form-check-md mb-0">
                    <input class="form-check-input" id="remember_me" name="remember" type="checkbox"
                           {{ old('remember') ? 'checked' : '' }}>
                    <label for="remember_me" class="form-check-label mt-0">{{ __('Remember Me') }}</label>
                </div>
                @if (Route::has('admin.password.request'))
                    <div class="text-end">
                        <a href="{{ route('admin.password.request') }}" class="link-danger">{{ __('Forgot Password?') }}</a>
                    </div>
                @endif
            </div>

            <button type="submit" class="btn portal-btn text-white w-100 py-2 fs-16 fw-semibold d-flex align-items-center justify-content-center gap-2">
                <i class="ti ti-login"></i>{{ __('Sign In') }}
            </button>
            @endif

            @if ($otpLogin)
            <div class="text-center {{ $passwordLogin ? 'mt-3' : '' }}">
                <a href="{{ route('admin.login.otp.request') }}" class="portal-link text-decoration-none fw-semibold d-inline-flex align-items-center gap-1">
                    <i class="ti ti-shield-lock"></i>{{ __('Sign in with Email or SMS OTP') }}
                </a>
            </div>
            @endif

            @unless ($passwordLogin || $otpLogin)
            <div class="alert alert-warning text-center mb-0">
                {{ __('Login is currently unavailable. Please contact an administrator.') }}
            </div>
            @endunless

            <div class="login-or">
                <span class="span-or">{{ __('Or') }}</span>
            </div>

            <div class="d-flex align-items-center justify-content-center flex-wrap gap-2">
                <div class="text-center flex-fill">
                    <a href="{{ route('admin.social.login', 'facebook') }}"
                        class="br-10 p-2 btn bg-nightblue border d-flex align-items-center justify-content-center">
                        <img class="img-fluid m-1" src="{{ asset('assets/img/icons/facebook-logo.svg') }}" alt="Facebook" style="height: 20px;">
                    </a>
                </div>
                <div class="text-center flex-fill">
                    <a href="{{ route('admin.social.login', 'google') }}"
                        class="br-10 p-2 btn btn-outline-light border d-flex align-items-center justify-content-center">
                        <img class="img-fluid m-1" src="{{ asset('assets/img/icons/google-logo.svg') }}" alt="Google" style="height: 20px;">
                    </a>
                </div>
                <div class="text-center flex-fill">
                    <a href="{{ route('admin.social.login', 'apple') }}"
                        class="bg-dark br-10 p-2 btn btn-dark d-flex align-items-center justify-content-center">
                        <img class="img-fluid m-1" src="{{ asset('assets/img/icons/apple-logo.svg') }}" alt="Apple" style="height: 20px;">
                    </a>
                </div>
            </div>
        </div>
    </form>

    @if (Route::has('admin.register'))
        <div class="text-center mt-4">
            <h6 class="fw-normal text-dark mb-0">
                {{ __("Don't have an account?") }}
                <a href="{{ route('admin.register') }}" class="hover-a fw-semibold portal-link ms-1">{{ __('Create Account') }}</a>
            </h6>
        </div>
    @endif
</div>
@endsection
