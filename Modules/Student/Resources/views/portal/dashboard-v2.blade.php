@extends('student::portal.layouts.app')

@section('title', 'Dashboard')

{{--
    Student dashboard v2 — chart-led.

    Every figure on this page is prepared by
    Modules\Student\Http\Controllers\Portal\DashboardV2Controller; this view
    renders markup and mounts charts, and runs no queries of its own. That is
    the main structural difference from v1, which does all of its aggregation
    inline in the view.

    Note: never write the raw-block directive for inline PHP inside a Blade
    comment. Blade extracts those blocks before it strips comments, so a mention
    in prose opens a real block and swallows the template down to the next
    closing tag.

    Charts come from public/assets/js/lms-charts.js, which draws on the d3
    already loaded by the portal layout. Because that layout loads d3 AFTER the
    'after-scripts' stack, the init block at the bottom waits on `window load`.
--}}

@php
    $fmtDuration = function (int $sec): string {
        if ($sec <= 0) {
            return '0m';
        }
        $m = (int) round($sec / 60);

        return $m < 60 ? $m.'m' : intdiv($m, 60).'h '.($m % 60).'m';
    };

    $card = 'rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6';

    // Table twins are assembled here rather than inline in @include(): Blade's
    // directive parser counts brackets, and an arrow function returning an array
    // literal inside the argument list makes it read the wrong closer.
    $trendTable = [
        'id'   => 'trend',
        'head' => [__('Date'), __('Watch time')],
        'rows' => collect($engagement['trend'])->reverse()
            ->map(fn ($d) => [$d['title'], $fmtDuration($d['value'])])->values()->all(),
    ];

    $weekdayTable = [
        'id'   => 'weekday',
        'head' => [__('Day'), __('Watch time')],
        'rows' => collect($engagement['weekday'])
            ->map(fn ($d) => [$d['label'], $fmtDuration($d['value'])])->values()->all(),
    ];

    $scoreTable = [
        'id'   => 'scores',
        'head' => [__('Attempt'), __('Score')],
        'rows' => collect($assessments['points'])->reverse()
            ->map(fn ($p) => [$p['title'], round($p['value']).'%'])->values()->all(),
    ];

    $attendanceTable = [
        'id'   => 'attendance',
        'head' => [__('Date'), __('Attended')],
        'rows' => collect($attendance['trend'])->reverse()
            ->map(fn ($d) => [$d['title'], $d['value'].'%'])->values()->all(),
    ];

    $topicTable = [
        'id'   => 'topics',
        'head' => [__('Topic'), __('Correct')],
        'rows' => collect($assessments['topics'])
            ->map(fn ($t) => [$t['title'], $t['value'].'%'])->values()->all(),
    ];

    // Single variable for @json() below — same bracket-counting limitation as
    // @include(): a multi-line array literal in the directive's argument list
    // gets truncated at the wrong closer and emits invalid PHP.
    $chartPayload = [
        'trend'      => $engagement['trend'],
        'weekday'    => $engagement['weekday'],
        'calendar'   => $engagement['calendar'],
        'courses'    => $progress['courseBars'],
        'scores'     => ['points' => $assessments['points'], 'pass' => $assessments['passMark']],
        'states'     => $progress['lessonStates']['segments'],
        'attendance' => ['trend' => $attendance['trend'], 'segments' => $attendance['segments']],
        'topics'     => $assessments['topics'],
    ];

    $scoreSubtitle = count($assessments['points'])
        ? __(':passed of :total passed · average :avg%', [
            'passed' => $assessments['passed'],
            'total'  => $assessments['attempts'],
            'avg'    => $assessments['avg'],
        ])
        : __('Your quiz results over time');
@endphp

@section('content')

<div aria-hidden="true" class="fixed inset-0 lg:left-[264px] -z-10 overflow-hidden pointer-events-none">
    <div class="absolute -top-40 -right-40 w-[44rem] h-[44rem] rounded-full blur-3xl opacity-50"
         style="background: radial-gradient(circle, rgba(109,94,252,.55), rgba(37,99,235,.45) 58%, transparent 72%);"></div>
    <div class="absolute -bottom-40 -left-40 w-[44rem] h-[44rem] rounded-full blur-3xl opacity-50"
         style="background: radial-gradient(circle, rgba(124,58,237,.50), rgba(6,182,212,.45) 58%, transparent 72%);"></div>
</div>

