@extends('backend.layouts.app')

@section("title")
    @lang("Dashboard")
@endsection

@section("breadcrumbs")
    <x-backend.breadcrumbs :title="__('Dashboard')">
        <x-backend.breadcrumb-item type="active">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

{{--
    Admin dashboard.

    Every figure is prepared by App\Http\Controllers\Backend\BackendController;
    this view renders markup and mounts charts, and runs no queries of its own.
    Learner-behaviour numbers come from App\Support\Performance\PerformanceMetrics
    under the admin scope, so they agree with the student, trainer and center
    dashboards by construction.

    Charts come from public/assets/js/lms-charts.js. The backend layout does not
    load d3, so this page loads it itself in the after-scripts stack, ahead of
    the kit. The kit's colours are CSS custom properties, set in the style block
    below for both themes — never restate a chart colour in JS.

    Note: never write the raw-block directive for inline PHP inside a Blade
    comment. Blade extracts those blocks before it strips comments, so a mention
    in prose opens a real block and swallows the template down to the next
    closing tag.
--}}

@php
    $hour     = (int) now()->format('G');
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));

    // Quick actions — each is dropped when the module that owns it is disabled.
    $actions = collect([
        ['route' => 'backend.enrollments.create', 'icon' => 'ti ti-clipboard-plus', 'label' => __('Enroll a student')],
        ['route' => 'backend.students.create',    'icon' => 'ti ti-user-plus',      'label' => __('Add student')],
        ['route' => 'backend.courses.create',     'icon' => 'ti ti-book',           'label' => __('Create course')],
    ])->filter(fn ($a) => Route::has($a['route']))->values();

    // Status colours are shared by the stacked bar and its legend, so they are
    // resolved once here rather than stated twice in two different languages.
    $toneHex = [
        'success'   => '#03C95A',
        'secondary' => '#6B7280',
        'warning'   => '#FFC107',
        'info'      => '#1B84FF',
    ];

    $statusSegments = collect($enrollmentStatus['rows'])
        ->map(fn ($row) => [
            'label' => $row['label'],
            'value' => $row['count'],
            'color' => $toneHex[$row['tone']] ?? $toneHex['secondary'],
        ])->values()->all();

    $hasAssessments = ($assessments['attempts'] ?? 0) > 0;
    $hasAttendance  = ($attendance['total'] ?? 0) > 0;

    // Single variable for @json() below — Blade's directive parser counts
    // brackets, so a multi-line array literal in the argument list gets
    // truncated at the wrong closer and emits invalid PHP.
    $chartPayload = [
        'sparks'     => collect($kpis)->pluck('spark')->all(),
        'growth'     => $growth['points'],
        'status'     => $statusSegments,
        'calendar'   => $activity['calendar'],
        'weekday'    => $activity['weekday'],
        'courses'    => $progress['courseBars'] ?? [],
        'states'     => $progress['lessonStates']['segments'] ?? [],
        'types'      => $library['types'],
        'scores'     => $hasAssessments ? ['points' => $assessments['points'], 'pass' => $assessments['passMark']] : null,
        'attendance' => $hasAttendance ? $attendance['trend'] : null,
    ];
@endphp

@section("content")

