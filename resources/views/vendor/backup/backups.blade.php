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
            <div class="row mt-4">
                <div class="col">
                    @if (count($backups))
                        <div class="table-responsive">
                            <table id="datatable" class="table-bordered table-hover table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>
                                            @lang('File')
                                        </th>
                                        <th>
                                            @lang('Size')
                                        </th>
                                        <th>
                                            @lang('Date')
                                        </th>
                                        <th>
                                            @lang('Age')
                                        </th>
                                        <th class="text-end">
                                            @lang('Action')
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($backups as $key => $backup)
                                        <tr>
                                            <td>
                                                {{ ++$key }}
                                            </td>
                                            <td>
                                                {{ $backup['file_name'] }}
                                            </td>
                                            <td>
                                                {{ $backup['file_size'] }}
                                            </td>
                                            <td>
                                                {{ $backup['date_created'] }}
                                            </td>
                                            <td>
                                                {{ $backup['date_ago'] }}
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route("backend.$module_name.download", $backup['file_name']) }}"
                                                    class="btn btn-primary btn-sm m-1" data-toggle="tooltip"
                                                    title="@lang('Download File')">
                                                    <i class="ti ti-cloud-download"></i>
                                                    &nbsp;
                                                    @lang('Download')
                                                </a>

                                                <a href="{{ route("backend.$module_name.delete", $backup['file_name']) }}"
                                                    class="btn btn-danger btn-sm m-1" data-toggle="tooltip"
                                                    title="@lang('Delete File')">
                                                    <i class="ti ti-trash"></i>
                                                    &nbsp;
                                                    @lang('Delete')
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center">
                            <p>@lang('No backup has been created yet!')</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
