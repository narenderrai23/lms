@extends('student::portal.layouts.app')

@section('title', 'Dashboard')

@php
    use Illuminate\Support\Str;

    $user = Auth::guard('student')->user();

    // Required personal / education / contact details still blank — drives the
    // "complete your profile" prompt included at the end of this page.
    $user->loadMissing('profile');
    $missingDetails = $user->missingRequiredDetails();

    $enrollments = \Modules\Course\Models\CourseEnrollment::with([
            'course.modules.contents',   // needed for content-view progress
            'moduleCompletions',         // avoid N+1 in progressPercent()
            'contentViews',              // avoid N+1 in contentProgressPercent()
        ])
        ->where('student_id', $user->id)
        ->active()
        ->get();

    // Attach progress figures to each enrollment from the cached summary. The
    // cache is shared with the My Courses list + course page and refreshed
    // automatically whenever the student watches more.
    //   progress  = content-view progress (lessons viewed / total lessons)
    //   watch     = video-watch stats {total, started, completed, percent, watchTime}
    $enrollments->each(function ($e) {
        $summary     = $e->progressSummary();
        $e->progress = $summary['content_percent'];
        $e->watch    = $summary['video'];
    });

    $activeCount  = $enrollments->count();
    $avgProgress  = $activeCount ? (int) round($enrollments->avg('progress')) : 0;
    $completed    = $enrollments->where('progress', 100)->count();

    // Aggregate video-watch figures across all enrolled courses.
    $totalWatchTime = (int) $enrollments->sum(fn ($e) => $e->watch['watchTime']);
    $videosWatched  = (int) $enrollments->sum(fn ($e) => $e->watch['completed']);
    $totalVideos    = (int) $enrollments->sum(fn ($e) => $e->watch['total']);

    // "Continue learning" = the in-progress course with the most momentum
    // (highest progress that isn't finished), else the first enrollment.
    $continue = $enrollments->where('progress', '<', 100)->sortByDesc('progress')->first()
                ?? $enrollments->first();

    // Direct deep-link into the Vue content viewer (course::portal.courses.content-vue):
    // the first released lesson (skipping reels/FAQs, which aren't standalone
    // viewer pages) in the first unlocked module. Null when nothing is reachable.
    $firstLessonUrl = function ($enrollment) {
        foreach ($enrollment->course->modules as $m) {
            if (! $enrollment->isModuleUnlocked($m)) {
                continue;
            }
            $lesson = $m->contents
                ->reject(fn ($c) => in_array($c->type, ['reel', 'faq'], true))
                ->first(fn ($c) => $c->isReleasedFor($enrollment));
            if ($lesson) {
                return route('student.portal.courses.content', [$enrollment->course_id, $m->id, $lesson->id]);
            }
        }
        return null;
    };

    $continueLesson = $continue ? $firstLessonUrl($continue) : null;

    // Compact Course Mind Map preview for the right rail — the "continue" course's
    // full chain (course → modules → contents), rendered small with a link to the
    // full-screen map. Reuses the already-eager-loaded modules/contents.
    $mindmapEnrollment = $continue ?? $enrollments->first();
    $mindmapCourse = $mindmapEnrollment?->course;
    $mindmapTree = $mindmapCourse ? \Modules\Course\Services\CourseMindmap::tree($mindmapCourse) : null;

    // "Jump back in" — the student's most recently watched lesson, for one-tap
    // resume straight into the content viewer at their last position.
    $lastView = \Modules\Course\Models\ContentView::query()
        ->whereIn('course_enrollment_id', $enrollments->pluck('id'))
        ->whereNotNull('last_viewed_at')
        ->with(['content:id,course_module_id,title,type', 'content.module:id,course_id,title'])
        ->orderByDesc('last_viewed_at')
        ->first();

    $resume = null;
    if ($lastView && ($rc = $lastView->content) && ($rm = $rc->module)) {
        $resume = [
            'title'     => $rc->title,
            'module'    => $rm->title,
            'course'    => optional($enrollments->firstWhere('course_id', $rm->course_id)?->course)->title,
            'percent'   => (int) $lastView->watch_percent,
            'completed' => $lastView->completed_at !== null,
            'url'       => route('student.portal.courses.content', [$rm->course_id, $rm->id, $rc->id]),
        ];
    }

    // Learning streak + weekly watch goal, derived from per-play watch sessions.
    $viewIds = $enrollments->flatMap->contentViews->pluck('id');
    $streak = 0;
    $weekMinutes = 0;
    $weeklyGoalMinutes = 60;

    // Watch-activity chart window, zero-filled so every day owns a slot. A day
    // with no sessions is meaningful data ("watched nothing"), not a missing
    // point, which is why this is a bar series rather than a line.
    $watchWindowDays = 30;
    $watchDaily = [];
    for ($i = $watchWindowDays - 1; $i >= 0; $i--) {
        $watchDaily[now()->subDays($i)->toDateString()] = 0;
    }

    if ($viewIds->isNotEmpty()) {
        $sessions = \Modules\Course\Models\ContentWatchSession::query()
            ->whereIn('content_view_id', $viewIds)
            ->where('started_at', '>=', now()->subDays(60))
            ->get(['started_at', 'spent_seconds']);

        $activeDays = $sessions->map(fn ($s) => optional($s->started_at)->toDateString())->filter()->unique();

        // Consecutive days ending today; grace period keeps a streak "alive"
        // through the day before today's first lesson is watched.
        $cursor = now();
        if (! $activeDays->contains($cursor->toDateString())) {
            $cursor = $cursor->copy()->subDay();
        }
        while ($activeDays->contains($cursor->toDateString())) {
            $streak++;
            $cursor = $cursor->copy()->subDay();
        }

        $weekStart = now()->startOfWeek();
        $weekMinutes = intdiv((int) $sessions->filter(fn ($s) => $s->started_at && $s->started_at->gte($weekStart))->sum('spent_seconds'), 60);

        // Bucket the same 60-day collection loaded above by start date — the chart
        // costs no extra query. Sessions older than the window simply miss every
        // key and fall out. Caveat: started_at is stamped once when a play span
        // begins, so a session running past midnight books all of its seconds to
        // the day it started.
        foreach ($sessions as $s) {
            $day = optional($s->started_at)->toDateString();
            if ($day !== null && array_key_exists($day, $watchDaily)) {
                $watchDaily[$day] += (int) $s->spent_seconds;
            }
        }
    }
    $weeklyPct = $weeklyGoalMinutes > 0 ? min(100, (int) round($weekMinutes / $weeklyGoalMinutes * 100)) : 0;

    // Seconds-per-day is the single source of truth for the card: the headline
    // figures below are derived from the same array the bars are drawn from, so
    // the summary can never disagree with the chart.
    $watchSeries = [];
    foreach ($watchDaily as $day => $secs) {
        $watchSeries[] = ['d' => $day, 's' => $secs];
    }
    $watchTotalSeconds = array_sum($watchDaily);
    $watchActiveDays   = count(array_filter($watchDaily));
    $watchBestSeconds  = $watchDaily ? max($watchDaily) : 0;
    $watchFmt = function (int $sec): string {
        if ($sec <= 0) {
            return '0m';
        }
        $m = (int) round($sec / 60);

        return $m < 60 ? $m.'m' : intdiv($m, 60).'h '.($m % 60).'m';
    };

    // Upcoming deadlines from enrollment expiry dates.
    $deadlines = $enrollments
        ->filter(fn ($e) => $e->expires_at && $e->expires_at->isFuture())
        ->sortBy('expires_at')
        ->take(4);

    $greeting = (int) now()->format('G') < 12 ? __('Good morning')
              : ((int) now()->format('G') < 17 ? __('Good afternoon') : __('Good evening'));

    // Module "kind" → [label, tailwind badge tone] for the modules table.
    $kinds = [
        'theory'     => [__('course::text.kind_theory'),     'bg-brand-50 text-brand-600'],
        'practical'  => [__('course::text.kind_practical'),  'bg-sky-50 text-sky-600'],
        'live'       => [__('course::text.kind_live'),       'bg-amber-50 text-amber-600'],
        'assessment' => [__('course::text.kind_assessment'), 'bg-pink-50 text-pink-600'],
    ];
    $kindMeta = fn ($k) => $kinds[$k] ?? [Str::title($k), 'bg-slate-100 text-slate-500'];

    $totalModules = $enrollments->sum(fn ($e) => $e->course->modules->count());
