@extends('student::portal.layouts.app')

@section('title', __('Course Completion Report'))

{{--
 Student-facing Course Completion Report (student.portal.reports.course-completion).
 Self-scoped overview of the logged-in student's video-watch progress across all
 their enrolled courses. Each card links to a per-course lesson breakdown.
--}}

@php
    // Roll-up across all enrolments for the summary tiles.
    $courseCount   = $enrollments->count();
    $completedPct  = $courseCount ? (int) round($enrollments->avg('progress_percent')) : 0;
    $videosDone    = (int) $enrollments->sum(fn ($e) => $e->video_stats['completed']);
    $videosTotal   = (int) $enrollments->sum(fn ($e) => $e->video_stats['total']);
    $watchSeconds  = (int) $enrollments->sum(fn ($e) => $e->video_stats['watchTime']);
@endphp

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.dashboard') }}">{{ __('Dashboard') }}</a>
        <span class="sep">/</span>
        <span>{{ __('Course Completion Report') }}</span>
    </div>

    <div class="lms-page-head">
        <h1>{{ __('Course Completion Report') }}</h1>
    </div>

    @if ($courseCount)
        {{-- Summary tiles --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @php
                $tiles = [
                    ['ti-book',        'bg-brand-50 text-brand-600', $courseCount,        __('Courses')],
                    ['ti-chart-line',  'bg-sky-50 text-sky-600',     $completedPct.'%',   __('Avg. Completion')],
                    ['ti-player-play', 'bg-pink-50 text-pink-600',   $videosDone.' / '.$videosTotal, __('Videos Watched')],
                    ['ti-clock',       'bg-amber-50 text-amber-600', \Modules\Course\Models\ContentView::secondsForHumans($watchSeconds), __('Watch Time')],
                ];
            @endphp
            @foreach ($tiles as [$icon, $tone, $value, $label])
                <div class="p-5 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 animate-fade-up"
                     style="animation-delay: {{ $loop->index * 70 }}ms">
                    <span class="grid place-items-center w-11 h-11 rounded-xl text-xl mb-3 {{ $tone }}">
                        <i class="ti {{ $icon }}"></i>
                    </span>
                    <p class="text-xl font-extrabold leading-none">{{ $value }}</p>
                    <p class="text-xs text-slate-500 mt-1.5">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        {{-- Per-course completion cards --}}
        <div class="space-y-3">
            @foreach ($enrollments as $e)
                @php
                    $p = (int) $e->progress_percent;
                    $v = $e->video_stats;
                    $statusTone = match ((int) $e->status) {
                        1 => 'bg-emerald-50 text-emerald-600',
                        3 => 'bg-brand-50 text-brand-600',
                        2 => 'bg-amber-50 text-amber-600',
                        default => 'bg-slate-100 text-slate-500',
                    };
                @endphp
                <a href="{{ route('student.portal.reports.course-completion.show', $e->id) }}"
                   class="group block p-5 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40
                          hover:border-brand-100 hover:shadow-md transition animate-fade-up"
                   style="animation-delay: {{ $loop->index * 60 }}ms">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <h3 class="font-bold min-w-0 truncate group-hover:text-brand-600 transition">
                            {{ $e->course?->title ?? '—' }}
                        </h3>
                        <span class="shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusTone }}">
                            {{ $statuses[$e->status] ?? __('Unknown') }}
                        </span>
                    </div>

                    {{-- Overall completion --}}
                    <div class="flex items-center gap-3 mb-3">
                        <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-grad" style="width: {{ $p }}%"></div>
                        </div>
                        <span class="text-sm font-bold tabular-nums text-ink">{{ $p }}%</span>
                    </div>

                    {{-- Video watch figures --}}
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                        @if ($v['total'] > 0)
                            <span class="inline-flex items-center gap-1">
                                <i class="ti ti-circle-check text-emerald-500"></i>{{ $v['completed'] }} / {{ $v['total'] }} {{ __('videos') }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <i class="ti ti-player-play"></i>{{ $v['percent'] }}% {{ __('watched') }}
                            </span>
                            @if ($v['watchTime'] > 0)
                                <span class="inline-flex items-center gap-1">
                                    <i class="ti ti-clock"></i>{{ \Modules\Course\Models\ContentView::secondsForHumans($v['watchTime']) }}
                                </span>
                            @endif
                        @else
                            <span class="italic">{{ __('No video lessons in this course.') }}</span>
                        @endif
                        <span class="ml-auto inline-flex items-center gap-1 font-semibold text-brand-600">
                            {{ __('View details') }} <i class="ti ti-arrow-right"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm py-14 text-center">
            <i class="ti ti-report-analytics text-5xl text-slate-300"></i>
            <h5 class="mt-3 font-semibold text-lg">{{ __('Nothing to report yet') }}</h5>
            <p class="text-slate-500">{{ __('Once you are enrolled and start learning, your completion report will appear here.') }}</p>
        </div>
    @endif
@endsection
