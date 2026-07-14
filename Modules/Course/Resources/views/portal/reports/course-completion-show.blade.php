@extends('student::portal.layouts.app')

@section('title', ($enrollment->course?->title ?? __('Course')) . ' — ' . __('Completion Report'))

{{--
 Per-course lesson breakdown of the student's own watch figures
 (student.portal.reports.course-completion.show). Self-scoped by the controller.
--}}

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.dashboard') }}">{{ __('Dashboard') }}</a>
        <span class="sep">/</span>
        <a href="{{ route('student.portal.reports.course-completion') }}">{{ __('Course Completion Report') }}</a>
        <span class="sep">/</span>
        <span>{{ $enrollment->course?->title ?? __('Course') }}</span>
    </div>

    <div class="lms-page-head">
        <h1>{{ $enrollment->course?->title ?? __('Course') }}</h1>
    </div>

    {{-- Summary tiles --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @php
            $tiles = [
                ['ti-chart-line',  'bg-sky-50 text-sky-600',     $progress.'%',   __('Overall Completion')],
                ['ti-circle-check','bg-emerald-50 text-emerald-600', $stats['completed'].' / '.$stats['total'], __('Videos Completed')],
                ['ti-player-play', 'bg-pink-50 text-pink-600',   $stats['percent'].'%', __('Video Watched')],
                ['ti-clock',       'bg-amber-50 text-amber-600', \Modules\Course\Models\ContentView::secondsForHumans($stats['watchTime']), __('Watch Time')],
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

    <div class="lms-section-title mb-3">
        <h3 class="text-lg font-bold">{{ __('Video Lessons') }}</h3>
    </div>

    @if ($lessons->isEmpty())
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm py-12 text-center text-slate-400">
            <i class="ti ti-player-play text-3xl"></i>
            <p class="text-sm mt-2">{{ __('This course has no video lessons to report on.') }}</p>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden md:block rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-semibold">{{ __('Lesson') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Module') }}</th>
                            <th class="px-5 py-3 font-semibold w-48">{{ __('Watched') }}</th>
                            <th class="px-5 py-3 font-semibold text-center">{{ __('Plays') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Watch Time') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lessons as $l)
                            <tr class="border-b border-slate-50 last:border-0 hover:bg-slate-50/60 transition">
                                <td class="px-5 py-3 align-top font-semibold">{{ $l['title'] }}</td>
                                <td class="px-5 py-3 align-top text-slate-500">{{ $l['module'] }}</td>
                                <td class="px-5 py-3 align-top">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden min-w-[64px]">
                                            <div class="h-full rounded-full bg-brand-grad" style="width: {{ $l['percent'] }}%"></div>
                                        </div>
                                        <span class="tabular-nums text-xs font-semibold text-ink">{{ $l['percent'] }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 align-top text-center tabular-nums">{{ $l['playCount'] }}</td>
                                <td class="px-5 py-3 align-top text-slate-500">{{ $l['watchTime'] }}</td>
                                <td class="px-5 py-3 align-top">
                                    @if ($l['completed'])
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600">
                                            <i class="ti ti-circle-check"></i>{{ __('Completed') }}
                                        </span>
                                    @elseif ($l['started'])
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-50 text-amber-600">
                                            <i class="ti ti-player-play"></i>{{ __('In progress') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500">
                                            <i class="ti ti-minus"></i>{{ __('Not started') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile cards --}}
        <div class="md:hidden space-y-3">
            @foreach ($lessons as $l)
                <div class="p-4 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div class="min-w-0">
                            <p class="font-semibold truncate">{{ $l['title'] }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ $l['module'] }}</p>
                        </div>
                        @if ($l['completed'])
                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600"><i class="ti ti-circle-check"></i>{{ __('Done') }}</span>
                        @elseif ($l['started'])
                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-600"><i class="ti ti-player-play"></i></span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500"><i class="ti ti-minus"></i></span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 mb-2">
                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-grad" style="width: {{ $l['percent'] }}%"></div>
                        </div>
                        <span class="tabular-nums text-xs font-semibold text-ink">{{ $l['percent'] }}%</span>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1"><i class="ti ti-refresh"></i>{{ $l['playCount'] }} {{ __('plays') }}</span>
                        <span class="inline-flex items-center gap-1"><i class="ti ti-clock"></i>{{ $l['watchTime'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('student.portal.reports.course-completion') }}"
           class="inline-flex items-center gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700">
            <i class="ti ti-arrow-left"></i>{{ __('Back to report') }}
        </a>
    </div>
@endsection