@endphp

@section('content')

{{-- Decorative dual-wave background: purple→blue (top-right), purple→cyan
     (bottom-left), clean center. Scoped to the content area (offset past the
     sidebar on desktop) and behind the cards. --}}
<div aria-hidden="true" class="fixed inset-0 lg:left-[264px] -z-10 overflow-hidden pointer-events-none">
    <div class="absolute -top-40 -right-40 w-[44rem] h-[44rem] rounded-full blur-3xl opacity-50"
         style="background: radial-gradient(circle, rgba(109,94,252,.55), rgba(37,99,235,.45) 58%, transparent 72%);"></div>
    <div class="absolute -bottom-40 -left-40 w-[44rem] h-[44rem] rounded-full blur-3xl opacity-50"
         style="background: radial-gradient(circle, rgba(124,58,237,.50), rgba(6,182,212,.45) 58%, transparent 72%);"></div>
</div>

@php
    // Only the KPI row below uses these; the rest of the view keeps its own
    // inline styling. $stats/$assessments/$attendance come from
    // Modules\Student\Http\Controllers\Portal\DashboardController, which reads
    // the shared performance engine rather than querying here.
    $card = 'rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6';

    $fmtDuration = function (int $sec): string {
        if ($sec <= 0) {
            return '0m';
        }
        $m = (int) round($sec / 60);

        return $m < 60 ? $m.'m' : intdiv($m, 60).'h '.($m % 60).'m';
    };
@endphp

{{-- ── KPI row. Stat tiles, not charts: these are single current values,
       and a one-bar bar chart would say less than the number does.

       Three tiles about effort (time, lessons, streak) and three about
       outcome (progress, score, attendance). Score and attendance read
       "—" rather than 0% when there is nothing recorded, so an unassessed
       student is never shown as having failed.

       Sits outside the grid below, which places its children on explicit
       grid lines — a full-width child inside it would land on top of the
       main column. ── --}}
<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <div class="{{ $card }} !p-5">
        <p class="text-xs text-slate-500">{{ __('Watch time') }}</p>
        <p class="text-2xl font-extrabold leading-none mt-1.5">{{ $fmtDuration($stats['watchSeconds']) }}</p>
        {{-- Sparkline: the last 30 days of video time. --}}
        <div id="spark-watch" class="mt-2 -mb-1 h-8"></div>
    </div>
    <div class="{{ $card }} !p-5">
        <p class="text-xs text-slate-500">{{ __('Average progress') }}</p>
        <p class="text-2xl font-extrabold leading-none mt-1.5">{{ $stats['avgProgress'] }}%</p>
        <div id="meter-progress" class="mt-3"></div>
    </div>
    <div class="{{ $card }} !p-5">
        <p class="text-xs text-slate-500">{{ __('Lessons completed') }}</p>
        <p class="text-2xl font-extrabold leading-none mt-1.5">
            {{ $stats['videosDone'] }}<span class="text-slate-300 font-bold">/{{ $stats['videosTotal'] }}</span>
        </p>
        <p class="text-xs text-slate-400 mt-2.5">{{ trans_choice(':count course|:count courses', $stats['courses'], ['count' => $stats['courses']]) }}</p>
    </div>
    <div class="{{ $card }} !p-5">
        <p class="text-xs text-slate-500">{{ __('Average score') }}</p>
        <p class="text-2xl font-extrabold leading-none mt-1.5">
            @if ($stats['avgScore'] !== null)
                {{ $stats['avgScore'] }}%
            @else
                <span class="text-slate-300">&mdash;</span>
            @endif
        </p>
        <p class="text-xs text-slate-400 mt-2.5">
            {{ $assessments['attempts'] > 0
                ? trans_choice(':count attempt|:count attempts', $assessments['attempts'], ['count' => $assessments['attempts']])
                : __('No assessments yet') }}
        </p>
    </div>
    <div class="{{ $card }} !p-5">
        <p class="text-xs text-slate-500">{{ __('Attendance') }}</p>
        <p class="text-2xl font-extrabold leading-none mt-1.5">
            @if ($stats['attendance'] !== null)
                {{ $stats['attendance'] }}%
            @else
                <span class="text-slate-300">&mdash;</span>
            @endif
        </p>
        <p class="text-xs text-slate-400 mt-2.5">
            {{ $attendance['total'] > 0
                ? trans_choice(':count class|:count classes', $attendance['total'], ['count' => $attendance['total']])
                : __('No classes recorded') }}
        </p>
    </div>
    <div class="{{ $card }} !p-5">
        <p class="text-xs text-slate-500">{{ __('Current streak') }}</p>
        <p class="text-2xl font-extrabold leading-none mt-1.5">
            {{ $stats['streak'] }}<span class="text-base font-bold text-slate-400 ml-1">{{ trans_choice('day|days', $stats['streak']) }}</span>
        </p>
        <p class="text-xs text-slate-400 mt-2.5">
            {{ $stats['streak'] > 0 ? __('Keep it going') : __('Watch a lesson to start one') }}
        </p>
    </div>
</div>

