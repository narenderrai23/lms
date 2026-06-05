@extends('backend.layouts.app')

@section("title")
    @lang("Dashboard")
@endsection

@section("breadcrumbs")
    <x-backend.breadcrumbs :title="__('Dashboard')">
        <x-backend.breadcrumb-item type="active">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section("content")

    {{-- ── Welcome ───────────────────────────────────────────────── --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ __('Welcome back') }}, {{ auth()->user()->name ?? __('Admin') }} 👋</h4>
            <p class="text-medium-emphasis mb-0">{{ __('Here is what is happening across your platform today.') }}</p>
        </div>
        <div class="text-medium-emphasis small">
            <i class="ti ti-calendar"></i> {{ now()->format('l, d M Y') }}
        </div>
    </div>

    {{-- ── Stat cards ────────────────────────────────────────────── --}}
    <div class="row">
        @php
            $cards = [
                ['key' => 'students',    'title' => __('Students'),    'icon' => 'ti ti-users',          'color' => 'danger', 'value' => $stats['students']['total'] ?? null,    'sub' => isset($stats['students']) ? __(':n active', ['n' => $stats['students']['active']]) : null, 'route' => 'backend.students.index'],
                ['key' => 'courses',     'title' => __('Courses'),     'icon' => 'ti ti-book',           'color' => 'info',    'value' => $stats['courses']['total'] ?? null,     'sub' => isset($stats['courses']) ? __(':n published', ['n' => $stats['courses']['published']]) : null, 'route' => 'backend.courses.index'],
                ['key' => 'enrollments', 'title' => __('Enrollments'), 'icon' => 'ti ti-user-plus',      'color' => 'success', 'value' => $stats['enrollments']['total'] ?? null, 'sub' => isset($stats['enrollments']) ? __(':n active', ['n' => $stats['enrollments']['active']]) : null, 'route' => 'backend.enrollments.index'],
                ['key' => 'trainers',    'title' => __('Trainers'),    'icon' => 'ti ti-presentation',   'color' => 'warning', 'value' => $stats['trainers']['total'] ?? null,    'sub' => isset($stats['trainers']) ? __(':n new this month', ['n' => $stats['trainers']['new']]) : null, 'route' => 'backend.trainers.index'],
            ];
        @endphp

        @foreach ($cards as $card)
            @continue($card['value'] === null)
            <div class="col-sm-6 col-xl-3">
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fs-2 fw-bold lh-1">{{ number_format($card['value']) }}</div>
                                <div class="text-medium-emphasis text-uppercase small fw-semibold mt-1">{{ $card['title'] }}</div>
                            </div>
                            <span class="bg-{{ $card['color'] }} bg-opacity-10 text-{{ $card['color'] }} rounded-3 d-grid"
                                  style="width:46px;height:46px;place-items:center;">
                                <i class="{{ $card['icon'] }}"></i>
                            </span>
                        </div>
                        @if ($card['sub'])
                            <div class="small text-medium-emphasis mt-2"><i class="ti ti-point-filled text-{{ $card['color'] }}"></i> {{ $card['sub'] }}</div>
                        @endif
                    </div>
                    @if (Route::has($card['route']))
                        <div class="card-footer bg-transparent border-top-0 py-2">
                            <a class="d-flex justify-content-between align-items-center text-decoration-none text-medium-emphasis small fw-semibold"
                               href="{{ route($card['route']) }}">
                                <span>{{ __('View all') }}</span>
                                <i class="ti ti-arrow-right"></i>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        {{-- ── Recent enrollments ───────────────────────────────── --}}
        <div class="col-lg-7">
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <strong>{{ __('Recent Enrollments') }}</strong>
                    @if (Route::has('backend.enrollments.index'))
                        <a href="{{ route('backend.enrollments.index') }}" class="small text-decoration-none">{{ __('See all') }}</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="text-medium-emphasis small text-uppercase">
                            <tr>
                                <th>{{ __('Student') }}</th>
                                <th>{{ __('Course') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentEnrollments as $enrollment)
                                <tr>
                                    <td>{{ $enrollment->student->name ?? __('Unknown') }}</td>
                                    <td class="text-medium-emphasis">{{ $enrollment->course->title ?? __('—') }}</td>
                                    <td>{!! $enrollment->status_label ?? '' !!}</td>
                                    <td class="text-end text-medium-emphasis small">{{ optional($enrollment->created_at)->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-medium-emphasis py-4">
                                        <i class="ti ti-inbox fs-3 d-block mb-1"></i>{{ __('No enrollments yet') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Enrollment status + recent students ──────────────── --}}
        <div class="col-lg-5">
            @if (! empty($enrollmentStatus))
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-transparent"><strong>{{ __('Enrollment Status') }}</strong></div>
                    <div class="card-body">
                        @php $totalEnr = collect($enrollmentStatus)->sum('count') ?: 1; @endphp
                        @foreach ($enrollmentStatus as $row)
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ __($row['label']) }}</span>
                                <span class="fw-semibold">{{ number_format($row['count']) }}</span>
                            </div>
                            <div class="progress progress-thin mb-3">
                                <div class="progress-bar bg-{{ $row['color'] }}" role="progressbar"
                                     style="width: {{ round($row['count'] / $totalEnr * 100) }}%"></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <strong>{{ __('New Students') }}</strong>
                    @if (Route::has('backend.students.index'))
                        <a href="{{ route('backend.students.index') }}" class="small text-decoration-none">{{ __('See all') }}</a>
                    @endif
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($recentStudents as $student)
                        <li class="list-group-item d-flex align-items-center gap-3">
                            <span class="bg-primary bg-opacity-10 rounded-circle d-grid flex-shrink-0"
                                  style="width:38px;height:38px;place-items:center;">
                                {{ strtoupper(mb_substr($student->name ?? '?', 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold text-truncate">{{ $student->name }}</div>
                                <div class="small text-medium-emphasis text-truncate">{{ $student->email }}</div>
                            </div>
                            <span class="small text-medium-emphasis">{{ optional($student->created_at)->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-medium-emphasis py-4">
                            <i class="ti ti-user-off fs-3 d-block mb-1"></i>{{ __('No students yet') }}
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

@endsection
