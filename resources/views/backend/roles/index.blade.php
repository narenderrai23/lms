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

            <div class="row">
                <div class="col">
                    <div class="table-responsive">
                        <table class="table-hover table-bordered table">
                            <thead>
                                <tr class="text-center">
                                    <th>{{ __("labels.backend.$module_name.fields.name") }}</th>
                                    <th>{{ __("labels.backend.$module_name.fields.permissions") }}</th>
                                    <th>{{ __("labels.backend.$module_name.fields.users_count") }}</th>
                                    <th>{{ __('labels.backend.action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($$module_name as $module_name_singular)
                                    <tr>
                                        <td>
                                            <strong>
                                                {{ $module_name_singular->name }}
                                            </strong>
                                        </td>
                                        <td>
                                            @php
                                                $permGroups = $module_name_singular->permissions
                                                    ->groupBy(function ($p) {
                                                        $parts = explode('_', $p->name, 2);
                                                        return count($parts) === 2 ? $parts[1] : $parts[0];
                                                    })
                                                    ->sortKeys();
                                            @endphp
                                            @forelse ($permGroups as $group => $perms)
                                                <div class="mb-1">
                                                    <span class="fw-semibold me-2">{{ Str::headline($group) }}:</span>
                                                    @foreach ($perms as $permission)
                                                        <span class="badge bg-light text-dark border me-1">{{ Str::headline(explode('_', $permission->name, 2)[0]) }}</span>
                                                    @endforeach
                                                </div>
                                            @empty
                                                <span class="text-muted">{{ __('No permissions assigned.') }}</span>
                                            @endforelse
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary">
                                                {{ $module_name_singular->users_count }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            @can('edit_' . $module_name)
                                                <x-backend.buttons.edit
                                                    title="{{ __('Edit') }} {{ ucwords(Str::singular($module_name)) }}"
                                                    route='{!! route("backend.$module_name.edit", $module_name_singular) !!}' small="true" />
                                            @endcan

                                            <x-backend.buttons.show
                                                title="{{ __('Show') }} {{ ucwords(Str::singular($module_name)) }}"
                                                route='{!! route("backend.$module_name.show", $module_name_singular) !!}' small="true" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <div class="row">
                <div class="col-12 mt-2">
                    {{ $$module_name->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
@endsection
