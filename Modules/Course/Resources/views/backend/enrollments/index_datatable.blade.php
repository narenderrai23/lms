@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs :title="__($module_title)">
    <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item type="active" icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <div class="card-body">

        <x-backend.section-header>
            <i class="{{ $module_icon }}"></i>
            {{ __($module_title) }}
            <small class="text-muted">{{ __($module_action) }}</small>

            <x-slot name="toolbar">
                <x-backend.buttons.return-back :small="true" />
                @can('add_' . $module_name)
                    <x-backend.buttons.create route='{{ route("backend.$module_name.create") }}'
                        title="{{ __('course::text.enroll_student') }}" :small="true" />
                @endcan
            </x-slot>
        </x-backend.section-header>

        <div class="row mt-4">
            <div class="col">
                <table id="datatable" class="table table-bordered table-hover table-responsive-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@lang('course::text.student')</th>
                            <th>@lang('course::text.course')</th>
                            <th>@lang('course::text.progress')</th>
                            <th>@lang('course::text.started_at')</th>
                            <th>@lang('course::text.expires_at')</th>
                            <th>@lang('course::text.status')</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('after-styles')
<link rel="stylesheet" href="{{ asset('vendor/datatable/datatables.min.css') }}">
@endpush

@push('after-scripts')
<script type="module" src="{{ asset('vendor/datatable/datatables.min.js') }}"></script>
<script type="module">
    $('#datatable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '{{ route("backend.$module_name.index_data") }}',
        order: [[0, 'desc']],
        columns: [
            { data: 'id', name: 'id' },
            { data: 'student', name: 'student' },
            { data: 'course', name: 'course', searchable: false },
            { data: 'progress', name: 'progress', orderable: false, searchable: false },
            { data: 'started_at', name: 'started_at' },
            { data: 'expires_at', name: 'expires_at' },
            { data: 'status_label', name: 'status', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
</script>
@endpush
