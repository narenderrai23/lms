@extends('student::portal.layouts.app')

@section('title', __('Attendance') . ' — ' . $monthLabel)

{{-- Student portal attendance calendar (student.portal.attendance.calendar):
     daily biometric attendance status on a month grid. --}}

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.dashboard') }}">{{ __('Dashboard') }}</a>
        <span class="sep">/</span>
        <span>{{ __('Attendance') }}</span>
    </div>

    <div class="lms-page-head">
        <h1>{{ __('Attendance') }}</h1>
    </div>

    {{-- How-to note: explains what the calendar shows and how to use it. --}}
    <details class="group mb-4 rounded-2xl bg-brand-50/60 border border-brand-100 overflow-hidden">
        <summary class="flex items-center gap-2 px-4 py-3 cursor-pointer select-none font-semibold text-sm text-brand-700 list-none marker:hidden [&::-webkit-details-marker]:hidden">
            <i class="ti ti-info-circle text-base"></i>
            {{ __('How this calendar works') }}
            <i class="ti ti-chevron-down ml-auto transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="px-4 pb-4 pt-1 text-sm text-slate-600 space-y-2">
            <p>{{ __('This calendar shows your daily attendance, based on your biometric check-in/check-out.') }}</p>
            <ul class="space-y-1.5">
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <span><strong>{{ __('Present') }}</strong> — {{ __('you met the full-day hours requirement.') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                    <span><strong>{{ __('Half Day') }}</strong> — {{ __('you were present for part of the day.') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                    <span><strong>{{ __('Absent') }}</strong> — {{ __('no attendance was recorded for that day.') }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full bg-slate-300 shrink-0"></span>
                    <span><strong>{{ __('No record') }}</strong> — {{ __("attendance hasn't been tracked for this day yet. This is not the same as Absent.") }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 w-2.5 h-2.5 rounded-full border border-dashed border-slate-300 shrink-0"></span>
                    <span><strong>{{ __('Off') }}</strong> — {{ __('Sundays and the second Saturday of the month are not counted towards your attendance percentage.') }}</span>
                </li>
            </ul>
            <p class="text-slate-500">{{ __('Tap or hover a day with a record to see your check-in/check-out times.') }}</p>
        </div>
    </details>

    {{-- Monthly summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-4">
            <span class="block text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Present') }}</span>
            <span class="block text-2xl font-bold text-emerald-600 mt-1">{{ $present }}</span>
        </div>
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-4">
            <span class="block text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Half Day') }}</span>
            <span class="block text-2xl font-bold text-amber-600 mt-1">{{ $half }}</span>
        </div>
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-4">
            <span class="block text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Absent') }}</span>
            <span class="block text-2xl font-bold text-rose-600 mt-1">{{ $absent }}</span>
        </div>
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-4">
            <span class="block text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Attendance') }}</span>
            <span class="block text-2xl font-bold text-ink mt-1">
                {{ $percentage === null ? __('No data') : $percentage . '%' }}
            </span>
        </div>
    </div>

    {{-- Month navigation + legend --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <a href="{{ route('student.portal.attendance.calendar', ['month' => $prevMonth]) }}"
               class="grid place-items-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-brand-600 hover:border-brand-100 transition"
               aria-label="{{ __('Previous month') }}"><i class="ti ti-chevron-left"></i></a>
            <span class="font-bold text-lg min-w-[9.5rem] text-center">{{ $monthLabel }}</span>
            <a href="{{ route('student.portal.attendance.calendar', ['month' => $nextMonth]) }}"
               class="grid place-items-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-brand-600 hover:border-brand-100 transition"
               aria-label="{{ __('Next month') }}"><i class="ti ti-chevron-right"></i></a>
            @unless ($isCurrentMonth)
                <a href="{{ route('student.portal.attendance.calendar') }}"
                   class="ml-1 px-3 h-9 inline-flex items-center rounded-lg text-sm font-semibold text-brand-600 hover:bg-brand-50 transition">{{ __('Today') }}</a>
            @endunless
        </div>
        <div class="flex items-center gap-3 text-xs text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>{{ __('Present') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>{{ __('Half Day') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>{{ __('Absent') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>{{ __('No record') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full border border-dashed border-slate-300"></span>{{ __('Off') }}</span>
        </div>
    </div>

    {{-- Month grid — one responsive layout for desktop and mobile (at most one record/day). --}}
    <div class="rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 overflow-hidden animate-fade-in">
        <div class="grid grid-cols-7 border-b border-slate-100 bg-slate-50/60 text-center text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-slate-400">
            @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $wd)
                <div class="py-2">{{ __($wd) }}</div>
            @endforeach
        </div>
        @foreach ($weeks as $week)
            <div class="grid grid-cols-7">
                @foreach ($week as $day)
                    @php
                        $record = $day['record'];
                        $isOffDay = $day['isOff'] && $day['inMonth'];
                        $tone = match (true) {
                            $isOffDay => 'off',
                            ! $day['inMonth'] || $day['isFuture'] => null,
                            $record === null => 'slate',
                            (int) $record->status === \Modules\Attendance\Models\StudentAttendance::STATUS_PRESENT => 'emerald',
                            (int) $record->status === \Modules\Attendance\Models\StudentAttendance::STATUS_HALF_DAY => 'amber',
                            default => 'rose',
                        };
                        $statusLabel = $record ? (\Modules\Attendance\Models\StudentAttendance::statuses()[(int) $record->status] ?? '') : null;
                        $tip = match (true) {
                            $isOffDay => __('Off day — not counted in your attendance %') . ($statusLabel ? ' (' . __($statusLabel) . ')' : ''),
                            (bool) $record => __($statusLabel)
                                . ($record->check_in ? ' · ' . __('In') . ' ' . $record->check_in->format('h:i A') : '')
                                . ($record->check_out ? ' · ' . __('Out') . ' ' . $record->check_out->format('h:i A') : '')
                                . ($record->worked_minutes > 0 ? ' · ' . $record->worked_label : ''),
                            $day['isFuture'] => '',
                            default => __('No record'),
                        };
                    @endphp
                    <div class="min-h-[64px] sm:min-h-[100px] p-1.5 sm:p-2 border-b border-r border-slate-100 {{ $loop->last ? 'border-r-0' : '' }} {{ $day['inMonth'] ? '' : 'bg-slate-50/40' }}"
                         @if ($tip) title="{{ $tip }}" @endif>
                        <div class="mb-1">
                            <span class="inline-grid place-items-center text-xs font-semibold {{ $day['isToday'] ? 'w-6 h-6 rounded-full bg-brand-grad text-white' : ($day['inMonth'] ? 'text-slate-600' : 'text-slate-300') }}">{{ $day['date']->day }}</span>
                        </div>
                        @if ($tone)
                            <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] px-1.5 py-0.5 rounded
                                {{ $tone === 'emerald' ? 'bg-emerald-50 text-emerald-600' : '' }}
                                {{ $tone === 'amber' ? 'bg-amber-50 text-amber-600' : '' }}
                                {{ $tone === 'rose' ? 'bg-rose-50 text-rose-600' : '' }}
                                {{ $tone === 'slate' ? 'bg-slate-100 text-slate-400' : '' }}
                                {{ $tone === 'off' ? 'bg-slate-50 text-slate-400 border border-dashed border-slate-200' : '' }}">
                                <span class="w-1.5 h-1.5 rounded-full shrink-0
                                    {{ $tone === 'emerald' ? 'bg-emerald-500' : '' }}
                                    {{ $tone === 'amber' ? 'bg-amber-500' : '' }}
                                    {{ $tone === 'rose' ? 'bg-rose-500' : '' }}
                                    {{ $tone === 'slate' ? 'bg-slate-400' : '' }}
                                    {{ $tone === 'off' ? 'bg-slate-300' : '' }}"></span>
                                <span class="hidden sm:inline truncate">{{ $tone === 'off' ? __('Off') : ($statusLabel ? __($statusLabel) : __('No record')) }}</span>
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
@endsection