{{-- Payload for the two KPI charts. HEX flags prevent a </script> breakout. --}}
<script type="application/json" id="dash-kpi-data">
    @json(['spark' => $stats['spark'], 'progress' => $stats['avgProgress']], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
</script>

{{-- Mobile/tablet (< xl): a single flex column whose children are reordered
     with order-* utilities. Desktop (xl): a 3-col grid with explicit line-based
     placement, so the layout is byte-for-byte the same as before. --}}
<div class="flex flex-col xl:grid xl:grid-cols-3 gap-6">

    {{-- ═══════════════════ MAIN COLUMN ═══════════════════ --}}
    {{-- Desktop: cols 1-2 / row 1.  Mobile/tablet: order-1 (first). --}}
    <div class="order-1 xl:order-none xl:col-start-1 xl:row-start-1 xl:col-span-2 space-y-6">

        {{-- Jump back in — one-tap resume of the last watched lesson. --}}
        @if ($resume)
            <a href="{{ $resume['url'] }}"
               data-anim-hover="pulse"
               class="group flex items-center gap-4 p-4 rounded-2xl bg-white border border-slate-100 shadow-sm hover:border-brand-100 hover:shadow-md transition animate-fade-up">
                <span class="grid place-items-center w-12 h-12 rounded-xl bg-brand-grad text-white text-xl shrink-0">
                    <i class="ti ti-player-play"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[11px] uppercase tracking-widest text-slate-400 font-semibold">{{ __('Jump back in') }}</span>
                    <span class="block font-bold truncate group-hover:text-brand-600 transition">{{ $resume['title'] }}</span>
                    <span class="block text-xs text-slate-400 truncate">{{ $resume['course'] }}@if ($resume['module']) · {{ $resume['module'] }}@endif</span>
                    @if (! $resume['completed'] && $resume['percent'] > 0)
                        <span class="mt-2 flex items-center gap-2">
                            <span class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden max-w-[220px]">
                                <span class="block h-full rounded-full bg-brand-grad" style="width: {{ $resume['percent'] }}%"></span>
                            </span>
                            <span class="text-xs font-semibold text-slate-500 tabular-nums">{{ $resume['percent'] }}%</span>
                        </span>
                    @endif
                </span>
                <span class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-brand-grad text-white text-sm font-semibold shrink-0">
                    <span class="hidden sm:inline">{{ $resume['completed'] ? __('Rewatch') : __('Resume') }}</span> <i class="ti ti-arrow-right"></i>
                </span>
            </a>
        @endif

        {{-- Continue learning banner --}}
        @if ($continue)
            @php $cc = $continue->course; @endphp
            <div class="relative overflow-hidden rounded-3xl bg-brand-grad text-white p-7 sm:p-8 shadow-xl shadow-brand-500/20 animate-scale-in">
                <div class="absolute -top-12 -right-10 w-56 h-56 rounded-full bg-white/10 animate-float"></div>
                <div class="absolute bottom-0 right-24 w-24 h-24 rounded-full bg-white/10 animate-float [animation-delay:1.6s]"></div>
                <div class="relative">
                    <p class="text-white/80 text-sm font-medium mb-1">{{ $greeting }}, {{ Str::before($user->name, ' ') }} <span class="inline-block animate__animated animate__swing animate__infinite animate__slower">👋</span></p>
                    <p class="text-white/70 text-xs uppercase tracking-widest mb-2">{{ __('Continue learning') }}</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold mb-4 max-w-xl">{{ $cc->title }}</h2>

                    <div class="flex items-center gap-3 max-w-md mb-5">
                        <div class="flex-1 h-2.5 rounded-full bg-white/25 overflow-hidden">
                            <div class="h-full rounded-full bg-white origin-left animate-grow-x" style="width: {{ $continue->progress }}%"></div>
                        </div>
                        <span class="text-sm font-bold tabular-nums">{{ $continue->progress }}%</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('student.portal.courses.show', $continue->course_id) }}"
                           data-anim-hover="pulse"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white text-brand-600 font-semibold shadow-sm hover:bg-white/90 transition">
                            <i class="ti ti-player-play"></i>{{ $continue->progress > 0 ? __('Resume course') : __('Start course') }}
                        </a>
                        @if ($continueLesson)
                            {{-- Direct deep-link into the content viewer (content-vue). --}}
                            <a href="{{ $continueLesson }}"
                               data-anim-hover="pulse"
                               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white/15 text-white font-semibold ring-1 ring-white/40 hover:bg-white/25 transition">
                                <i class="ti ti-player-track-next"></i>{{ __('Open content viewer') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="relative overflow-hidden rounded-3xl bg-brand-grad text-white p-8 shadow-xl shadow-brand-500/20 animate-scale-in">
                <div class="absolute -top-12 -right-10 w-56 h-56 rounded-full bg-white/10 animate-float"></div>
                <div class="relative">
                    <h2 class="text-2xl sm:text-3xl font-extrabold mb-2">{{ $greeting }}, {{ Str::before($user->name, ' ') }} <span class="inline-block animate__animated animate__swing animate__infinite animate__slower">👋</span></h2>
                    <p class="text-white/85">{{ __('You have no active courses yet. They will appear here once you are enrolled.') }}</p>
                </div>
            </div>
        @endif

        {{-- Quick stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @php
                $tiles = [
                    ['ti-book',         'bg-brand-50 text-brand-600',     $activeCount,        __('Active Courses')],
                    ['ti-chart-line',   'bg-sky-50 text-sky-600',         $avgProgress.'%',    __('Avg. Progress')],
                    ['ti-trophy',       'bg-amber-50 text-amber-600',     $completed,          __('Completed')],
                    ['ti-stack',        'bg-pink-50 text-pink-600',       $totalModules,       __('Total Modules')],
                ];
            @endphp
            @foreach ($tiles as [$icon, $tone, $value, $label])
                <div class="p-5 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 animate-fade-up hover:-translate-y-1 transition-transform"
                     style="animation-delay: {{ $loop->index * 80 }}ms">
                    <span class="grid place-items-center w-11 h-11 rounded-xl text-xl mb-3 {{ $tone }}">
                        <i class="ti {{ $icon }}"></i>
                    </span>
                    <p class="text-2xl font-extrabold leading-none">{{ $value }}</p>
                    <p class="text-xs text-slate-500 mt-1.5">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        {{-- ═══════════════ Watch activity — daily video time, last 30 days ═══
             A d3 column chart drawn from $watchSeries (seconds per day). d3 v7 is
             already on the page as window.d3 (vendored under
             public/assets/plugins/markmap/), so this adds no dependency and no
             build step. Init lives in the @push('after-scripts') block at the
             bottom of this file — see the note there about load order. --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up"
             style="animation-delay: 320ms">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold">{{ __('Watch activity') }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __('Video time over the last :days days', ['days' => $watchWindowDays]) }}
                    </p>
                </div>
                <i class="ti ti-chart-bar text-slate-300 text-xl shrink-0"></i>
            </div>

            @if ($watchTotalSeconds > 0)
                {{-- Summary figures. Values lead, labels follow; all three derive
                     from $watchDaily so they always agree with the bars. --}}
                <div class="flex flex-wrap items-baseline gap-x-8 gap-y-2 mt-4">
                    <div>
                        <p class="text-2xl font-extrabold leading-none">{{ $watchFmt($watchTotalSeconds) }}</p>
                        <p class="text-xs text-slate-500 mt-1">{{ __('Total watched') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold leading-none">{{ $watchActiveDays }}</p>
                        <p class="text-xs text-slate-500 mt-1">{{ __('Active days') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold leading-none">{{ $watchFmt($watchBestSeconds) }}</p>
                        <p class="text-xs text-slate-500 mt-1">{{ __('Best day') }}</p>
                    </div>
                </div>

                {{-- Initial state as JSON (HEX flags prevent a </script> breakout),
                     mirroring the Vue-island convention used elsewhere on this page. --}}
                <script type="application/json" id="watch-activity-data">
                    @json($watchSeries, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
                </script>

                <div id="watch-activity-chart" class="relative mt-4">
                    <svg class="w-full block" role="img"
                         aria-label="{{ __('Daily video watch time for the last :days days. Total :total across :days_active active days.', [
                            'days' => $watchWindowDays,
                            'total' => $watchFmt($watchTotalSeconds),
                            'days_active' => $watchActiveDays,
                         ]) }}"></svg>
                    <div id="watch-activity-tip"
                         class="pointer-events-none absolute z-10 hidden rounded-xl bg-slate-900 text-white
                                px-3 py-2 text-xs shadow-lg whitespace-nowrap"></div>
                </div>

                {{-- Table view: keeps every value reachable without hovering, and
                     gives keyboard and screen-reader users the full series. --}}
                <details class="mt-3 group">
                    <summary class="text-xs text-slate-500 hover:text-brand-600 cursor-pointer select-none
                                    marker:text-slate-300">
                        {{ __('View as table') }}
                    </summary>
                    <div class="mt-2 max-h-56 overflow-y-auto rounded-xl border border-slate-100">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-slate-50 text-slate-500">
                                <tr>
                                    <th scope="col" class="text-left font-semibold px-3 py-2">{{ __('Date') }}</th>
                                    <th scope="col" class="text-right font-semibold px-3 py-2">{{ __('Watch time') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_reverse($watchSeries) as $row)
                                    <tr class="border-t border-slate-100">
                                        <td class="px-3 py-1.5 text-slate-600">
                                            {{ \Illuminate\Support\Carbon::parse($row['d'])->format('D, d M Y') }}
                                        </td>
                                        <td class="px-3 py-1.5 text-right tabular-nums {{ $row['s'] > 0 ? 'font-semibold' : 'text-slate-400' }}">
                                            {{ $watchFmt($row['s']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @else
                <div class="text-center py-10 text-slate-400">
                    <i class="ti ti-player-play text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No video watched in the last :days days', ['days' => $watchWindowDays]) }}</p>
                    <p class="text-xs mt-1">{{ __('Your daily watch time will appear here once you start a lesson.') }}</p>
                </div>
            @endif
        </div>

        {{-- In-progress courses with rings --}}
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold">{{ __('My Courses') }}</h3>
                @if ($enrollments->isNotEmpty() && Route::has('student.portal.courses.index'))
                    <a href="{{ route('student.portal.courses.index') }}"
                       class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700">
                        {{ __('View all') }} <i class="ti ti-arrow-right"></i>
                    </a>
                @endif
            </div>

            @if ($enrollments->isEmpty())
                <div class="rounded-3xl bg-white border border-slate-100 shadow-sm py-14 text-center">
                    <i class="ti ti-book text-5xl text-slate-300"></i>
                    <h5 class="mt-3 font-semibold text-lg">{{ __('No active courses yet') }}</h5>
                    <p class="text-slate-500">{{ __('Once you are enrolled, your courses will appear here.') }}</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($enrollments as $enrollment)
                        @php
                            $course = $enrollment->course;
                            $p = $enrollment->progress;
                            // SVG ring geometry (r=20 → circumference ≈ 125.66)
                            $circ = 125.66;
                            $dash = $circ - ($circ * $p / 100);
                        @endphp
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                           class="group flex items-center gap-4 p-4 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40
                                  hover:border-brand-100 hover:shadow-md hover:-translate-y-0.5 transition animate-fade-up"
                           style="animation-delay: {{ $loop->index * 70 }}ms">
                            {{-- Cover / icon — keeps the image's natural aspect ratio (fixed height, auto width) --}}
                            @if ($course->thumbnail_small_url)
                                <img src="{{ asset($course->thumbnail_small_url) }}" alt=""
                                     class="h-16 w-auto max-w-28 rounded-xl object-contain bg-slate-50 shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-xl bg-brand-grad grid place-items-center text-white text-2xl shrink-0">
                                    <i class="ti ti-book"></i>
                                </div>
                            @endif
                            {{-- Title + meta --}}
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold truncate group-hover:text-brand-600 transition">{{ $course->title }}</h4>
                                <p class="text-xs text-slate-400 mt-0.5 flex flex-wrap gap-x-3 gap-y-1">
                                    <span class="inline-flex items-center gap-1"><i class="ti ti-clock"></i>{{ $course->duration_weeks }} {{ __('weeks') }}</span>
                                    @if ($enrollment->expires_at)
                                        <span class="inline-flex items-center gap-1"><i class="ti ti-calendar"></i>{{ __('Expires') }} {{ $enrollment->expires_at->format('d M') }}</span>
                                    @endif
                                </p>
                                <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden max-w-xs">
                                    <div class="h-full rounded-full bg-brand-grad origin-left animate-grow-x" style="width: {{ $p }}%"></div>
                                </div>
                                {{-- Video watch progress: how much of the video content has
                                     actually been watched (Σ watched / Σ duration), plus wall-clock
                                     watch time. Only shown when the course has video lessons. --}}
                                @if ($enrollment->watch['total'] > 0)
                                    <p class="text-xs text-slate-400 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span class="inline-flex items-center gap-1">
                                            <i class="ti ti-player-play"></i>{{ $enrollment->watch['percent'] }}% {{ __('watched') }}
                                        </span>
                                        <span class="inline-flex items-center gap-1">
                                            <i class="ti ti-circle-check"></i>{{ $enrollment->watch['completed'] }} / {{ $enrollment->watch['total'] }} {{ __('videos') }}
                                        </span>
                                        @if ($enrollment->watch['watchTime'] > 0)
                                            <span class="inline-flex items-center gap-1">
                                                <i class="ti ti-clock"></i>{{ \Modules\Course\Models\ContentView::secondsForHumans($enrollment->watch['watchTime']) }}
                                            </span>
                                        @endif
                                    </p>
                                @endif
                            </div>
                            {{-- Progress ring --}}
                            <div class="relative w-14 h-14 shrink-0">
                                <svg class="w-14 h-14 -rotate-90" viewBox="0 0 48 48">
                                    <circle cx="24" cy="24" r="20" fill="none" stroke="#eef0f6" stroke-width="5"/>
                                    <circle cx="24" cy="24" r="20" fill="none" stroke="#6d5efc" stroke-width="5"
                                            stroke-linecap="round" stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $dash }}"
                                            class="animate-ring" style="--ring-c: {{ $circ }}"/>
                                </svg>
                                <span class="absolute inset-0 grid place-items-center text-xs font-bold text-ink">{{ $p }}%</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ═══════════════ COURSE MODULES — one card per course ═══════════════
         Pulled out of the main column into its own grid child so it can be
         reordered independently: on mobile/tablet it drops to the very end
         (order-last, below the right rail); on desktop it stays in cols 1-2 /
         row 2 — directly under the main column, exactly as before. --}}
    <div class="order-last xl:order-none xl:col-start-1 xl:col-span-2 xl:row-start-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold">{{ __('Course Modules') }}</h3>
                <span class="text-xs text-slate-400">{{ __(':n modules', ['n' => $totalModules]) }}</span>
            </div>

            @forelse ($enrollments as $enrollment)
                @php $course = $enrollment->course; @endphp
                {{-- Separate modules card for each enrolled course --}}
                <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 overflow-hidden mb-5 last:mb-0 animate-fade-up"
                     style="animation-delay: {{ $loop->index * 90 }}ms">
                    {{-- Card header: course title + module count --}}
                    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100">
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                           class="flex items-center gap-3 min-w-0 group">
                            <span class="grid place-items-center w-10 h-10 rounded-xl bg-brand-grad text-white text-lg shrink-0">
                                <i class="ti ti-book"></i>
                            </span>
                            <span class="font-bold truncate group-hover:text-brand-600 transition">{{ $course->title }}</span>
                        </a>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 shrink-0">
                            {{ __(':n modules', ['n' => $course->modules->count()]) }}
                        </span>
                    </div>

                    {{-- Modules table for this course --}}
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                                    <th class="px-5 py-3 font-semibold text-center w-10">#</th>
                                    <th class="px-5 py-3 font-semibold">{{ __('Module') }}</th>
                                    <th class="px-5 py-3 font-semibold hidden sm:table-cell">{{ __('Kind') }}</th>
                                    <th class="px-5 py-3 font-semibold">{{ __('Summary') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($course->modules as $module)
                                    @php [$kindLabel, $kindTone] = $kindMeta($module->kind); @endphp
                                    <tr class="border-b border-slate-50 last:border-0 hover:bg-slate-50/60 transition">
                                        <td class="px-5 py-3 align-top text-center text-slate-400 tabular-nums">{{ $module->position }}</td>
                                        <td class="px-5 py-3 align-top font-semibold">{{ $module->title }}</td>
                                        <td class="px-5 py-3 align-top hidden sm:table-cell">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $kindTone }}">{{ $kindLabel }}</span>
                                        </td>
                                        <td class="px-5 py-3 align-top text-slate-500 max-w-xs">{{ Str::limit($module->summary, 90) ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                                            <i class="ti ti-list text-2xl"></i>
                                            <p class="text-sm mt-1">{{ __('No modules in this course yet') }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 py-12 text-center text-slate-400">
                    <i class="ti ti-list text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No course modules yet') }}</p>
                </div>
            @endforelse
        </div>

    {{-- ═══════════════════ RIGHT RAIL ═══════════════════
         Desktop: col 3, spanning both rows.  Mobile/tablet: order-2, so it
         sits between the main column and the moved Course Modules section. --}}
    <div class="order-2 xl:order-none xl:col-start-3 xl:row-start-1 xl:row-span-2 space-y-6">

        {{-- Profile card --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 text-center animate-fade-up" style="animation-delay: 120ms">
            <img src="{{ $user && $user->avatar ? asset($user->avatar) : asset('img/default-avatar.jpg') }}"
                 alt="{{ $user->name }}" class="w-20 h-20 rounded-2xl object-cover mx-auto mb-3 ring-4 ring-brand-50">
            <h4 class="font-bold">{{ $user->name }}</h4>
            <p class="text-xs text-slate-400 mb-4">{{ $user->email }}</p>
            <div class="grid grid-cols-2 gap-3 text-left">
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-[11px] text-slate-400 uppercase tracking-wide">{{ __('Enroll No.') }}</p>
                    <p class="font-semibold text-sm truncate">{{ $user->enrollment_number ?? '—' }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-[11px] text-slate-400 uppercase tracking-wide">{{ __('Status') }}</p>
                    <p class="font-semibold text-sm">
                        <span class="inline-flex items-center gap-1 {{ $user->status === 1 ? 'text-emerald-600' : 'text-rose-600' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $user->status === 1 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            {{ $user->status === 1 ? __('Active') : __('Inactive') }}
                        </span>
                    </p>
                </div>
            </div>

            {{-- Opens the "Complete your profile" Vue modal on demand (it also
                 auto-shows once per session). Both are gated on $missingDetails,
                 so this button and the modal appear/disappear together. --}}
            @if (! empty($missingDetails))
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('lms:open-profile-modal'))"
                        class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-brand-grad text-white font-semibold text-sm shadow-lg shadow-brand-500/25 hover:opacity-90 transition">
                    <i class="ti ti-user-edit"></i>{{ __('Complete your profile') }}
                    <span class="grid place-items-center min-w-5 h-5 px-1.5 rounded-full bg-white/25 text-xs font-bold tabular-nums">{{ count($missingDetails) }}</span>
                </button>
            @endif
        </div>

        {{-- Learning streak + weekly watch goal (from per-play watch sessions). --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 160ms">
            <div class="flex items-center gap-4">
                <div class="grid place-items-center w-16 h-16 rounded-2xl bg-gradient-to-br from-amber-100 to-orange-100 text-3xl shrink-0 {{ $streak > 0 ? 'animate__animated animate__pulse animate__infinite animate__slow' : 'grayscale opacity-70' }}">
                    🔥
                </div>
                <div class="min-w-0">
                    <p class="text-2xl font-extrabold leading-none">{{ $streak }} {{ trans_choice('day|days', $streak) }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $streak > 0 ? __('Learning streak — keep it going!') : __('Watch a lesson to start a streak') }}</p>
                </div>
            </div>
            <div class="mt-5">
                <div class="flex items-center justify-between text-sm mb-1.5">
                    <span class="text-slate-500">{{ __('This week') }}</span>
                    <span class="font-semibold tabular-nums">{{ $weekMinutes }} / {{ $weeklyGoalMinutes }} {{ __('min') }}</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-brand-grad origin-left animate-grow-x" style="width: {{ $weeklyPct }}%"></div>
                </div>
                @if ($weeklyPct >= 100)
                    <p class="text-xs text-emerald-600 font-semibold mt-2 flex items-center gap-1"><i class="ti ti-circle-check"></i>{{ __('Weekly goal reached!') }}</p>
                @endif
            </div>
        </div>

        {{-- Overall progress donut --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 200ms">
            <h4 class="font-bold mb-4">{{ __('Overall Progress') }}</h4>
            <div class="flex items-center gap-5">
                @php $ocirc = 219.9; $odash = $ocirc - ($ocirc * $avgProgress / 100); @endphp
                <div class="relative w-24 h-24 shrink-0">
                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 80 80">
                        <circle cx="40" cy="40" r="35" fill="none" stroke="#eef0f6" stroke-width="8"/>
                        <circle cx="40" cy="40" r="35" fill="none" stroke="url(#g)" stroke-width="8"
                                stroke-linecap="round" stroke-dasharray="{{ $ocirc }}" stroke-dashoffset="{{ $odash }}"
                                class="animate-ring" style="--ring-c: {{ $ocirc }}"/>
                        <defs>
                            <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#6d5efc"/><stop offset="100%" stop-color="#ff6b9d"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <span class="absolute inset-0 grid place-items-center text-xl font-extrabold">{{ $avgProgress }}%</span>
                </div>
                <div class="space-y-2 text-sm flex-1">
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('Enrolled') }}</span><span class="font-semibold">{{ $activeCount }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('Completed') }}</span><span class="font-semibold">{{ $completed }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('In progress') }}</span><span class="font-semibold">{{ $activeCount - $completed }}</span></div>
                </div>
            </div>

            {{-- Video watch summary: total wall-clock watch time + videos watched
                 across all courses. Only shown when there are video lessons. --}}
            @if ($totalVideos > 0)
                <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-[11px] text-slate-400 uppercase tracking-wide flex items-center gap-1">
                            <i class="ti ti-clock"></i>{{ __('Watch time') }}
                        </p>
                        <p class="font-bold text-sm mt-0.5">{{ \Modules\Course\Models\ContentView::secondsForHumans($totalWatchTime) }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <p class="text-[11px] text-slate-400 uppercase tracking-wide flex items-center gap-1">
                            <i class="ti ti-player-play"></i>{{ __('Videos watched') }}
                        </p>
                        <p class="font-bold text-sm mt-0.5">{{ $videosWatched }} / {{ $totalVideos }}</p>
                    </div>
                </div>
            @endif
        </div>

        {{-- Course Mind Map preview — compact markmap of the "continue" course,
             links to the full-screen map (student.portal.courses.mindmap). --}}
        @if ($mindmapTree && $mindmapCourse)
            <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 240ms">
                <div class="flex items-center justify-between mb-1">
                    <h4 class="font-bold flex items-center gap-2">
                        <i class="ti ti-sitemap text-brand-600"></i>{{ __('course::text.course_mindmap') }}
                    </h4>
                    <a href="{{ route('student.portal.courses.mindmap', $mindmapCourse->id) }}"
                       class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">
                        {{ __('View all') }} <i class="ti ti-arrow-right"></i>
                    </a>
                </div>
                <p class="text-xs text-slate-400 mb-3 truncate">{{ $mindmapCourse->title }}</p>
                <a href="{{ route('student.portal.courses.mindmap', $mindmapCourse->id) }}"
                   title="{{ __('course::text.course_mindmap') }}"
                   class="block rounded-2xl overflow-hidden border border-slate-100 bg-slate-50/40 hover:border-brand-100 transition">
                    <div id="dash-mindmap-wrap" style="height: 220px;">
                        <svg id="dash-mindmap-svg" style="width:100%; height:100%; display:block;"></svg>
                    </div>
                </a>
            </div>
        @endif

        {{-- Upcoming deadlines --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 280ms">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold">{{ __('Upcoming') }}</h4>
                <i class="ti ti-calendar-event text-slate-300 text-xl"></i>
            </div>
            @forelse ($deadlines as $d)
                @php $days = (int) ceil(now()->diffInDays($d->expires_at, false)); @endphp
                <div class="flex items-center gap-3 py-2.5 {{ ! $loop->last ? 'border-b border-slate-100' : '' }}">
                    <div class="grid place-items-center w-10 h-10 rounded-xl shrink-0
                                {{ $days <= 7 ? 'bg-rose-50 text-rose-600' : 'bg-brand-50 text-brand-600' }}">
                        <i class="ti ti-alarm"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold truncate">{{ $d->course->title }}</p>
                        <p class="text-xs text-slate-400">{{ __('Access ends') }} {{ $d->expires_at->format('d M Y') }}</p>
                    </div>
                    <span class="text-xs font-semibold px-2 py-1 rounded-full {{ $days <= 7 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }}">
                        {{ $days }}{{ __('d') }}
                    </span>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400">
                    <i class="ti ti-calendar text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No upcoming deadlines') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- "Complete your profile" prompt — dismissible modal shown while any required
     personal / education / contact detail is still blank. The modal itself is a
     Vue SFC (resources/js/portal/complete-profile/CompleteProfileModal.vue),
     bundled by Vite and loaded via @vite() below — so a change there needs
     `npm run build` (or `npm run dev`). This block only builds the JSON payload
     the app boots from: the still-blank fields grouped into sections, every
     label translated server-side, plus the endpoint URLs + CSRF token. --}}
@if (! empty($missingDetails))
@php
    $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    // field key => [label, input type, options?]. Drives how each field renders.
    $defs = [
        'mobile'                 => [__('Mobile'), 'tel'],
        'gender'                 => [__('Gender'), 'select', ['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')]],
        'date_of_birth'          => [__('Date of Birth'), 'date'],
        'address'                => [__('Address'), 'textarea'],
        'preferred_language'     => [__('Preferred Language'), 'select', \Modules\Student\Models\Student::LANGUAGES],
        'school_qualification'   => [__('School Qualification'), 'text'],
        'school_board'           => [__('School Board'), 'text'],
        'school_year_of_passing' => [__('School Year of Passing'), 'number'],
        'qualification'          => [__('Higher Qualification'), 'text'],
        'institution'            => [__('Institution'), 'text'],
        'alternate_mobile'       => [__('Alternate Mobile'), 'tel'],
        'personal_email'         => [__('Personal Email'), 'email'],
        'blood_group'            => [__('Blood Group'), 'select', array_combine($bloodGroups, $bloodGroups)],
        'permanent_address'      => [__('Permanent Address'), 'textarea'],
    ];

    // Section label => ordered field keys. A section renders only when it has a
    // missing field; within it, only the missing fields show.
    $sectionDefs = [
        __('Personal & Contact') => ['mobile', 'gender', 'date_of_birth', 'address', 'preferred_language'],
        __('Education')          => ['school_qualification', 'school_board', 'school_year_of_passing', 'qualification', 'institution'],
        __('Additional Details') => ['alternate_mobile', 'personal_email', 'blood_group', 'permanent_address'],
    ];

    $profileFields = \Modules\Student\Models\Student::REQUIRED_DETAIL_FIELDS['profile'];
    $missingSet    = array_flip($missingDetails);

    // Current value for a field — profile-side keys read through the relation.
    $valueFor = function ($field) use ($user, $profileFields) {
        if (in_array($field, $profileFields, true)) {
            return $user->profile?->{$field};
        }
        if ($field === 'date_of_birth') {
            return $user->date_of_birth?->format('Y-m-d');
        }
        return $user->{$field};
    };

    // Build only the still-missing fields, grouped into their sections, with
    // labels/options resolved server-side (Vue island pattern).
    $profileSections = [];
    foreach ($sectionDefs as $sectionLabel => $fields) {
        $sectionFields = [];
        foreach ($fields as $field) {
            if (! isset($missingSet[$field])) {
                continue;
            }
            [$label, $type, $options] = array_pad($defs[$field], 3, null);
            $descriptor = [
                'key'   => $field,
                'label' => $label,
                'type'  => $type,
                'wide'  => $type === 'textarea',
                'value' => (string) ($valueFor($field) ?? ''),
            ];
            if ($type === 'select') {
                $descriptor['options'] = collect($options)
                    ->map(fn ($optLabel, $optVal) => ['value' => (string) $optVal, 'label' => $optLabel])
                    ->values()
                    ->all();
            }
            if ($field === 'school_year_of_passing') {
                $descriptor['min'] = 1970;
                $descriptor['max'] = (int) date('Y');
            }
            if ($type === 'date') {
                $descriptor['max'] = now()->subDay()->format('Y-m-d');
            }
            $sectionFields[] = $descriptor;
        }
        if (! empty($sectionFields)) {
            $profileSections[] = ['label' => $sectionLabel, 'fields' => $sectionFields];
        }
    }

    $completeProfilePayload = [
        'userId'     => $user->id,
        'name'       => $user->name,
        'updateUrl'  => route('student.profile.update'),
        'profileUrl' => route('student.profile.edit'),
        'csrf'       => csrf_token(),
        'sections'   => $profileSections,
        'labels'     => [
            'title'       => __('Complete your profile'),
            'subtitle'    => __('A few required details are missing. Please fill them in to keep your records up to date.'),
            'select'      => __('Select'),
            'later'       => __('Later'),
            'save'        => __('Save details'),
            'saving'      => __('Saving…'),
            'openProfile' => __('Open full profile'),
            'remindLater' => __('Remind me later'),
            'error'       => __('Something went wrong. Please try again.'),
        ],
    ];
@endphp

{{-- Vue mount point. x-ignore keeps Alpine (the layout shell) out of the
     Vue-owned subtree; the initial state is embedded as JSON (HEX flags prevent
     a </script> breakout) and read by the app on boot. --}}
<div id="complete-profile-app" x-ignore>
    <script type="application/json" id="complete-profile-data">
        @json($completeProfilePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
    </script>
</div>

@push('after-scripts')
    {{-- "Complete your profile" modal — SFC bundle built by Vite. Requires
         `npm run build` (or `npm run dev`); entry registered in vite.config.js. --}}
    @vite('resources/js/portal/complete-profile/main.js')
@endpush
@endif

@endsection

@if ($mindmapTree ?? null)
@push('after-styles')
<style>
    /* Dark node text for the mind-map preview on the light dashboard card. */
    #dash-mindmap-svg text { fill: #2c2b3f; }
    #dash-mindmap-svg a { color: #E75524; }
    #dash-mindmap-wrap { cursor: pointer; }
</style>
@endpush

@push('after-scripts')
<script>
    // markmap-view (window.markmap) + d3 are loaded by the portal layout AFTER
    // this stack, so defer init until the window has fully loaded.
    window.addEventListener('load', function () {
        var svg = document.getElementById('dash-mindmap-svg');
        if (!svg || !window.markmap || !window.markmap.Markmap) { return; }

        var tree = @json($mindmapTree);
        var mm = window.markmap.Markmap.create(svg, {
            autoFit: true,
            duration: 0,
            zoom: false,             // static preview — the whole card is the link
            pan: false,
            spacingVertical: 6,
            spacingHorizontal: 68,
            paddingX: 12,
            fitRatio: 0.92,
            initialExpandLevel: 1,   // course → modules (compact + legible)
        }, tree);

        var refit = function () { setTimeout(function () { mm.fit(); }, 70); };
        refit();
        window.addEventListener('resize', refit);
    });
</script>
@endpush
@endif

@if ($watchTotalSeconds > 0)
@push('after-scripts')
<script>
    // Watch-activity column chart. d3 v7 (window.d3) is vendored under
    // public/assets/plugins/markmap/ and loaded by the portal layout AFTER this
    // stack — the same constraint the markmap block above documents — so init
    // waits on window load, not DOMContentLoaded.
    window.addEventListener('load', function () {
        var host   = document.getElementById('watch-activity-chart');
        var dataEl = document.getElementById('watch-activity-data');
        var tip    = document.getElementById('watch-activity-tip');
        if (!host || !dataEl || !tip || !window.d3) { return; }

        var d3 = window.d3;
        var series;
        try {
            series = JSON.parse(dataEl.textContent);
        } catch (e) {
            console.error('[watch-activity] failed to parse payload', e);
            return;
        }
        if (!Array.isArray(series) || !series.length) { return; }

        // One series, so one colour and no legend — the card title says what is
        // plotted. #6D5EFC was validated against this card's white surface
        // (lightness band, chroma floor and 3:1 contrast all pass) and is the
        // same purple as the dashboard's decorative gradient. Text never wears
        // it: every label stays on a slate ink token.
        var SERIES  = '#6D5EFC';
        var HOVER   = '#8B7DFD';
        var GRID    = '#eef2f7';
        var BASE    = '#e2e8f0';
        var MUTED   = '#94a3b8';
        var BAR_MAX = 24;  // cap the mark; never fill the whole band
        var GAP     = 2;   // surface gap separating adjacent bars

        function fmt(sec) {
            if (!sec) { return '0 min'; }
            var mins = Math.round(sec / 60);
            if (mins < 60) { return mins + ' min'; }
            var h = Math.floor(mins / 60);
            var r = mins % 60;
            return r ? h + 'h ' + r + 'm' : h + 'h';
        }
        function fmtAxis(sec) {
            var mins = Math.round(sec / 60);
            return mins >= 60 ? Math.round(mins / 60) + 'h' : mins + 'm';
        }
        function dayLabel(iso, opts) {
            return new Date(iso + 'T00:00:00').toLocaleDateString(undefined, opts);
        }

        // Square at the baseline, 4px rounded at the data end.
        function barPath(x, y, w, h, r) {
            r = Math.min(r, w / 2, h);
            return 'M' + x + ',' + (y + h) +
                   'V' + (y + r) +
                   'Q' + x + ',' + y + ' ' + (x + r) + ',' + y +
                   'H' + (x + w - r) +
                   'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) +
                   'V' + (y + h) + 'Z';
        }

        var svg = d3.select(host).select('svg');
        var lastWidth = 0;

        function render() {
            var W = host.clientWidth;
            // Only width matters; guarding on it also stops the ResizeObserver
            // from re-entering when the render resizes the SVG.
            if (!W || W === lastWidth) { return; }
            lastWidth = W;

            var H = 190;
            var pad = { top: 14, right: 2, bottom: 24, left: 36 };
            var iw = Math.max(0, W - pad.left - pad.right);
            var ih = H - pad.top - pad.bottom;

            svg.attr('viewBox', '0 0 ' + W + ' ' + H).attr('height', H);
            svg.selectAll('*').remove();
            var g = svg.append('g').attr('transform', 'translate(' + pad.left + ',' + pad.top + ')');

            var x = d3.scaleBand()
                .domain(series.map(function (d) { return d.d; }))
                .range([0, iw]);
            var peak = d3.max(series, function (d) { return d.s; }) || 60;
            var y = d3.scaleLinear().domain([0, peak]).nice(3).range([ih, 0]);
            var ticks = y.ticks(3);

            // Gridlines: hairline, solid, recessive.
            g.append('g').selectAll('line').data(ticks).join('line')
                .attr('x1', 0).attr('x2', iw)
                .attr('y1', function (d) { return y(d); })
                .attr('y2', function (d) { return y(d); })
                .attr('stroke', GRID).attr('stroke-width', 1);

            g.append('g').selectAll('text').data(ticks).join('text')
                .attr('x', -8).attr('y', function (d) { return y(d); })
                .attr('dy', '0.32em').attr('text-anchor', 'end')
                .attr('font-size', 10).attr('fill', MUTED)
                .style('font-variant-numeric', 'tabular-nums')
                .text(function (d) { return d === 0 ? '0' : fmtAxis(d); });

            var bw  = Math.min(BAR_MAX, Math.max(2, x.bandwidth() - GAP));
            var off = (x.bandwidth() - bw) / 2;

            // Zero days draw no mark — the gap is the message — but they keep a
            // hit target below, so hovering one still reports "0 min".
            g.append('g').selectAll('path')
                .data(series.filter(function (d) { return d.s > 0; }))
                .join('path')
                .attr('class', 'wa-bar')
                .attr('d', function (d) { return barPath(x(d.d) + off, y(d.s), bw, ih - y(d.s), 4); })
                .attr('fill', SERIES);

            // Label a few dates, never all 30.
            var step = Math.max(1, Math.floor(series.length / 4));
            g.append('g').selectAll('text')
                .data(series.filter(function (d, i) { return i % step === 0 || i === series.length - 1; }))
                .join('text')
                .attr('x', function (d) { return x(d.d) + x.bandwidth() / 2; })
                .attr('y', ih + 16).attr('text-anchor', 'middle')
                .attr('font-size', 10).attr('fill', MUTED)
                .text(function (d) { return dayLabel(d.d, { day: 'numeric', month: 'short' }); });

            g.append('line')
                .attr('x1', 0).attr('x2', iw).attr('y1', ih).attr('y2', ih)
                .attr('stroke', BASE).attr('stroke-width', 1);

            // Hit target is the full column, wider than the mark it serves.
            g.append('g').selectAll('rect').data(series).join('rect')
                .attr('x', function (d) { return x(d.d); }).attr('y', 0)
                .attr('width', x.bandwidth()).attr('height', ih)
                .attr('fill', 'transparent')
                .on('pointerenter pointermove', function (event, d) { show(d); })
                .on('pointerleave', hide);

            function show(d) {
                g.selectAll('.wa-bar').attr('fill', function (b) {
                    return b.d === d.d ? HOVER : SERIES;
                });

                // Built as text nodes, never innerHTML. Inline styles rather than
                // utility classes: the Tailwind Play CDN generates from markup it
                // has scanned, and these nodes are created after that pass.
                tip.textContent = '';
                var value = document.createElement('div');
                value.style.fontWeight = '600';
                value.textContent = fmt(d.s);
                var label = document.createElement('div');
                label.style.color = '#cbd5e1';
                label.style.marginTop = '1px';
                label.textContent = dayLabel(d.d, { weekday: 'short', day: 'numeric', month: 'short' });
                tip.appendChild(value);
                tip.appendChild(label);
                tip.classList.remove('hidden');

                var centre = pad.left + x(d.d) + x.bandwidth() / 2;
                var tw = tip.offsetWidth;
                tip.style.left = Math.max(0, Math.min(W - tw, centre - tw / 2)) + 'px';
                tip.style.top  = Math.max(0, pad.top + y(d.s) - tip.offsetHeight - 8) + 'px';
            }

            function hide() {
                tip.classList.add('hidden');
                g.selectAll('.wa-bar').attr('fill', SERIES);
            }
        }

        render();

        if (window.ResizeObserver) {
            new ResizeObserver(render).observe(host);
        } else {
            window.addEventListener('resize', render);
        }
    });
</script>
@endpush
@endif

{{-- ── KPI row charts: the watch sparkline and the progress meter. ── --}}
@push('after-styles')
<style>
    /* Tooltip used by the chart kit. */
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
    // the same constraint the mind-map block above documents.
    window.addEventListener('load', function () {
        var el = document.getElementById('dash-kpi-data');
        if (!el || !window.LmsCharts) { return; }

        var data;
        try {
            data = JSON.parse(el.textContent);
        } catch (e) {
            console.error('[dashboard] failed to parse KPI payload', e);
            return;
        }

        LmsCharts.spark('#spark-watch', data.spark);
        LmsCharts.meter('#meter-progress', data.progress, { max: 100 });
    });
</script>
@endpush