<div class="dash">

    {{-- ── Header ────────────────────────────────────────────────── --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $greeting }}, {{ auth()->user()->name ?? __('Admin') }}</h4>
            <p class="dash-sub mb-0">
                <i class="ti ti-calendar-event"></i> {{ now()->translatedFormat('l, j F Y') }}
                &nbsp;·&nbsp; {{ __('Everything below covers the last 30 days unless it says otherwise.') }}
            </p>
        </div>

        @if ($actions->isNotEmpty())
            <div class="d-flex flex-wrap gap-2">
                @foreach ($actions as $i => $action)
                    <a href="{{ route($action['route']) }}"
                       class="btn btn-sm {{ $i === 0 ? 'btn-primary' : 'btn-outline-secondary' }} d-inline-flex align-items-center gap-1">
                        <i class="{{ $action['icon'] }}"></i>{{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── Headline tiles ────────────────────────────────────────── --}}
    @if (! empty($kpis))
        <div class="row g-3 mb-3">
            @foreach ($kpis as $i => $kpi)
                <div class="col-sm-6 col-lg-3">
                    <div class="card dash-tile h-100 mb-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="dash-tile__icon"><i class="{{ $kpi['icon'] }}"></i></span>
                                <span class="dash-tile__label flex-grow-1">{{ $kpi['label'] }}</span>
                                @if ($kpi['route'])
                                    <a href="{{ $kpi['route'] }}" class="dash-tile__go"
                                       aria-label="{{ __('Open :section', ['section' => $kpi['label']]) }}">
                                        <i class="ti ti-arrow-up-right"></i>
                                    </a>
                                @endif
                            </div>

                            <div class="d-flex align-items-baseline gap-2">
                                <span class="dash-tile__value">{{ $kpi['value'] }}</span>
                                @if ($kpi['delta'] !== null)
                                    @php $up = $kpi['delta'] >= 0; @endphp
                                    <span class="dash-delta dash-delta--{{ $kpi['delta'] === 0 ? 'flat' : ($up ? 'up' : 'down') }}">
                                        <i class="ti ti-{{ $kpi['delta'] === 0 ? 'minus' : ($up ? 'trending-up' : 'trending-down') }}"></i>
                                        {{ $up ? '+' : '' }}{{ $kpi['delta'] }}%
                                    </span>
                                @endif
                            </div>

                            <div class="dash-spark" id="spark-{{ $i }}"></div>

                            <div class="dash-tile__caption">{{ $kpi['caption'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ── What the platform holds ───────────────────────────────── --}}
    @if (! empty($inventory))
        <div class="card dash-strip mb-4">
            <div class="card-body p-0">
                <div class="d-flex flex-wrap">
                    @foreach ($inventory as $item)
                        <a @if ($item['route']) href="{{ $item['route'] }}" @endif
                           class="dash-strip__item flex-fill">
                            <i class="{{ $item['icon'] }}"></i>
                            <span class="dash-strip__value">{{ $item['value'] }}</span>
                            <span class="dash-strip__label">{{ $item['label'] }}</span>
                            @if ($item['note'])
                                <span class="dash-strip__note">{{ $item['note'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4">

        {{-- ── Enrollment growth ─────────────────────────────────── --}}
        <div class="col-lg-8">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="card-title mb-0">{{ __('Enrollment growth') }}</h5>
                        <span class="dash-sub">{{ __(':n enrollments over the last 12 months', ['n' => number_format($growth['total'])]) }}</span>
                    </div>
                    @if (Route::has('backend.enrollments.index'))
                        <a href="{{ route('backend.enrollments.index') }}" class="dash-link">{{ __('All enrollments') }} <i class="ti ti-arrow-right"></i></a>
                    @endif
                </div>
                <div class="card-body">
                    @if (collect($growth['points'])->sum('value') > 0)
                        <div id="chart-growth"></div>
                    @else
                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-chart-bar', 'message' => __('No enrollments recorded yet.')])
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Learner activity calendar ─────────────────────────── --}}
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="card-title mb-0">{{ __('Learner activity') }}</h5>
                        <span class="dash-sub">
                            {{ __('Last 12 weeks') }}
                            @if ($activity['totalSeconds'] > 0)
                                &nbsp;·&nbsp; {{ __(':n active days of 30', ['n' => $activity['activeDays']]) }}
                            @endif
                        </span>
                    </div>
                    @if (Route::has('backend.journey.index'))
                        <a href="{{ route('backend.journey.index') }}" class="dash-link">{{ __('Monitor students') }} <i class="ti ti-arrow-right"></i></a>
                    @endif
                </div>
                <div class="card-body">
                    @if ($activity['totalSeconds'] > 0)
                        <div id="chart-calendar"></div>
                    @else
                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-player-play', 'message' => __('No learners have watched anything yet.')])
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Enrollment status ─────────────────────────────────── --}}
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Enrollment status') }}</h5>
                    <span class="dash-sub">{{ __(':n in total', ['n' => number_format($enrollmentStatus['total'])]) }}</span>
                </div>
                <div class="card-body">
                    @if ($enrollmentStatus['total'] > 0)
                        <div id="chart-status" class="mb-3"></div>
                        <ul class="dash-legend list-unstyled mb-0">
                            @foreach ($enrollmentStatus['rows'] as $row)
                                <li>
                                    <span class="dash-dot" style="background: {{ $toneHex[$row['tone']] ?? $toneHex['secondary'] }}"></span>
                                    <span class="flex-grow-1">{{ $row['label'] }}</span>
                                    <span class="dash-legend__value">{{ number_format($row['count']) }}</span>
                                    <span class="dash-legend__pct">{{ $row['percent'] }}%</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-clipboard-off', 'message' => __('No enrollments recorded yet.')])
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Needs attention ───────────────────────────────────── --}}
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Needs attention') }}</h5>
                    <span class="dash-sub">{{ __('Gaps worth closing before learners hit them') }}</span>
                </div>
                <div class="card-body p-0">
                    @forelse ($attention as $row)
                        <a @if ($row['route']) href="{{ $row['route'] }}" @endif class="dash-issue">
                            <span class="dash-issue__icon dash-issue__icon--{{ $row['tone'] }}"><i class="{{ $row['icon'] }}"></i></span>
                            <span class="flex-grow-1">{{ $row['label'] }}</span>
                            <span class="dash-issue__count">{{ number_format($row['count']) }}</span>
                            @if ($row['route'])
                                <i class="ti ti-chevron-right dash-issue__go"></i>
                            @endif
                        </a>
                    @empty
                        <div class="p-4">
                            @include('backend.partials.dash-empty', ['icon' => 'ti ti-circle-check', 'message' => __('Nothing needs attention. The catalogue is complete.')])
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ── When learners study ───────────────────────────────── --}}
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('When learners study') }}</h5>
                    <span class="dash-sub">{{ __('Total watch time by day of week') }}</span>
                </div>
                <div class="card-body">
                    @if ($activity['totalSeconds'] > 0)
                        <div id="chart-weekday"></div>
                    @else
                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-calendar-off', 'message' => __('No study activity to chart yet.')])
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Latest enrollments ────────────────────────────────── --}}
        <div class="col-lg-8">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="card-title mb-0">{{ __('Latest enrollments') }}</h5>
                    @if (Route::has('backend.enrollments.index'))
                        <a href="{{ route('backend.enrollments.index') }}" class="dash-link">{{ __('See all') }} <i class="ti ti-arrow-right"></i></a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table dash-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Student') }}</th>
                                <th>{{ __('Course') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Enrolled') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentEnrollments as $enrollment)
                                <tr>
                                    <td class="fw-semibold">{{ $enrollment->student->name ?? __('Unknown') }}</td>
                                    <td class="dash-muted">{{ $enrollment->course->title ?? __('—') }}</td>
                                    <td>{!! $enrollment->status_label ?? '' !!}</td>
                                    <td class="text-end dash-muted small">{{ optional($enrollment->created_at)->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4">
                                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-inbox', 'message' => __('No enrollments yet.')])
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Newest students ───────────────────────────────────── --}}
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="card-title mb-0">{{ __('Newest students') }}</h5>
                    @if (Route::has('backend.students.index'))
                        <a href="{{ route('backend.students.index') }}" class="dash-link">{{ __('See all') }} <i class="ti ti-arrow-right"></i></a>
                    @endif
                </div>
                <div class="card-body p-0">
                    @forelse ($recentStudents as $student)
                        @php
                            $href = Route::has('backend.students.show') ? route('backend.students.show', $student) : null;
                        @endphp
                        <a @if ($href) href="{{ $href }}" @endif class="dash-person">
                            <img class="dash-person__avatar"
                                 src="{{ $student->avatar ? asset($student->avatar) : asset('img/default-avatar.jpg') }}"
                                 alt="{{ $student->name }}">
                            <span class="dash-person__body">
                                <span class="dash-person__name">{{ $student->name }}</span>
                                <span class="dash-person__meta">{{ $student->email }}</span>
                            </span>
                            <span class="dash-person__when">{{ optional($student->created_at)->diffForHumans() }}</span>
                        </a>
                    @empty
                        <div class="p-4">
                            @include('backend.partials.dash-empty', ['icon' => 'ti ti-user-off', 'message' => __('No students registered yet.')])
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ── Course progress ───────────────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Course progress') }}</h5>
                    <span class="dash-sub">
                        @if (($progress['learners'] ?? 0) > 0)
                            {{ __('Average :n% across :l learners', ['n' => $progress['avgProgress'], 'l' => $progress['learners']]) }}
                        @else
                            {{ __('Average completion per course') }}
                        @endif
                    </span>
                </div>
                <div class="card-body">
                    @if (! empty($progress['courseBars']))
                        <div id="chart-courses" class="mb-4"></div>

                        @php $states = $progress['lessonStates']; @endphp
                        @if ($states['total'] > 0)
                            <div class="dash-subhead">{{ __('Video lessons') }}</div>
                            <div id="chart-states" class="mb-2"></div>
                            <ul class="dash-legend dash-legend--inline list-unstyled mb-0">
                                @foreach ($states['segments'] as $i => $segment)
                                    <li>
                                        <span class="dash-dot" style="background: var(--lms-chart-ordinal-{{ $i + 1 }})"></span>
                                        <span>{{ $segment['label'] }}</span>
                                        <span class="dash-legend__value">{{ number_format($segment['value']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @else
                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-progress', 'message' => __('No learner progress to report yet.')])
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Content library ───────────────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="card-title mb-0">{{ __('Content library') }}</h5>
                        <span class="dash-sub">{{ __(':n lessons across the catalogue', ['n' => number_format($library['total'])]) }}</span>
                    </div>
                    @if (Route::has('backend.reports.content-coverage'))
                        <a href="{{ route('backend.reports.content-coverage') }}" class="dash-link">{{ __('Coverage report') }} <i class="ti ti-arrow-right"></i></a>
                    @endif
                </div>
                <div class="card-body">
                    @if (! empty($library['types']))
                        <div id="chart-types" class="mb-4"></div>

                        <div class="dash-subhead">{{ __('Modules by kind') }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($library['kinds'] as $kind)
                                <span class="dash-chip {{ $kind['value'] === 0 ? 'dash-chip--empty' : '' }}">
                                    {{ $kind['label'] }} <b>{{ number_format($kind['value']) }}</b>
                                </span>
                            @endforeach
                        </div>
                    @else
                        @include('backend.partials.dash-empty', ['icon' => 'ti ti-file-off', 'message' => __('The catalogue has no lessons yet.')])
                    @endif
                </div>
            </div>
        </div>

        {{-- ── Assessments & attendance — only once they have data ── --}}
        @if ($hasAssessments)
            <div class="col-lg-{{ $hasAttendance ? 6 : 12 }}">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="card-title mb-0">{{ __('Assessment results') }}</h5>
                            <span class="dash-sub">{{ __(':a attempts · :p% pass rate · :v% average', ['a' => number_format($assessments['attempts']), 'p' => $assessments['passRate'], 'v' => $assessments['avg']]) }}</span>
                        </div>
                        @if (Route::has('backend.quiz-results.index'))
                            <a href="{{ route('backend.quiz-results.index') }}" class="dash-link">{{ __('See all') }} <i class="ti ti-arrow-right"></i></a>
                        @endif
                    </div>
                    <div class="card-body">
                        <div id="chart-scores"></div>
                    </div>
                </div>
            </div>
        @endif

        @if ($hasAttendance)
            <div class="col-lg-{{ $hasAssessments ? 6 : 12 }}">
                <div class="card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('Class attendance') }}</h5>
                        <span class="dash-sub">{{ __(':r% attended · :p present, :l late, :a absent', ['r' => $attendance['rate'], 'p' => number_format($attendance['present']), 'l' => number_format($attendance['late']), 'a' => number_format($attendance['absent'])]) }}</span>
                    </div>
                    <div class="card-body">
                        <div id="chart-attendance"></div>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>

<script type="application/json" id="dash-data">
    @json($chartPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
</script>

@endsection

@push('after-styles')
<style>
    /* Page chrome. Bootstrap components (.card, .table, .list-group) are
       already themed by assets/css/style.css; these are for the bits it has
       no opinion about. */
    .dash {
        --dash-ink:         #111827;
        --dash-muted:       #6B7280;
        --dash-line:        #E9ECEF;
        --dash-soft:        #F7F8FA;
        --dash-accent:      #F26522;
        --dash-accent-soft: rgba(242, 101, 34, .12);
    }

    /*
     * The chart kit reads every colour off these custom properties (see
     * public/assets/js/lms-charts.js), resolving them from <html> — so the
     * palette lives on :root, not on .dash. Redefining them under
     * [data-theme=dark] is all it takes to re-skin every chart on the page.
     */
    :root {
        --lms-chart-series:      #F26522;
        --lms-chart-hover:       #F58A56;
        --lms-chart-ordinal-1:   #FBD3BE;
        --lms-chart-ordinal-2:   #F58A56;
        --lms-chart-ordinal-3:   #A63A0C;
        --lms-chart-bucket-1:    #FBD3BE;
        --lms-chart-bucket-2:    #F79A6B;
        --lms-chart-bucket-3:    #F26522;
        --lms-chart-bucket-4:    #A63A0C;
        --lms-chart-zero:        #F1F3F5;
        --lms-chart-grid:        #EEF0F3;
        --lms-chart-base:        #DEE2E6;
        --lms-chart-muted:       #8B93A1;
        --lms-chart-ink:         #111827;
        --lms-chart-track:       #F5F6F8;
        --lms-chart-meter-track: #FDE5D7;
        --lms-chart-surface:     #FFFFFF;
        --lms-chart-rule:        #CBD5E1;
        --lms-chart-tip-label:   #CBD5E1;
    }

    [data-theme=dark] {
        /* On a near-black surface the ramp has to run dark → bright, or "more"
           reads as "less". Same hue, inverted direction. */
        --lms-chart-series:      #F58A56;
        --lms-chart-hover:       #FBA97F;
        --lms-chart-ordinal-1:   #7A3512;
        --lms-chart-ordinal-2:   #C4501A;
        --lms-chart-ordinal-3:   #F58A56;
        --lms-chart-bucket-1:    #4A2210;
        --lms-chart-bucket-2:    #8A3A14;
        --lms-chart-bucket-3:    #C4501A;
        --lms-chart-bucket-4:    #F58A56;
        --lms-chart-zero:        #1A1A1A;
        --lms-chart-grid:        #1F2228;
        --lms-chart-base:        #2A2E35;
        --lms-chart-muted:       #8B93A1;
        --lms-chart-ink:         #D8DFEE;
        --lms-chart-track:       #151515;
        --lms-chart-meter-track: #3A1C0B;
        --lms-chart-surface:     #0D0D0D;
        --lms-chart-rule:        #3A3F47;
        --lms-chart-tip-label:   #9AA3B2;
    }

    [data-theme=dark] .dash {
        --dash-ink:         #D8DFEE;
        --dash-muted:       #8B93A1;
        --dash-line:        #1F2228;
        --dash-soft:        #151515;
        --dash-accent-soft: rgba(242, 101, 34, .18);
    }

    /* ── shared bits ─────────────────────────────────────────────── */
    .dash .card { border-radius: 14px; }
    .dash .card-header { padding-block: .85rem; }
    .dash .card-title { font-size: .95rem; font-weight: 600; }
    .dash-sub { font-size: .75rem; color: var(--dash-muted); }
    .dash-muted { color: var(--dash-muted); }
    .dash-link { font-size: .75rem; font-weight: 600; white-space: nowrap; }
    .dash-subhead {
        font-size: .68rem; font-weight: 700; letter-spacing: .06em;
        text-transform: uppercase; color: var(--dash-muted); margin-bottom: .6rem;
    }
    .dash-empty { text-align: center; color: var(--dash-muted); padding: 1.5rem .5rem; }
    .dash-empty i { font-size: 1.6rem; display: block; margin-bottom: .35rem; opacity: .55; }
    .dash-empty span { font-size: .8rem; }

    /* ── headline tiles ──────────────────────────────────────────── */
    .dash-tile__icon {
        width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0;
        display: grid; place-items: center; font-size: 1.05rem;
        background: var(--dash-accent-soft); color: var(--dash-accent);
    }
    .dash-tile__label {
        font-size: .78rem; font-weight: 600; color: var(--dash-muted);
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .dash-tile__go { color: var(--dash-muted); font-size: .9rem; line-height: 1; }
    .dash-tile__go:hover { color: var(--dash-accent); }
    .dash-tile__value {
        font-size: 1.75rem; font-weight: 700; line-height: 1;
        letter-spacing: -.02em; color: var(--dash-ink);
        font-variant-numeric: tabular-nums;
    }
    .dash-tile__caption { font-size: .73rem; color: var(--dash-muted); }
    .dash-spark { height: 34px; margin: .55rem 0 .35rem; }

    .dash-delta {
        display: inline-flex; align-items: center; gap: .15rem;
        font-size: .7rem; font-weight: 600; border-radius: 999px; padding: .1rem .4rem;
    }
    .dash-delta i { font-size: .8rem; }
    .dash-delta--up   { color: #03C95A; background: rgba(3, 201, 90, .12); }
    .dash-delta--down { color: #E70D0D; background: rgba(231, 13, 13, .12); }
    .dash-delta--flat { color: var(--dash-muted); background: var(--dash-soft); }

    /* ── inventory strip ─────────────────────────────────────────── */
    .dash-strip__item {
        display: flex; align-items: baseline; gap: .4rem; flex-wrap: wrap;
        min-width: 150px; padding: .9rem 1.1rem; color: inherit;
        border-inline-end: 1px solid var(--dash-line);
    }
    .dash-strip__item:last-child { border-inline-end: 0; }
    a.dash-strip__item:hover { background: var(--dash-soft); }
    .dash-strip__item > i { color: var(--dash-muted); font-size: .95rem; }
    .dash-strip__value {
        font-size: 1.05rem; font-weight: 700; color: var(--dash-ink);
        font-variant-numeric: tabular-nums;
    }
    .dash-strip__label { font-size: .78rem; color: var(--dash-muted); }
    .dash-strip__note {
        font-size: .68rem; color: var(--dash-muted);
        background: var(--dash-soft); border-radius: 999px; padding: .05rem .4rem;
    }

    /* ── legends ─────────────────────────────────────────────────── */
    .dash-legend li {
        display: flex; align-items: center; gap: .5rem;
        font-size: .8rem; padding: .3rem 0; color: var(--dash-ink);
    }
    .dash-legend__value { font-weight: 600; font-variant-numeric: tabular-nums; }
    .dash-legend__pct { color: var(--dash-muted); min-width: 2.6rem; text-align: end; }
    .dash-legend--inline { display: flex; flex-wrap: wrap; gap: 0 1rem; }
    .dash-legend--inline li { padding: .15rem 0; }
    .dash-dot { width: 9px; height: 9px; border-radius: 3px; flex-shrink: 0; }

    /* ── needs attention ─────────────────────────────────────────── */
    .dash-issue {
        display: flex; align-items: center; gap: .65rem;
        padding: .7rem 1.1rem; font-size: .82rem; color: var(--dash-ink);
        border-block-start: 1px solid var(--dash-line);
    }
    .dash-issue:first-child { border-block-start: 0; }
    a.dash-issue:hover { background: var(--dash-soft); }
    .dash-issue__icon {
        width: 28px; height: 28px; border-radius: 8px; flex-shrink: 0;
        display: grid; place-items: center; font-size: .9rem;
    }
    .dash-issue__icon--danger  { color: #E70D0D; background: rgba(231, 13, 13, .12); }
    .dash-issue__icon--warning { color: #C77700; background: rgba(255, 193, 7, .16); }
    .dash-issue__icon--info    { color: #1B84FF; background: rgba(27, 132, 255, .12); }
    .dash-issue__count { font-weight: 700; font-variant-numeric: tabular-nums; }
    .dash-issue__go { color: var(--dash-muted); font-size: .85rem; }

    /* ── tables & people ─────────────────────────────────────────── */
    .dash-table thead th {
        font-size: .68rem; font-weight: 600; letter-spacing: .05em;
        text-transform: uppercase; color: var(--dash-muted);
    }
    .dash-table td { font-size: .84rem; }

    .dash-person {
        display: flex; align-items: center; gap: .7rem;
        padding: .6rem 1.1rem; color: var(--dash-ink);
        border-block-start: 1px solid var(--dash-line);
    }
    .dash-person:first-child { border-block-start: 0; }
    a.dash-person:hover { background: var(--dash-soft); }
    .dash-person__avatar {
        width: 34px; height: 34px; border-radius: 50%;
        object-fit: cover; flex-shrink: 0;
    }
    .dash-person__body { min-width: 0; flex-grow: 1; }
    .dash-person__name {
        display: block; font-size: .84rem; font-weight: 600;
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .dash-person__meta {
        display: block; font-size: .73rem; color: var(--dash-muted);
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .dash-person__when { font-size: .72rem; color: var(--dash-muted); white-space: nowrap; }

    /* ── chips ───────────────────────────────────────────────────── */
    .dash-chip {
        font-size: .75rem; border-radius: 999px; padding: .2rem .65rem;
        background: var(--dash-soft); color: var(--dash-ink);
        border: 1px solid var(--dash-line);
    }
    .dash-chip b { font-variant-numeric: tabular-nums; }
    .dash-chip--empty { color: var(--dash-muted); opacity: .7; }

    /* The calendar is a fixed-size grid — the kit caps a cell at 16px, so 12
       weeks can never exceed ~256px. Pin the host to that and centre it. */
    #chart-calendar { max-width: 280px; margin-inline: auto; }

    /* ── chart tooltip, shared by every chart in the kit ─────────── */
    .lms-chart-tip {
        position: absolute; z-index: 20; pointer-events: none;
        background: #111827; color: #fff; border-radius: 10px;
        padding: 7px 11px; font-size: .72rem; white-space: nowrap;
        box-shadow: 0 8px 20px rgba(0, 0, 0, .25);
    }
    .lms-chart-tip[hidden] { display: none; }
</style>
@endpush

@push('after-scripts')
<script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
<script src="{{ asset('assets/js/lms-charts.js') }}?v={{ @filemtime(public_path('assets/js/lms-charts.js')) ?: '1' }}"></script>
<script>
    // Wait for load rather than DOMContentLoaded: the theme's own script.js
    // runs after this stack and settles the sidebar width, and every chart
    // measures its host before drawing.
    window.addEventListener('load', function () {
        var el = document.getElementById('dash-data');
        if (!el || !window.LmsCharts) { return; }

        var data;
        try {
            data = JSON.parse(el.textContent);
        } catch (e) {
            console.error('[dashboard] failed to parse payload', e);
            return;
        }

        function count(v) { return Number(v).toLocaleString(); }
        function percent(v) { return Math.round(v) + '%'; }
        function duration(sec, short) {
            if (!sec) { return short ? '0' : '0 min'; }
            var m = Math.round(sec / 60);
            if (short) { return m >= 60 ? Math.round(m / 60) + 'h' : m + 'm'; }
            if (m < 60) { return m + ' min'; }
            var h = Math.floor(m / 60), r = m % 60;
            return r ? h + 'h ' + r + 'm' : h + 'h';
        }

        (data.sparks || []).forEach(function (values, i) {
            LmsCharts.spark('#spark-' + i, values);
        });

        if (data.growth && data.growth.length) {
            LmsCharts.column('#chart-growth', data.growth, {
                format: count, labelEvery: data.growth.length, height: 220,
                ariaLabel: 'New enrollments per month over the last 12 months'
            });
        }

        if (data.status && data.status.length) {
            LmsCharts.stack('#chart-status', data.status, { format: count });
        }

        if (data.calendar && data.calendar.length) {
            LmsCharts.heatmap('#chart-calendar', data.calendar, {
                format: duration,
                ariaLabel: 'Video watch time per day over the last 12 weeks'
            });
        }

        if (data.weekday && data.weekday.length) {
            LmsCharts.column('#chart-weekday', data.weekday, {
                format: duration, labelEvery: 7, height: 200,
                ariaLabel: 'Total video watch time by day of week'
            });
        }

        if (data.courses && data.courses.length) {
            LmsCharts.bar('#chart-courses', data.courses, {
                format: percent, max: 100, labelWidth: 150,
                ariaLabel: 'Average learner progress in each course'
            });
        }

        if (data.states && data.states.length) {
            LmsCharts.stack('#chart-states', data.states, { format: count });
        }

        if (data.types && data.types.length) {
            LmsCharts.bar('#chart-types', data.types, {
                format: count, labelWidth: 96,
                ariaLabel: 'Lessons in the catalogue by media type'
            });
        }

        if (data.scores && data.scores.points.length) {
            LmsCharts.line('#chart-scores', data.scores.points, {
                format: percent, max: 100,
                threshold: data.scores.pass,
                thresholdLabel: 'Pass ' + data.scores.pass + '%',
                ariaLabel: 'Average assessment score over time'
            });
        }

        if (data.attendance && data.attendance.length) {
            LmsCharts.line('#chart-attendance', data.attendance, {
                format: percent, max: 100,
                ariaLabel: 'Class attendance rate over time'
            });
        }
    });
</script>
@endpush
