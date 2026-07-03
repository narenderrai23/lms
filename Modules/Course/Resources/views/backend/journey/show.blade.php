@extends('backend.layouts.app')

@section('title', __('Student Journey'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Student Journey')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.journey.index') }}">{{ __('Monitor Students') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-route">{{ $enrollment->student?->name }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="container-fluid">

    {{-- Header --}}
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <span class="avatar avatar-lg rounded bg-primary-subtle text-primary"><i class="ti ti-user fs-3"></i></span>
            <div class="flex-grow-1">
                <h5 class="mb-1">{{ $enrollment->student?->name }}
                    @if ($enrollment->student?->enrollment_number)
                        <small class="text-muted">({{ $enrollment->student->enrollment_number }})</small>
                    @endif
                </h5>
                <div class="text-muted">
                    <i class="ti ti-book me-1"></i>{{ $enrollment->course?->title }}
                    @if ($enrollment->student?->center)
                        <span class="mx-2">|</span><i class="ti ti-building me-1"></i>{{ $enrollment->student->center->name }}
                    @endif
                </div>
            </div>
            <div class="text-center" style="min-width: 160px;">
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height: 8px;">
                        <div class="progress-bar bg-{{ $progressPercent >= 100 ? 'success' : 'primary' }}" style="width: {{ $progressPercent }}%"></div>
                    </div>
                    <span class="fw-semibold">{{ $progressPercent }}%</span>
                </div>
                <small class="text-muted">{{ __('Overall progress') }}</small>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Modules progress --}}
        <div class="col-12 col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="ti ti-list-check me-2"></i>{{ __('Module Progress') }}</h5>
                    @can('edit_courses')
                        <a href="{{ route('backend.module-unlocks.show', $enrollment->id) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-lock-open me-1"></i>{{ __('course::text.manage_modules') }}
                        </a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr>
                            <th style="width: 40px;">#</th>
                            <th>{{ __('Module') }}</th>
                            <th class="text-center">{{ __('Access') }}</th>
                            <th class="text-center">{{ __('Completed') }}</th>
                        </tr></thead>
                        <tbody>
                            @forelse ($modules as $m)
                                <tr>
                                    <td class="text-muted">{{ $m->position }}</td>
                                    <td>
                                        {{ $m->title }}
                                        @if ($m->requires_trainer_approval)
                                            <span class="badge bg-warning-subtle text-warning ms-1" title="{{ __('Requires trainer approval') }}"><i class="ti ti-shield-check"></i></span>
                                        @endif
                                        @if ($m->manually_unlocked)
                                            <span class="badge bg-info-subtle text-info ms-1" title="{{ __('Manually unlocked') }}"><i class="ti ti-lock-open"></i></span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($m->unlocked)
                                            <span class="badge bg-success-subtle text-success">{{ __('Unlocked') }}</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">{{ __('Locked') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($m->is_completed)
                                            <i class="ti ti-circle-check-filled text-success fs-5"></i>
                                            @if ($m->requires_trainer_approval && ! $m->trainer_approved)
                                                <small class="text-warning d-block">{{ __('Awaiting approval') }}</small>
                                            @endif
                                        @else
                                            <i class="ti ti-circle text-muted fs-5"></i>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">{{ __('This course has no modules.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            {{-- Attendance summary --}}
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-calendar-check me-2"></i>{{ __('Class Attendance') }}</h5></div>
                <div class="card-body">
                    <div class="row text-center g-2">
                        <div class="col-4"><div class="border rounded p-2"><div class="h4 mb-0 text-success">{{ $attendance['present'] }}</div><small class="text-muted">{{ __('Present') }}</small></div></div>
                        <div class="col-4"><div class="border rounded p-2"><div class="h4 mb-0 text-warning">{{ $attendance['late'] }}</div><small class="text-muted">{{ __('Late') }}</small></div></div>
                        <div class="col-4"><div class="border rounded p-2"><div class="h4 mb-0 text-danger">{{ $attendance['absent'] }}</div><small class="text-muted">{{ __('Absent') }}</small></div></div>
                    </div>
                </div>
            </div>

            {{-- Assessment attempts --}}
            <div class="card">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-checkup-list me-2"></i>{{ __('Assessment Attempts') }}</h5></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr>
                            <th>@lang('course::text.assessment_test')</th>
                            <th class="text-center">{{ __('Score') }}</th>
                            <th class="text-center">{{ __('Result') }}</th>
                            <th>{{ __('Date') }}</th>
                        </tr></thead>
                        <tbody>
                            @forelse ($attempts as $a)
                                <tr>
                                    <td>{{ $a->quiz?->title ?? '—' }}</td>
                                    <td class="text-center">{{ $a->percentage !== null ? rtrim(rtrim(number_format($a->percentage, 2), '0'), '.').'%' : '—' }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-{{ $a->passed ? 'success' : 'danger' }}">{{ $a->passed ? __('Passed') : __('Failed') }}</span>
                                    </td>
                                    <td><small class="text-muted">{{ $a->completed_at?->format('d M Y') }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">{{ __('No assessment attempts yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
