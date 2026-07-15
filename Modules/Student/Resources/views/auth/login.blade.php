@extends('student::auth.layouts.otp')

@section('title', __('Student Login'))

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
        {{ __('Please enter your details to sign in.') }}
    </p>
@endsection

@section('content')
<form method="POST" action="{{ route('student.login') }}" class="space-y-6">
    @csrf

    <div class="text-center">
        <span class="inline-flex items-center rounded-full bg-sky-100 px-3.5 py-1.5 text-xs font-semibold text-sky-600 sm:px-4 sm:py-2 sm:text-sm">
            <i class="ti ti-school mr-2"></i>Student Portal
        </span>

        <h2 class="mt-4 text-2xl font-bold text-gray-900 sm:text-3xl">
            {{ __('Welcome Back') }}
        </h2>

        <p class="mt-2 text-sm text-gray-500">
            {{ __('Sign in to your student account') }}
        </p>

        <div class="mt-4">
            <x-auth-session-status :status="session('status')" />
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div>
        <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
            {{ __('Email Address') }}
        </label>

        <div class="relative">
            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('method') === 'email' ? old('email') : '' }}"
                placeholder="student@example.com"
                required
                autofocus
                class="w-full rounded-lg border @error('email') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 pr-11 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
            >

            <i class="ti ti-mail pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-lg text-gray-400"></i>
        </div>

        @error('email')
            <p class="mt-2 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror
    </div>

    @php($passwordLogin = \App\Support\LoginMethods::passwordEnabled('student'))
    @php($otpLogin = \App\Support\LoginMethods::otpEnabled('student'))

    @if ($passwordLogin)

    <div>
        <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
            {{ __('Password') }}
        </label>

        <div class="relative">
            <input
                type="password"
                name="password"
                id="password"
                required
                class="w-full rounded-lg border @error('password') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 pr-11 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
            >

            <span class="toggle-password absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer text-xl text-gray-400">
                <i class="ti ti-eye-off"></i>
            </span>
        </div>

        @error('password')
            <p class="mt-2 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror
    </div>

    <div class="flex items-center">
        <input
            id="remember_me"
            name="remember"
            type="checkbox"
            {{ old('remember') ? 'checked' : '' }}
            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
        >

        <label for="remember_me" class="ml-2 text-sm text-gray-700">
            {{ __('Remember Me') }}
        </label>
    </div>

    <button
        type="submit"
        class="flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-3 text-base font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30"
    >
        <i class="ti ti-login mr-2"></i>
        {{ __('Sign In') }}
    </button>

    @endif

    @if ($otpLogin)
        <div class="text-center">
            <a
                href="{{ route('student.login.otp.request') }}"
                class="text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline"
            >
                {{ __('Sign in with Email or SMS OTP') }}
            </a>
        </div>
    @endif

    @unless ($passwordLogin || $otpLogin)
        <div class="rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-center text-sm text-yellow-800">
            {{ __('Login is currently unavailable. Please contact an administrator.') }}
        </div>
    @endunless

    <div class="text-center">
        <a
            href="{{ route('admin.login') }}"
            class="inline-flex items-center text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline"
        >
            <i class="ti ti-arrow-left mr-1"></i>
            Back to Admin Login
        </a>
    </div>
</form>
@endsection