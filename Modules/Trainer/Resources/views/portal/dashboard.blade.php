@extends('backend.layouts.app')

@section('title', __('Training Dashboard'))

@section('content')
@php
    $tiles = [
        ['label' => __('My Batches'),       'value' => $batchCount,       'icon' => 'ti ti-users-group', 'class' => 'primary',  'route' => null],
        ['label' => __('My Students'),       'value' => $studentCount,     'icon' => 'ti ti-user',        'class' => 'info',     'route' => 'trainer.journey.index'],
        ['label' => __('Upcoming Classes'),  'value' => $upcomingCount,    'icon' => 'ti ti-calendar',    'class' => 'warning',  'route' => 'trainer.classes.index'],
        ['label' => __('Certificates'),      'value' => $certificateCount, 'icon' => 'ti ti-certificate', 'class' => 'success',  'route' => 'trainer.certificates.index'],
    ];

    $links = [
        ['title' => __('Monitor Students (Journey)'), 'desc' => __('Track each student\'s module-by-module progress, assessments and attendance.'), 'icon' => 'ti ti-route',          'route' => 'trainer.journey.index'],
        ['title' => __('Theory Classes'),             'desc' => __('Schedule theory classes for your batches and record attendance.'),            'icon' => 'ti ti-calendar-event', 'route' => 'trainer.classes.index'],
        ['title' => __('Student Attendance'),         'desc' => __('Daily biometric check-in/check-out for the students at your centers.'),        'icon' => 'ti ti-fingerprint',    'route' => 'trainer.attendance.index'],
        ['title' => __('Evaluation & Certification'), 'desc' => __('Review students who completed the course and issue certificates.'),           'icon' => 'ti ti-certificate',    'route' => 'trainer.certificates.index'],
    ];
@endphp

