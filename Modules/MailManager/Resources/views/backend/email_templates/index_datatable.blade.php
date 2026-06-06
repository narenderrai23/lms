@extends('backend.layouts.app')

@section('title') {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="{{ $module_icon }}">{{ __($module_title) }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <x-backend.section-header>
            <i class="{{ $module_icon }}"></i>
            {{ __($module_title) }}

            <x-slot name="toolbar">
                @can('add_' . $module_name)
                    <x-backend.buttons.create route='{{ route("backend.$module_name.create") }}'
                        title="{{ __('Add Template') }}" :small="true" />
                @endcan
            </x-slot>
        </x-backend.section-header>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table id="datatable" class="table table-bordered table-hover table-responsive-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@lang('mailmanager::text.name')</th>
                            <th>@lang('mailmanager::text.key')</th>
                            <th>@lang('mailmanager::text.subject')</th>
                            <th>@lang('mailmanager::text.status')</th>
                            <th>@lang('mailmanager::text.updated_at')</th>
                            <th class="text-end">@lang('mailmanager::text.action')</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('after-scripts')
    @include('backend.includes.datatable')
    <script type="module">
        initDataTable('#datatable', {
            ajax: '{{ route("backend.$module_name.index_data") }}',
            order: [[0, 'desc']],
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'key', name: 'key' },
                { data: 'subject', name: 'subject' },
                { data: 'status_label', name: 'status', searchable: false },
                { data: 'updated_at', name: 'updated_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
    </script>
@endpush
