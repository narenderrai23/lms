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

            <div class="mb-2 ms-2">
                <a href="{{ route('backend.trainers.center-assignments') }}"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-building-community me-2"></i>{{ __('Center Assignments') }}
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
        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table id="datatable" class="table table-bordered table-hover table-responsive-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@lang('trainer::text.name')</th>
                            <th>@lang('trainer::text.email')</th>
                            <th>@lang('trainer::text.mobile')</th>
                            <th>@lang('trainer::text.specialization')</th>
                            <th>@lang('trainer::text.status')</th>
                            <th>@lang('trainer::text.updated_at')</th>
                            <th class="text-end">@lang('trainer::text.action')</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('after-scripts')
    @include('backend.includes.datatable')
    @include('backend.includes.magic_link_modal')
    <script type="module">
        initDataTable('#datatable', {
            ajax: '{{ route("backend.$module_name.index_data") }}',
            order: [[0, 'desc']],
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'mobile', name: 'mobile' },
                { data: 'specialization', name: 'specialization' },
                { data: 'status_label', name: 'status', searchable: false },
                { data: 'updated_at', name: 'updated_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
    </script>
@endpush
