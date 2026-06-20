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
            <p class="text-muted mb-0">{{ __('Here is what is happening across your platform today.') }}</p>
        </div>
        <div class="text-muted small">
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
            <div class="col-sm-6 col-xl-3 mb-4">
                <div class="card h-100 border-0 shadow-sm text-white bg-{{ $card['color'] }} bg-gradient">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fs-2 fw-bold lh-1">{{ number_format($card['value']) }}</div>
                                <div class="text-white-50 text-uppercase small fw-semibold mt-1">{{ $card['title'] }}</div>
                            </div>
                            <span class="bg-white bg-opacity-25 text-white rounded-3 d-grid"
                                  style="width:46px;height:46px;place-items:center;">
                                <i class="{{ $card['icon'] }}"></i>
                            </span>
                        </div>
                        @if ($card['sub'])
                            <div class="small text-white-50 mt-2"><i class="ti ti-point"></i> {{ $card['sub'] }}</div>
                        @endif
                    </div>
                    @if (Route::has($card['route']))
                        <div class="card-footer bg-white bg-opacity-10 border-top-0 py-2">
                            <a class="d-flex justify-content-between align-items-center text-decoration-none text-white small fw-semibold"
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
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="ti ti-user-plus text-success me-2"></i>{{ __('Recent Enrollments') }}</h5>
                    @if (Route::has('backend.enrollments.index'))
                        <a href="{{ route('backend.enrollments.index') }}" class="small text-decoration-none">{{ __('See all') }}</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="text-muted small text-uppercase">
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
                                    <td class="text-muted">{{ $enrollment->course->title ?? __('—') }}</td>
                                    <td>{!! $enrollment->status_label ?? '' !!}</td>
                                    <td class="text-end text-muted small">{{ optional($enrollment->created_at)->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="ti ti-inbox fs-3 d-block mb-1"></i>{{ __('No enrollments yet') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Module catalogue: per-course module count by kind ─────────── --}}
            @if (! empty($moduleCatalogue['rows']))
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="ti ti-book text-info me-2"></i>{{ __('Module Catalogue') }}
                            <span class="text-muted fw-normal small">— {{ __(':n module entries across :c courses', ['n' => $moduleCatalogue['grandTotal'], 'c' => count($moduleCatalogue['rows'])]) }}</span>
                        </h5>
                        @if (Route::has('backend.courses.index'))
                            <a href="{{ route('backend.courses.index') }}" class="small text-decoration-none">{{ __('See all') }}</a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-muted small text-uppercase">
                                <tr>
                                    <th>{{ __('Course') }}</th>
                                    @foreach ($moduleCatalogue['kinds'] as $label)
                                        <th class="text-center">{{ $label }}</th>
                                    @endforeach
                                    <th class="text-center">{{ __('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($moduleCatalogue['rows'] as $row)
                                    <tr>
                                        <td class="fw-semibold">{{ $row['title'] }}</td>
                                        @foreach ($row['counts'] as $count)
                                            <td class="text-center {{ $count === 0 ? 'text-muted' : '' }}">{{ $count }}</td>
                                        @endforeach
                                        <td class="text-center fw-semibold">{{ $row['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-top">
                                <tr class="fw-bold">
                                    <td>{{ __('Total') }}</td>
                                    @foreach ($moduleCatalogue['totals'] as $total)
                                        <td class="text-center">{{ $total }}</td>
                                    @endforeach
                                    <td class="text-center">{{ $moduleCatalogue['grandTotal'] }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif

        </div>

        {{-- ── Enrollment status + recent students ──────────────── --}}
        <div class="col-lg-5">
            @if (! empty($enrollmentStatus))
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header"><h5 class="card-title mb-0"><i class="ti ti-chart-donut text-primary me-2"></i>{{ __('Enrollment Status') }}</h5></div>
                    <div class="card-body">
                        @php $totalEnr = collect($enrollmentStatus)->sum('count') ?: 1; @endphp
                        @foreach ($enrollmentStatus as $row)
                            @php $pct = round($row['count'] / $totalEnr * 100); @endphp
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span><i class="ti ti-point text-{{ $row['color'] }}"></i> {{ __($row['label']) }}</span>
                                <span class="text-muted">
                                    <span class="fw-semibold text-body">{{ number_format($row['count']) }}</span> · {{ $pct }}%
                                </span>
                            </div>
                            <div class="progress progress-xs mb-3">
                                <div class="progress-bar bg-{{ $row['color'] }}" role="progressbar"
                                     style="width: {{ $pct }}%"></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="ti ti-users text-danger me-2"></i>{{ __('New Students') }}</h5>
                    @if (Route::has('backend.students.index'))
                        <a href="{{ route('backend.students.index') }}" class="small text-decoration-none">{{ __('See all') }}</a>
                    @endif
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($recentStudents as $student)
                        <li class="list-group-item d-flex align-items-center gap-3">
                            <span class="bg-primary bg-opacity-10 rounded-circle d-grid flex-shrink-0"
                                  style="width:38px;height:38px;place-items:center;">
                                @php
                                    $avatar  = $student->avatar ? asset($student->avatar) : asset('img/default-avatar.jpg');
                                @endphp
                                <img src="{{ e($avatar) }}" class="img-fluid rounded-circle" alt="{{ e($student->name) }}" style="object-fit:cover;">
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold text-truncate">{{ $student->name }}</div>
                                <div class="small text-muted text-truncate">{{ $student->email }}</div>
                            </div>
                            <span class="small text-muted">{{ optional($student->created_at)->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-4">
                            <i class="ti ti-user-off fs-3 d-block mb-1"></i>{{ __('No students yet') }}
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

@endsection
