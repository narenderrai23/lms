@extends('student::auth.layouts.otp')

@section('title', __('Continue Sign In'))

@section('head')
<style>
    .authentication-bg{
        background-image:url("{{ asset('assets/img/bg/attendance-bg-1.png') }}");
        background-position:center;
        background-size:cover;
    }
</style>
@endsection

@section('panel-class', 'bg-brand-dark authentication-bg')

@section('brand')
    <p class="mx-auto mt-4 max-w-xs text-lg font-medium text-white/90">
        {{ __('Secure one-click access to your student portal.') }}
    </p>
@endsection

@section('content')

<div class="space-y-6">

    <div class="text-center">

        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
            <i class="ti ti-shield-check text-3xl text-green-600"></i>
        </div>

        <span class="mt-5 inline-flex items-center rounded-full bg-sky-100 px-4 py-1.5 text-sm font-semibold text-sky-700">
            <i class="ti ti-school mr-2"></i>
            {{ __('Student Portal') }}
        </span>

        <h2 class="mt-5 text-3xl font-bold text-slate-900">
            {{ __('Continue Sign In') }}
        </h2>

        <p class="mt-2 text-sm text-slate-500">
            {{ __('You are about to sign in securely using your magic link.') }}
        </p>

    </div>


    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">

        <div class="flex items-center">

            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand/10">
                <i class="ti ti-user text-xl text-brand"></i>
            </div>

            <div class="ml-4">

                <div class="font-semibold text-slate-900">
                    {{ $user->name }}
                </div>

                @if(!empty($user->email))
                    <div class="text-sm text-slate-500">
                        {{ $user->email }}
                    </div>
                @endif

            </div>

        </div>

    </div>

    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        <div class="flex items-start">
            <i class="ti ti-info-circle mt-0.5 mr-2 text-lg"></i>

            <span>
                {{ __('Click "Continue Sign In" only if you requested this login. This secure link can only be used once.') }}
            </span>
        </div>
    </div>

    <form method="POST"
          action="{{ route('magic-link.complete', ['type' => $type, 'id' => $id]) }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <button
            type="submit"
            class="flex w-full items-center justify-center rounded-lg bg-brand px-4 py-3 text-base font-semibold text-white shadow transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-brand/30">

            <i class="ti ti-login mr-2"></i>

            {{ __('Continue Sign In') }}

        </button>
    </form>

    <div class="text-center">

        <a href="{{ route('student.login') }}"
           class="text-sm font-medium text-slate-500 transition hover:text-brand">

            <i class="ti ti-arrow-left mr-1"></i>

            {{ __('Cancel and return to login') }}

        </a>

    </div>

</div>

@endsection