<div class="flex flex-col gap-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">{{ __('Your learning') }}</h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ __('A closer look at how you have been studying.') }}
            </p>
        </div>
        <a href="{{ route('student.dashboard') }}"
           class="text-xs font-semibold px-3 py-2 rounded-xl border border-slate-200 text-slate-500
                  hover:text-brand-600 hover:border-brand-100 transition">
            {{ __('Back to classic view') }}
        </a>
    </div>

    {{-- The KPI tile row lives on the classic dashboard
         (student::portal.dashboard); this page is the chart detail behind it. --}}

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- ── Watch trend: columns, not a line. A day with no sessions is real
               data ("watched nothing"); a line through zeros reads as a
               dropout. ── --}}
        <div class="{{ $card }} xl:col-span-2">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Watch activity') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('Video time over the last 30 days') }}</p>
                </div>
                <i class="ti ti-chart-bar text-slate-300 text-xl shrink-0"></i>
            </div>
            <div id="chart-trend" class="mt-4"></div>
            @include('student::portal.partials.chart-table', $trendTable)
        </div>

        {{-- ── Study rhythm: seven columns. Same form as the trend because the
               job is the same — compare magnitude across ordered slots. ── --}}
        <div class="{{ $card }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Study rhythm') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('Which days you study on') }}</p>
                </div>
                <i class="ti ti-calendar-week text-slate-300 text-xl shrink-0"></i>
            </div>
            <div id="chart-weekday" class="mt-4"></div>
            @include('student::portal.partials.chart-table', $weekdayTable)
        </div>
    </div>

    {{-- ── Calendar heatmap: magnitude across a grid → sequential, one hue
           light→dark, with a scale legend. "No activity" is a neutral rather
           than the lightest ramp step, so an empty day stays visible. ── --}}
    <div class="{{ $card }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold">{{ __('Activity calendar') }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Every day of the last 12 weeks') }}</p>
            </div>
            <i class="ti ti-calendar-stats text-slate-300 text-xl shrink-0"></i>
        </div>
        <div class="mt-4 overflow-x-auto">
            <div id="chart-calendar" class="min-w-[520px]"></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {{-- ── Course progress: horizontal bars. Long course names need the
               horizontal axis, and one series means one colour for every bar —
               a darker-where-bigger ramp would double-encode the length. ── --}}
        <div class="{{ $card }}">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Course progress') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('Lessons viewed in each course') }}</p>
                </div>
                <i class="ti ti-list-check text-slate-300 text-xl shrink-0"></i>
            </div>
            @if (count($progress['courseBars']))
                <div id="chart-courses"></div>
            @else
                <div class="text-center py-8 text-slate-400">
                    <i class="ti ti-book text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No active courses yet') }}</p>
                </div>
            @endif
        </div>

        {{-- ── Assessment scores: a line, because the job is trend over time,
               with the pass mark as a solid reference hairline. Markers carry a
               status tone, but the tooltip also says "Passed"/"Failed" so
               colour never carries the meaning alone. ── --}}
        <div class="{{ $card }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Assessment scores') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $scoreSubtitle }}
                    </p>
                </div>
                <i class="ti ti-target-arrow text-slate-300 text-xl shrink-0"></i>
            </div>
            @if (count($assessments['points']))
                <div id="chart-scores" class="mt-4"></div>
                @include('student::portal.partials.chart-table', $scoreTable)
            @else
                <div class="text-center py-8 text-slate-400">
                    <i class="ti ti-clipboard-text text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No completed assessments yet') }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- ── Lesson composition: part-to-whole → a stacked bar, not a pie. The
           three states are ordered (not started → in progress → completed), so
           they use the ordinal ramp of a single hue rather than three
           unrelated categorical colours. ── --}}
    @if ($progress['lessonStates']['total'] > 0)
        <div class="{{ $card }}">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Where your lessons stand') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __(':done of :total lessons finished', ['done' => $progress['lessonStates']['done'], 'total' => $progress['lessonStates']['total']]) }}
                    </p>
                </div>
                <i class="ti ti-stack-2 text-slate-300 text-xl shrink-0"></i>
            </div>
            <div id="chart-states"></div>
            {{-- Legend: always present for two or more series. --}}
            <div class="flex flex-wrap gap-x-6 gap-y-2 mt-3">
                @foreach ($progress['lessonStates']['segments'] as $i => $seg)
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-sm shrink-0"
                              style="background: {{ ['#B3A8FD', '#7B67F9', '#4634C4'][$i] }}"></span>
                        <span class="text-xs text-slate-600">{{ $seg['label'] }}</span>
                        <span class="text-xs font-semibold text-slate-900 tabular-nums">{{ $seg['value'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {{-- ── Attendance: a rate over time, so a line like the score chart. The
               part-to-whole split (present/late/absent) sits beside it as a
               stacked bar, since those three states are one total. ── --}}
        <div class="{{ $card }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Class attendance') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $attendance['total'] > 0
                            ? __(':present present · :late late · :absent absent', [
                                'present' => $attendance['present'],
                                'late'    => $attendance['late'],
                                'absent'  => $attendance['absent'],
                            ])
                            : __('Your class attendance over time') }}
                    </p>
                </div>
                <i class="ti ti-user-check text-slate-300 text-xl shrink-0"></i>
            </div>
            @if ($attendance['total'] > 0)
                <div id="chart-attendance-split" class="mt-4"></div>
                {{-- Legend, matching the lesson-composition pattern above. --}}
                <div class="flex flex-wrap gap-x-6 gap-y-2 mt-3">
                    @foreach ($attendance['segments'] as $i => $seg)
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-sm shrink-0"
                                  style="background: {{ ['#4634C4', '#7B67F9', '#B3A8FD'][$i] }}"></span>
                            <span class="text-xs text-slate-600">{{ $seg['label'] }}</span>
                            <span class="text-xs font-semibold text-slate-900 tabular-nums">{{ $seg['value'] }}</span>
                        </div>
                    @endforeach
                </div>
                @if (count($attendance['trend']))
                    <div id="chart-attendance" class="mt-5"></div>
                    @include('student::portal.partials.chart-table', $attendanceTable)
                @endif
            @else
                <div class="text-center py-8 text-slate-400">
                    <i class="ti ti-calendar-off text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No classes recorded yet') }}</p>
                </div>
            @endif
        </div>

        {{-- ── Topic accuracy: which subjects you get wrong, weakest first.
               Horizontal bars because topic names are long, and sorted so the
               thing to act on is at the top. Topics with fewer than three
               answered questions are left out upstream — too thin to read. ── --}}
        <div class="{{ $card }}">
            <div class="flex items-start justify-between gap-4 mb-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Topics to work on') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('Your accuracy per topic, weakest first') }}</p>
                </div>
                <i class="ti ti-bulb text-slate-300 text-xl shrink-0"></i>
            </div>
            @if (count($assessments['topics']))
                <div id="chart-topics"></div>
                @include('student::portal.partials.chart-table', $topicTable)
            @else
                <div class="text-center py-8 text-slate-400">
                    <i class="ti ti-help-circle text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('Answer more questions to see this') }}</p>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Payload for the chart kit. HEX flags prevent a </script> breakout. --}}
<script type="application/json" id="dash-v2-data">
    @json($chartPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
</script>

@endsection

@push('after-styles')
<style>
    /* Tooltip shared by every chart in the kit. */
    .lms-chart-tip {
        position: absolute; z-index: 20; pointer-events: none;
        background: #0f172a; color: #fff; border-radius: 12px;
        padding: 8px 12px; font-size: .75rem; white-space: nowrap;
        box-shadow: 0 8px 20px rgba(15, 23, 42, .25);
    }
    .lms-chart-tip[hidden] { display: none; }
</style>
@endpush

@push('after-scripts')
<script src="{{ asset('assets/js/lms-charts.js') }}?v={{ @filemtime(public_path('assets/js/lms-charts.js')) ?: '1' }}"></script>
<script>
    // The portal layout loads d3 AFTER this stack, so wait for window load —
    // the same constraint the classic dashboard's markmap block documents.
    window.addEventListener('load', function () {
        var el = document.getElementById('dash-v2-data');
        if (!el || !window.LmsCharts) { return; }

        var data;
        try {
            data = JSON.parse(el.textContent);
        } catch (e) {
            console.error('[dashboard-v2] failed to parse payload', e);
            return;
        }

        function duration(sec, short) {
            if (!sec) { return short ? '0' : '0 min'; }
            var m = Math.round(sec / 60);
            if (short) { return m >= 60 ? Math.round(m / 60) + 'h' : m + 'm'; }
            if (m < 60) { return m + ' min'; }
            var h = Math.floor(m / 60), r = m % 60;
            return r ? h + 'h ' + r + 'm' : h + 'h';
        }
        function percent(v) { return Math.round(v) + '%'; }

        LmsCharts.column('#chart-trend', data.trend, {
            format: duration,
            ariaLabel: 'Daily video watch time over the last 30 days'
        });

        LmsCharts.column('#chart-weekday', data.weekday, {
            format: duration, labelEvery: 7,
            ariaLabel: 'Video watch time by day of week'
        });

        LmsCharts.heatmap('#chart-calendar', data.calendar, {
            format: duration,
            ariaLabel: 'Daily activity calendar for the last 12 weeks'
        });

        if (data.courses.length) {
            LmsCharts.bar('#chart-courses', data.courses, {
                format: percent, max: 100,
                ariaLabel: 'Progress in each enrolled course'
            });
        }

        if (data.scores.points.length) {
            LmsCharts.line('#chart-scores', data.scores.points, {
                format: percent, max: 100,
                threshold: data.scores.pass,
                thresholdLabel: 'Pass ' + data.scores.pass + '%',
                ariaLabel: 'Assessment scores over time'
            });
        }

        if (data.states.length) {
            LmsCharts.stack('#chart-states', data.states, { format: String });
        }

        if (data.attendance.segments.length) {
            LmsCharts.stack('#chart-attendance-split', data.attendance.segments, { format: String });
        }

        if (data.attendance.trend.length) {
            LmsCharts.line('#chart-attendance', data.attendance.trend, {
                format: percent, max: 100,
                ariaLabel: 'Class attendance rate over time'
            });
        }

        if (data.topics.length) {
            LmsCharts.bar('#chart-topics', data.topics, {
                format: percent, max: 100,
                ariaLabel: 'Assessment accuracy per topic, weakest first'
            });
        }
    });
</script>
@endpush
