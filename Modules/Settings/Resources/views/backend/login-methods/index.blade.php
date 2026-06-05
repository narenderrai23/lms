@extends('backend.layouts.app')

@php
    use App\Support\LoginMethods;
@endphp

@section('title')
    {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item
            type="active"
            icon="{{ $module_icon }}"
        >
            {{ __($module_title) }}
        </x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">

            <x-backend.section-header>
                <i class="{{ $module_icon }}"></i>
                {{ __($module_title) }}
                <small class="text-muted">{{ __('Manage') }}</small>

                <x-slot name="toolbar">
                    <x-backend.buttons.return-back :small="true" />
                </x-slot>
            </x-backend.section-header>

            <div class="row mt-4">
                <div class="col">

                    <form action="{{ route('backend.login-methods.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <p class="text-muted">
                            {{ __('Control which sign-in methods are available for each user type. At least one method must stay enabled per role.') }}
                        </p>

                        @error('login_methods')
                            <div class="alert alert-danger py-2 px-3 fs-14">{{ $message }}</div>
                        @enderror

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Role') }}</th>
                                        @foreach (LoginMethods::METHODS as $method)
                                            <th class="text-center">{{ __(LoginMethods::METHOD_LABELS[$method]) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (LoginMethods::GUARDS as $guard)
                                        <tr>
                                            <td class="fw-semibold">{{ __(LoginMethods::GUARD_LABELS[$guard]) }}</td>
                                            @foreach (LoginMethods::METHODS as $method)
                                                @php($field = "login_methods[{$guard}][{$method}]")
                                                @php($id = "login_methods_{$guard}_{$method}")
                                                @php($checked = old("login_methods.{$guard}.{$method}", LoginMethods::enabled($guard, $method) ? '1' : '0') === '1')
                                                <td class="text-center">
                                                    <input type="hidden" name="{{ $field }}" value="0">
                                                    <div class="form-check form-switch d-inline-block">
                                                        <input class="form-check-input" type="checkbox"
                                                               role="switch"
                                                               id="{{ $id }}"
                                                               name="{{ $field }}"
                                                               value="1"
                                                               {{ $checked ? 'checked' : '' }}>
                                                        <label class="form-check-label visually-hidden" for="{{ $id }}">
                                                            {{ __(LoginMethods::GUARD_LABELS[$guard]) }} {{ __(LoginMethods::METHOD_LABELS[$method]) }}
                                                        </label>
                                                    </div>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="row m-b-md mt-4">
                            <div class="col-md-12">
                                <x-backend.buttons.save />
                            </div>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
@endsection
