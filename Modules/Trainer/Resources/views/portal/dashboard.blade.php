@extends('backend.layouts.app')

@section('title', __('Training Dashboard'))

@section('content')
@php
    $hasAttendance = Route::has('trainer.attendance.index');

    // Things that have slipped, in the order a trainer would work through them.
    $alerts = [];

    if ($unmarkedToday > 0) {
        $alerts[] = [
            'icon'  => 'ti ti-clipboard-x',
            'tone'  => 'warning',
            'text'  => trans_choice('{1}:count class today has no attendance marked yet.|[2,*]:count classes today have no attendance marked yet.', $unmarkedToday, ['count' => $unmarkedToday]),
            'cta'   => __('Mark attendance'),
            'route' => route('trainer.classes.index'),
        ];
    }

    if ($openPastClasses > 0) {
        $alerts[] = [
            'icon'  => 'ti ti-calendar-exclamation',
            'tone'  => 'secondary',
            'text'  => trans_choice('{1}:count past class is still marked Scheduled.|[2,*]:count past classes are still marked Scheduled.', $openPastClasses, ['count' => $openPastClasses]),
            'cta'   => __('Close them'),
            'route' => route('trainer.classes.index'),
        ];
    }

    if ($hasAttendance && $lowAttendance->isNotEmpty()) {
        $alerts[] = [
            'icon'     => 'ti ti-user-exclamation',
            'tone'     => 'danger',
            'text'     => trans_choice(
                '{1}:count student is below :mark% attendance this month.|[2,*]:count students are below :mark% attendance this month.',
                $lowAttendance->count(),
                ['count' => $lowAttendance->count(), 'mark' => $lowAttendanceMark],
            ),
            'cta'      => __('Review attendance'),
            'route'    => route('trainer.attendance.index'),
            'students' => $lowAttendance->take(4),
            'more'     => max(0, $lowAttendance->count() - 4),
        ];
    }

    $tiles = [
        ['label' => __('My Batches'),      'value' => $batchCount,       'icon' => 'ti ti-users-group', 'class' => 'primary', 'route' => null],
        ['label' => __('My Students'),     'value' => $studentCount,     'icon' => 'ti ti-user',        'class' => 'info',    'route' => 'trainer.journey.index'],
        ['label' => __('Upcoming Classes'),'value' => $upcomingCount,    'icon' => 'ti ti-calendar',    'class' => 'warning', 'route' => 'trainer.classes.index'],
        ['label' => __('Certificates'),    'value' => $certificateCount, 'icon' => 'ti ti-certificate', 'class' => 'success', 'route' => 'trainer.certificates.index'],
    ];

    $links = [
        ['title' => __('Monitor Students (Journey)'), 'desc' => __('Track each student\'s module-by-module progress, assessments and attendance.'), 'icon' => 'ti ti-route',          'route' => 'trainer.journey.index'],
        ['title' => __('Theory Classes'),             'desc' => __('Schedule theory classes for your batches and record attendance.'),             'icon' => 'ti ti-calendar-event', 'route' => 'trainer.classes.index'],
        ['title' => __('Student Attendance'),         'desc' => __('Daily biometric check-in/check-out for the students at your centers.'),        'icon' => 'ti ti-fingerprint',    'route' => 'trainer.attendance.index'],
        ['title' => __('Evaluation & Certification'), 'desc' => __('Review students who completed the course and issue certificates.'),            'icon' => 'ti ti-certificate',    'route' => 'trainer.certificates.index'],
    ];
@endphp

