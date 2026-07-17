@extends('student::portal.layouts.app')

@section('title', __('Calendar') . ' — ' . $monthLabel)

{{-- Student portal calendar (student.portal.calendar): lesson release days +
     course access-expiry deadlines on a month grid (desktop) / agenda (mobile). --}}

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.dashboard') }}">{{ __('Dashboard') }}</a>
        <span class="sep">/</span>
        <span>{{ __('Calendar') }}</span>
    </div>

    <div class="lms-page-head">
        <h1>{{ __('Calendar') }}</h1>
    </div>

    {{-- How-to note: explains what the calendar shows and how to use it. --}}
    <details class="group mb-4 rounded-2xl bg-brand-50/60 border border-brand-100 overflow-hidden">
        <summary class="flex items-center gap-2 px-4 py-3 cursor-pointer select-none font-semibold text-sm text-brand-700 list-none marker:hidden [&::-webkit-details-marker]:hidden">
            <i class="ti ti-info-circle text-base"></i>
            {{ __('How this calendar works') }}
            <i class="ti ti-chevron-down ml-auto transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="px-4 pb-4 pt-1 text-sm text-slate-600 space-y-2">
            <p>{{ __('This calendar shows two things across all your active courses:') }}</p>
            <ul class="space-y-1.5">
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full bg-brand-500 shrink-0"></span>
                    <span><strong>{{ __('Lesson release') }}</strong> — {{ __('the day a lesson unlocks. Already-released lessons appear greyed out; tap one to open it in the player.') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                    <span><strong>{{ __('Access expiry') }}</strong> — {{ __('the last day you can access that course. Finish before this date.') }}</span>
                </li>
            </ul>
            <ul class="space-y-1.5 pt-1 text-slate-500">
                <li class="flex items-start gap-2"><i class="ti ti-arrows-horizontal mt-0.5 shrink-0"></i><span>{{ __('Use the arrows to move between months; "Today" jumps back to the current month.') }}</span></li>
                <li class="flex items-start gap-2"><i class="ti ti-click mt-0.5 shrink-0"></i><span>{{ __('Tap any lesson entry to jump straight to it. Locked or upcoming lessons are shown but not yet clickable.') }}</span></li>
                <li class="flex items-start gap-2"><i class="ti ti-dots mt-0.5 shrink-0"></i><span>{{ __('A day with many items shows the first few and a "+N more" count.') }}</span></li>
                <li class="flex items-start gap-2"><i class="ti ti-device-mobile mt-0.5 shrink-0"></i><span>{{ __('On phones the month grid becomes a simple day-by-day agenda list.') }}</span></li>
            </ul>
        </div>
    </details>

    {{-- Month navigation + legend --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <a href="{{ route('student.portal.calendar', ['month' => $prevMonth]) }}"
               class="grid place-items-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-brand-600 hover:border-brand-100 transition"
               aria-label="{{ __('Previous month') }}"><i class="ti ti-chevron-left"></i></a>
            <span class="font-bold text-lg min-w-[9.5rem] text-center">{{ $monthLabel }}</span>
            <a href="{{ route('student.portal.calendar', ['month' => $nextMonth]) }}"
               class="grid place-items-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-brand-600 hover:border-brand-100 transition"
               aria-label="{{ __('Next month') }}"><i class="ti ti-chevron-right"></i></a>
            @unless ($isCurrentMonth)
                <a href="{{ route('student.portal.calendar') }}"
                   class="ml-1 px-3 h-9 inline-flex items-center rounded-lg text-sm font-semibold text-brand-600 hover:bg-brand-50 transition">{{ __('Today') }}</a>
            @endunless
        </div>
        <div class="flex items-center gap-4 text-xs text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-brand-500"></span>{{ __('Lesson release') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>{{ __('Access expiry') }}</span>
        </div>
    </div>

    {{-- ── Desktop month grid ─────────────────────────────────────────── --}}
    <div class="hidden md:block rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 overflow-hidden animate-fade-in">
        <div class="grid grid-cols-7 border-b border-slate-100 bg-slate-50/60 text-center text-xs font-semibold uppercase tracking-wide text-slate-400">
            @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $wd)
                <div class="py-2">{{ __($wd) }}</div>
            @endforeach
        </div>
        @foreach ($weeks as $week)
            <div class="grid grid-cols-7">
                @foreach ($week as $day)
                    <div class="min-h-[120px] p-2 border-b border-r border-slate-100 {{ $loop->last ? 'border-r-0' : '' }} {{ $day['inMonth'] ? '' : 'bg-slate-50/40' }}">
                        <div class="mb-1">
                            <span class="inline-grid place-items-center text-xs font-semibold {{ $day['isToday'] ? 'w-6 h-6 rounded-full bg-brand-grad text-white' : ($day['inMonth'] ? 'text-slate-600' : 'text-slate-300') }}">{{ $day['date']->day }}</span>
                        </div>
                        <div class="space-y-1">
                            @foreach ($day['events']->take(3) as $ev)
                                @php
                                    $isExpiry = $ev['type'] === 'expiry';
                                    $tone = $isExpiry
                                        ? 'bg-rose-50 text-rose-600'
                                        : ($ev['past'] ? 'bg-slate-100 text-slate-500' : 'bg-brand-50 text-brand-600');
                                    $ic = $isExpiry ? 'ti-alarm' : 'ti-player-play';
                                    // Second line: course (+ module) for a lesson, the
                                    // deadline label for an access-expiry entry.
                                    $sub = $isExpiry
                                        ? __('Access expiry')
                                        : $ev['course'] . ($ev['module'] ? ' · ' . $ev['module'] : '');
                                    $tip = ($isExpiry ? '' : $sub . ' — ') . $ev['title'];
                                @endphp
                                @if ($ev['url'])
                                    <a href="{{ $ev['url'] }}" class="block text-[11px] px-1.5 py-1 rounded {{ $tone }}" title="{{ $tip }}">
                                        <span class="flex items-center gap-1 min-w-0"><i class="ti {{ $ic }} text-[10px] shrink-0"></i><span class="truncate font-medium">{{ $ev['title'] }}</span></span>
                                        <span class="block truncate text-[10px] opacity-80 pl-[15px] leading-tight">{{ $sub }}</span>
                                    </a>
                                @else
                                    <span class="block text-[11px] px-1.5 py-1 rounded {{ $tone }}" title="{{ $tip }}">
                                        <span class="flex items-center gap-1 min-w-0"><i class="ti {{ $ic }} text-[10px] shrink-0"></i><span class="truncate font-medium">{{ $ev['title'] }}</span></span>
                                        <span class="block truncate text-[10px] opacity-80 pl-[15px] leading-tight">{{ $sub }}</span>
                                    </span>
                                @endif
                            @endforeach
                            @if ($day['events']->count() > 3)
                                <span class="block text-[10px] text-slate-400 px-1.5">+{{ $day['events']->count() - 3 }} {{ __('more') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- ── Mobile agenda ──────────────────────────────────────────────── --}}
    <div class="md:hidden">
        @forelse ($agenda->groupBy(fn ($e) => $e['date']->toDateString()) as $date => $dayEvents)
            @php $d = \Illuminate\Support\Carbon::parse($date); @endphp
            <div class="mb-4">
                <div class="flex items-center gap-2 mb-2">
                    <span class="grid place-items-center w-10 h-10 rounded-xl shrink-0 {{ $d->isToday() ? 'bg-brand-grad text-white' : 'bg-white border border-slate-100 text-ink' }}">
                        <span class="text-sm font-bold leading-none">{{ $d->day }}</span>
                    </span>
                    <span class="text-sm font-semibold">{{ $d->isToday() ? __('Today') : $d->format('D, d M') }}</span>
                </div>
                <div class="space-y-2">
                    @foreach ($dayEvents as $ev)
                        @php
                            $isExpiry = $ev['type'] === 'expiry';
                            $tone = $isExpiry ? 'bg-rose-50 text-rose-600' : ($ev['past'] ? 'bg-slate-100 text-slate-500' : 'bg-brand-50 text-brand-600');
                            $ic = $isExpiry ? 'ti-alarm' : 'ti-player-play';
                        @endphp
                        @if ($ev['url'])
                            <a href="{{ $ev['url'] }}" class="flex items-center gap-3 p-3 rounded-2xl bg-white border border-slate-100 shadow-sm">
                                <span class="grid place-items-center w-9 h-9 rounded-xl shrink-0 {{ $tone }}"><i class="ti {{ $ic }}"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold truncate">{{ $ev['title'] }}</span>
                                    <span class="block text-xs text-slate-400 truncate">{{ $isExpiry ? __('Access expiry') : $ev['course'] }}@if (! $isExpiry && $ev['module']) · {{ $ev['module'] }}@endif</span>
                                </span>
                                <i class="ti ti-arrow-right text-slate-300 shrink-0"></i>
                            </a>
                        @else
                            <div class="flex items-center gap-3 p-3 rounded-2xl bg-white border border-slate-100 shadow-sm">
                                <span class="grid place-items-center w-9 h-9 rounded-xl shrink-0 {{ $tone }}"><i class="ti {{ $ic }}"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold truncate">{{ $ev['title'] }}</span>
                                    <span class="block text-xs text-slate-400 truncate">{{ $isExpiry ? __('Access expiry') : $ev['course'] }}@if (! $isExpiry && $ev['module']) · {{ $ev['module'] }}@endif</span>
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-2xl bg-white border border-slate-100 shadow-sm py-12 text-center text-slate-400">
                <i class="ti ti-calendar-off text-3xl"></i>
                <p class="text-sm mt-2">{{ __('Nothing scheduled this month.') }}</p>
            </div>
        @endforelse
    </div>
@endsection