<div class="container-fluid">

    {{-- Welcome --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="ti ti-presentation me-2 text-success"></i>{{ __('Training Dashboard') }}</h4>
            <p class="text-muted mb-0">
                {{ __('Welcome') }}, <strong>{{ $trainer->name }}</strong>
                @if ($trainer->centers->isNotEmpty())
                    · {{ $trainer->centers->pluck('name')->join(', ') }}
                @endif
            </p>
        </div>
        <a href="{{ route('trainer.classes.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
            <i class="ti ti-plus"></i>{{ __('Schedule Class') }}
        </a>
    </div>

    {{-- KPI tiles --}}
    <div class="row g-3 mb-4">
        @foreach ($tiles as $t)
            <div class="col-6 col-xl-3">
                <a href="{{ $t['route'] ? route($t['route']) : 'javascript:void(0);' }}"
                   class="card h-100 text-decoration-none {{ $t['route'] ? '' : 'pe-none' }}">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="avatar avatar-lg rounded bg-{{ $t['class'] }}-subtle text-{{ $t['class'] }}">
                            <i class="{{ $t['icon'] }} fs-3"></i>
                        </span>
                        <div>
                            <div class="h3 mb-0">{{ $t['value'] }}</div>
                            <div class="text-muted small">{{ $t['label'] }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- My assigned centers --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0"><i class="ti ti-building-community me-2"></i>{{ __('My Centers') }}</h5>
            <span class="badge bg-primary-subtle text-primary">{{ $trainer->centers->count() }}</span>
        </div>
        <div class="card-body">
            @forelse ($trainer->centers as $center)
                <div class="d-flex align-items-center gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <span class="avatar avatar-md rounded bg-warning-subtle text-warning"><i class="ti ti-building "></i></span>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">
                            {{ $center->name }}
                            @if ($center->code)<span class="badge bg-secondary-subtle text-secondary ms-1">{{ $center->code }}</span>@endif
                        </div>
                        <small class="text-muted">
                            @if ($center->city)<i class="ti ti-map-pin me-1"></i>{{ $center->city }}@endif
                            @if ($center->mobile) · <i class="ti ti-phone me-1"></i>{{ $center->mobile }}@endif
                        </small>
                    </div>
                    <span class="badge bg-{{ $center->status === 1 ? 'success' : 'secondary' }}-subtle text-{{ $center->status === 1 ? 'success' : 'secondary' }}">
                        {{ $center->status === 1 ? __('Active') : __('Inactive') }}
                    </span>
                </div>
            @empty
                <div class="text-muted text-center py-4">
                    <i class="ti ti-building-off fs-1 d-block mb-2 opacity-50"></i>
                    {{ __('You are not assigned to any center yet. Please contact the administrator.') }}
                </div>
            @endforelse
        </div>
    </div>

    <div class="row g-3">
        {{-- Today's classes --}}
        <div class="col-12 col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="ti ti-calendar-time me-2"></i>{{ __("Today's Classes") }}</h5>
                    <a href="{{ route('trainer.classes.index') }}" class="btn btn-sm btn-outline-primary">{{ __('All classes') }}</a>
                </div>
                <div class="card-body">
                    @forelse ($todaysClasses as $c)
                        <div class="d-flex align-items-center gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <div class="text-center" style="min-width: 68px;">
                                <div class="fw-semibold">{{ $c->scheduled_at->format('g:i A') }}</div>
                                <small class="text-muted">{{ $c->duration_min }}m</small>
                            </div>
                            <div class="flex-grow-1">
                                <a href="{{ route('trainer.classes.show', $c->id) }}" class="fw-semibold text-decoration-none">{{ $c->topic }}</a>
                                <small class="text-muted d-block">
                                    {{ $c->batch?->course?->title }}
                                    @if ($c->module) · {{ $c->module->title }} @endif
                                </small>
                            </div>
                            <span class="badge bg-{{ $c->mode === 'online' ? 'info' : 'secondary' }}-subtle text-{{ $c->mode === 'online' ? 'info' : 'secondary' }}">
                                <i class="ti {{ $c->mode === 'online' ? 'ti-video' : 'ti-building' }} me-1"></i>{{ ucfirst($c->mode) }}
                            </span>
                        </div>
                    @empty
                        <div class="text-muted text-center py-4">
                            <i class="ti ti-calendar-off fs-1 d-block mb-2 opacity-50"></i>
                            {{ __('No classes scheduled for today.') }}
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Recent certificates --}}
        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="ti ti-certificate me-2"></i>{{ __('Recent Certificates') }}</h5>
                    <a href="{{ route('trainer.certificates.index') }}" class="btn btn-sm btn-outline-primary">{{ __('View all') }}</a>
                </div>
                <div class="card-body">
                    @forelse ($recentCertificates as $cert)
                        <div class="d-flex align-items-center gap-2 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <span class="avatar avatar-sm rounded bg-success-subtle text-success"><i class="ti ti-certificate"></i></span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">{{ $cert->student?->name ?? '—' }}</div>
                                <small class="text-muted">{{ $cert->course?->title }}</small>
                            </div>
                            <small class="text-muted">{{ $cert->issued_at?->format('d M Y') }}</small>
                        </div>
                    @empty
                        <div class="text-muted text-center py-4">
                            <i class="ti ti-certificate-off fs-1 d-block mb-2 opacity-50"></i>
                            {{ __('No certificates issued yet.') }}
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Quick links --}}
    <div class="row g-3 mt-1">
        @foreach ($links as $link)
            <div class="col-12 col-md-4">
                <a href="{{ route($link['route']) }}" class="card h-100 text-decoration-none">
                    <div class="card-body">
                        <span class="avatar avatar-md rounded bg-primary-subtle text-primary mb-3">
                            <i class="{{ $link['icon'] }} "></i>
                        </span>
                        <h6 class="mb-1">{{ $link['title'] }}</h6>
                        <p class="text-muted small mb-0">{{ $link['desc'] }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

</div>
@endsection