<div class="container-fluid">

    {{-- ── Greeting ─────────────────────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ $avatarUrl }}" alt=""
                 width="48" height="48" class="rounded-circle object-fit-cover">
            <div>
                <h4 class="mb-1">{{ __('Welcome') }}, {{ $trainer->name }}</h4>
                <p class="text-muted mb-0 small">
                    <i class="ti ti-calendar me-1"></i>{{ now()->format('l, j F Y') }}
                    @if ($trainer->centers->isNotEmpty())
                        · <i class="ti ti-building-community me-1"></i>{{ $trainer->centers->pluck('name')->join(', ') }}
                    @endif
                </p>
            </div>
        </div>
        <a href="{{ route('trainer.classes.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
            <i class="ti ti-plus"></i>{{ __('Schedule Class') }}
        </a>
    </div>

    {{-- ── Today ────────────────────────────────────────────────────────── --}}
    <h6 class="text-muted text-uppercase small fw-semibold mb-2">{{ __('Today') }}</h6>
    <div class="row g-3 mb-4">

        {{-- Attendance so far today --}}
        @if ($attendanceToday)
            @php
                $roster = max(1, $attendanceToday['roster']);
                $bars = [
                    ['n' => $attendanceToday['present'], 'class' => 'bg-success', 'label' => __('Present')],
                    ['n' => $attendanceToday['half'],    'class' => 'bg-warning', 'label' => __('Half Day')],
                    ['n' => $attendanceToday['absent'],  'class' => 'bg-danger',  'label' => __('Absent')],
                ];
            @endphp
            <div class="col-12 col-xl-5">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0"><i class="ti ti-fingerprint me-2"></i>{{ __("Attendance Today") }}</h5>
                        <a href="{{ route('trainer.attendance.index') }}" class="btn btn-sm btn-outline-primary">{{ __('Details') }}</a>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-baseline gap-2 mb-3">
                            <span class="display-6 fw-bold text-success lh-1">{{ $attendanceToday['present'] }}</span>
                            <span class="text-muted">/ {{ $attendanceToday['roster'] }} {{ __('present') }}</span>
                        </div>

                        <div class="progress mb-3" style="height:10px;" role="progressbar"
                             aria-label="{{ __('Attendance Today') }}"
                             aria-valuenow="{{ $attendanceToday['present'] }}" aria-valuemin="0" aria-valuemax="{{ $attendanceToday['roster'] }}">
                            @foreach ($bars as $bar)
                                @if ($bar['n'] > 0)
                                    <div class="progress-bar {{ $bar['class'] }}"
                                         style="width: {{ round($bar['n'] / $roster * 100, 2) }}%"
                                         title="{{ $bar['label'] }}: {{ $bar['n'] }}"></div>
                                @endif
                            @endforeach
                        </div>

                        <div class="row g-2 text-center">
                            @foreach ($bars as $bar)
                                <div class="col-3">
                                    <div class="fw-bold">{{ $bar['n'] }}</div>
                                    <div class="text-muted small">{{ $bar['label'] }}</div>
                                </div>
                            @endforeach
                            <div class="col-3">
                                <div class="fw-bold text-muted">{{ $attendanceToday['pending'] }}</div>
                                <div class="text-muted small">{{ __('No record') }}</div>
                            </div>
                        </div>

                        @if ($attendanceToday['recorded'] === 0)
                            <p class="text-muted small mb-0 mt-3">
                                <i class="ti ti-info-circle me-1"></i>{{ __('No punches have synced from the biometric machine yet today.') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Today's classes --}}
        <div class="col-12 {{ $attendanceToday ? 'col-xl-7' : '' }}">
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
    </div>

    {{-- ── Needs attention ──────────────────────────────────────────────── --}}
    <h6 class="text-muted text-uppercase small fw-semibold mb-2">{{ __('Needs Attention') }}</h6>
    <div class="card mb-4">
        <div class="card-body">
            @forelse ($alerts as $alert)
                <div class="d-flex align-items-start gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <span class="avatar avatar-sm rounded bg-{{ $alert['tone'] }}-subtle text-{{ $alert['tone'] }} flex-shrink-0">
                        <i class="{{ $alert['icon'] }}"></i>
                    </span>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $alert['text'] }}</div>
                        @if (isset($alert['students']))
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                @foreach ($alert['students'] as $s)
                                    <a href="{{ route('trainer.attendance.show', $s['id']) }}"
                                       class="badge bg-danger-subtle text-danger text-decoration-none">
                                        {{ $s['name'] }} · {{ $s['percentage'] }}%
                                    </a>
                                @endforeach
                                @if ($alert['more'] > 0)
                                    <span class="badge bg-light text-muted border">+{{ $alert['more'] }} {{ __('more') }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                    <a href="{{ $alert['route'] }}" class="btn btn-sm btn-outline-{{ $alert['tone'] }} flex-shrink-0">{{ $alert['cta'] }}</a>
                </div>
            @empty
                <div class="text-success text-center py-4">
                    <i class="ti ti-circle-check fs-1 d-block mb-2 opacity-75"></i>
                    <span class="fw-semibold">{{ __('All clear — nothing needs your attention right now.') }}</span>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── Standing counts ──────────────────────────────────────────────── --}}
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

    {{-- ── Reference panels ─────────────────────────────────────────────── --}}
    <div class="row g-3 mb-4">
        {{-- My assigned centers --}}
        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="ti ti-building-community me-2"></i>{{ __('My Centers') }}</h5>
                    <span class="badge bg-primary-subtle text-primary">{{ $trainer->centers->count() }}</span>
                </div>
                <div class="card-body">
                    @forelse ($trainer->centers as $center)
                        <div class="d-flex align-items-center gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <span class="avatar avatar-md rounded bg-warning-subtle text-warning"><i class="ti ti-building"></i></span>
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
        </div>

        {{-- Recent certificates --}}
        <div class="col-12 col-xl-6">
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

    {{-- ── Quick links ──────────────────────────────────────────────────── --}}
    <div class="row g-3">
        @foreach ($links as $link)
            @continue(! Route::has($link['route']))
            <div class="col-12 col-md-6 col-xl-3">
                <a href="{{ route($link['route']) }}" class="card h-100 text-decoration-none">
                    <div class="card-body">
                        <span class="avatar avatar-md rounded bg-primary-subtle text-primary mb-3">
                            <i class="{{ $link['icon'] }}"></i>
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
