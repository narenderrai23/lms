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
                    <a href="{{ route("backend.$module_name.index") }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('List') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section("content")
        <x-backend.layouts.create :module_name="$module_name" :module_title="$module_title" :module_icon="$module_icon" :module_action="$module_action">

        <div class="row">
            <div class="col">

                <form action="{{ route('backend.roles.store') }}"
                      method="POST"
                      class="form-horizontal">

                    @csrf

                    {{-- Role Name --}}
                    <div class="row mb-3">

                        <div class="col-12 col-sm-2">
                            <div class="form-group">

                                <label for="name"
                                       id="name-label"
                                       class="form-label">
                                    {{ __("labels.backend.roles.fields.name") }}
                                </label>

                                {!! field_required('required') !!}

                            </div>
                        </div>

                        <div class="col-12 col-sm-10">
                            <div class="form-group">

                                <input type="text"
                                       name="name"
                                       id="name"
                                       class="form-control"
                                       placeholder="{{ __('labels.backend.roles.fields.name') }}"
                                       required
                                       aria-labelledby="name-label"
                                       value="{{ old('name') }}">

                            </div>
                        </div>

                    </div>

                    {{-- Panel (guard) --}}
                    <div class="row mb-3">

                        <div class="col-12 col-sm-2">
                            <div class="form-group">
                                <label class="form-label" for="guard_name">{{ __('Panel') }}</label>
                            </div>
                        </div>

                        <div class="col-12 col-sm-10">
                            <div class="form-group">
                                {{-- A role belongs to exactly one panel and may only hold that
                                     panel's permissions, so changing this reloads the page to
                                     swap the picker below rather than mixing guards in one form. --}}
                                <select name="guard_name" id="guard_name" class="form-select"
                                        onchange="window.location = '{{ route('backend.roles.create') }}?guard=' + encodeURIComponent(this.value);">
                                    @foreach ($guards as $g)
                                        <option value="{{ $g }}" @selected($guard === $g)>
                                            {{ ['web' => __('Admin'), 'center' => __('Center'), 'trainer' => __('Trainer')][$g] ?? Str::headline($g) }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">
                                    {{ __('Which panel this role applies to. It cannot be changed later.') }}
                                </small>
                            </div>
                        </div>

                    </div>

                    {{-- Permissions --}}
                    <div class="row mb-3">

                        <div class="col-12 col-sm-2">
                            <div class="form-group">

                                <label class="form-label">
                                    {{ __("Abilities") }}
                                </label>

                            </div>
                        </div>

                        <div class="col-12 col-sm-10">
                            <div class="form-group">

                                <p class="text-muted mb-3">{{ __("Select permissions, grouped by area:") }}</p>

                                @include('backend.roles.partials.permissions', [
                                    'permissions' => $permissions,
                                    'checked'     => old('permissions', []),
                                ])

                            </div>
                        </div>

                    </div>

                    {{-- Submit --}}
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">

                                <x-backend.buttons.create title="{{ __('Create') }} {{ ucwords(Str::singular($module_name)) }}">
                                    {{ __("Create") }}
                                </x-backend.buttons.create>

                            </div>
                        </div>
                    </div>

                </form>

                {{-- Cancel Button --}}
                {{-- Cancel button outside the form to prevent accidental form submission --}}
                <div class="row">
                    <div class="col-12 mt-3">

                        <div class="float-end">
                            <div class="form-group">

                                <x-backend.buttons.cancel />

                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

    </x-backend.layouts.create>
@endsection