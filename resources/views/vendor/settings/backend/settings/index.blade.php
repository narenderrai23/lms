@extends('backend.layouts.app')

@section('title')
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

            @if (Route::has("backend.$module_name.create"))
                @can('add_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.create") }}"
                           class="btn btn-primary d-flex align-items-center">
                            <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                        </a>
                    </div>
                @endcan
            @endif
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <x-backend.section-header :title="__($module_title)" :icon="$module_icon">
            {{-- Filters in card-header right-content (SmartHR list pattern) --}}
            {{-- Status filter --}}
            <div class="me-3">
                <select id="filter_status" class="form-select form-select-sm" style="min-width:9rem;"
                        aria-label="@lang('student::text.status')">
                    <option value="">@lang('student::text.status') — @lang('All')</option>
                    <option value="1">@lang('Active')</option>
                    <option value="0">@lang('Inactive')</option>
                    <option value="2">@lang('Pending')</option>
                </select>
            </div>

            {{-- Center filter (AJAX) --}}
            <div class="me-3 dt-filter" style="width:14rem;">
                <select id="filter_center" class="form-select form-select-sm select2-ajax" style="width:100%;"
                        data-url="{{ route('backend.students.centers') }}"
                        data-placeholder="@lang('student::text.center')"></select>
            </div>

            {{-- DataTables column-visibility button is relocated here via JS --}}
            <div id="dt-colvis-slot" class="d-flex align-items-center"></div>
        </x-backend.section-header>
        <div class="card-body">

            <div class="row mt-4">
                <div class="col">

                    <form action="{{ route("backend.$module_name.store") }}" method="POST">
                        @csrf

                        @if (count(config('settings.setting_fields', [])))
                            @foreach (config('settings.setting_fields') as $section => $fields)
                                <div class="card card-accent-primary mb-4">

                                    <div class="card-header">

                                        <i class="{{ Arr::get($fields, 'icon', 'glyphicon glyphicon-flash') }}"></i>

                                        &nbsp;

                                        {{ $fields['title'] }}

                                    </div>

                                    <div class="card-body">

                                        <p class="text-muted">
                                            {{ $fields['desc'] }}
                                        </p>

                                        <div class="row mt-3">
                                            <div class="col">

                                                @foreach ($fields['elements'] as $field)
                                                    @includeIf('settings::backend.settings.fields.' . $field['type'])
                                                @endforeach

                                            </div>
                                        </div>

                                    </div>

                                </div>
                            @endforeach
                        @endif

                        <div class="row m-b-md">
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
