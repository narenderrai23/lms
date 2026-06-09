@extends('backend.layouts.app')

@section("title")
    {{ __($module_action) }} {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            @if (Route::has("backend.$module_name.trashed"))
                @can('restore_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.trashed") }}"
                           class="btn btn-white d-flex align-items-center">
                            <i class="ti ti-trash me-2"></i>{{ __('Trashed') }}
                        </a>
                    </div>
                @endcan
            @endif

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.create") }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section("content")

    <div class="card">

        <x-backend.section-header :title="__($module_title)" :icon="$module_icon" />
        <div class="card-body">


            {{-- User Info --}}
            <div class="row mb-3">

                <div class="col">

                    <strong>
                        @lang("Name") :
                    </strong>

                    {{ $$module_name_singular->name }}

                </div>

                <div class="col">

                    <strong>
                        @lang("Email") :
                    </strong>

                    {{ $$module_name_singular->email }}

                </div>

            </div>

            {{-- Password Change Form --}}
            <div class="row mb-4 mt-4">

                <div class="col">

                    <form action="{{ route('backend.users.changePasswordUpdate', $$module_name_singular->id) }}"
                          method="POST"
                          class="form-horizontal">

                        @csrf
                        @method('PATCH')

                        {{-- Password --}}
                        <div class="form-group row mb-3">

                            <label for="password"
                                   id="password-label"
                                   class="col-md-2 form-label">

                                {{ __("labels.backend.users.fields.password") }}

                            </label>

                            <div class="col-md-10">

                                <input type="password"
                                       name="password"
                                       id="password"
                                       class="form-control"
                                       placeholder="{{ __('labels.backend.users.fields.password') }}"
                                       required
                                       aria-labelledby="password-label">

                            </div>

                        </div>

                        {{-- Confirm Password --}}
                        <div class="form-group row mb-3">

                            <label for="password_confirmation"
                                   id="password_confirmation-label"
                                   class="col-md-2 form-label">

                                {{ __("labels.backend.users.fields.password_confirmation") }}

                            </label>

                            <div class="col-md-10">

                                <input type="password"
                                       name="password_confirmation"
                                       id="password_confirmation"
                                       class="form-control"
                                       placeholder="{{ __('labels.backend.users.fields.password_confirmation') }}"
                                       required
                                       aria-labelledby="password_confirmation-label">

                            </div>

                        </div>

                        {{-- Submit Button --}}
                        <div class="row">

                            <div class="col">
                                <div class="row">

                                    <div class="col-4">

                                        <div class="form-group">

                                            <button type="submit"
                                                    class="btn btn-outline-success">

                                                <i class="ti ti-device-floppy"></i>
                                                Save

                                            </button>

                                        </div>

                                    </div>

                                </div>
                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        <div class="card-footer">

            <x-backend.section-footer>

                @lang("Updated")
                : {{ $$module_name_singular->updated_at->diffForHumans() }},

                @lang("Created at")
                : {{ $$module_name_singular->created_at->isoFormat("LLLL") }}

            </x-backend.section-footer>

        </div>

    </div>

@endsection