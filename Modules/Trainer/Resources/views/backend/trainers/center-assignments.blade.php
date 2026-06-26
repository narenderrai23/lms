@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.trainers.index') }}" icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active">{{ __('Center Assignments') }}</x-backend.breadcrumb-item>

        <x-slot name="actions">
            <div class="mb-2">
                <a href="{{ route('backend.trainers.index') }}" class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card shadow-sm animate__animated animate__fadeIn animate__faster">
    <div class="card-header d-flex align-items-center">
        <h5 class="mb-0">
            <i class="{{ $module_icon }} me-2"></i>@lang('Center Assignments')
        </h5>
        <span class="badge bg-secondary-subtle text-secondary ms-2">{{ $trainers->count() }}</span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>@lang('trainer::text.name')</th>
                        <th>@lang('trainer::text.email')</th>
                        <th>@lang('trainer::text.specialization')</th>
                        <th>@lang('trainer::text.status')</th>
                        <th>@lang('trainer::text.centers')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($trainers as $trainer)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <a href="{{ route('backend.trainers.show', $trainer->id) }}" class="fw-semibold text-decoration-none">
                                    {{ $trainer->name }}
                                </a>
                            </td>
                            <td>{{ $trainer->email }}</td>
                            <td>{{ $trainer->specialization ?: '—' }}</td>
                            <td>{!! $trainer->status_label !!}</td>
                            <td>
                                @forelse ($trainer->centers as $center)
                                    <span class="badge bg-primary-subtle text-primary me-1 mb-1">
                                        {{ $center->name }}@if($center->code) ({{ $center->code }})@endif
                                    </span>
                                @empty
                                    <span class="text-muted">@lang('Not assigned')</span>
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">@lang('No trainers found.')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
