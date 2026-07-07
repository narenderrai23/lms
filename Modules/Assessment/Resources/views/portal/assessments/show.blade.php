@extends('student::portal.layouts.app')

@section('title', $quiz->title)

@section('content')

<div class="max-w-3xl mx-auto space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
        <a href="{{ route('student.quizzes.index') }}" class="hover:text-brand-600">{{ __('Assessment Tests') }}</a>
        <i class="ti ti-chevron-right text-xs"></i>
        <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $quiz->title }}</span>
    </nav>

    {{-- Hero --}}
    <div class="rounded-2xl bg-brand-grad text-white p-8 shadow-lg shadow-brand-500/20 animate-scale-in">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-white text-xs font-semibold mb-3">
            <i class="ti ti-clipboard-check"></i>{{ __('Assessment Test') }}
        </span>
        <h1 class="text-3xl font-extrabold mb-2">{{ $quiz->title }}</h1>
        @if ($quiz->course)
            <p class="text-white/80">{{ $quiz->course->title }}@if ($quiz->module) · {{ $quiz->module->title }}@endif</p>
        @endif
    </div>

    {{-- Meta cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-5 text-center animate-fade-up" style="animation-delay: 60ms">
            <i class="ti ti-help text-2xl text-secondary"></i>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $quiz->question_count ? min($quiz->question_count, $quiz->questions_count) : $quiz->questions_count }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Questions') }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-5 text-center animate-fade-up" style="animation-delay: 130ms">
            <i class="ti ti-target-arrow text-2xl text-secondary"></i>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $quiz->pass_percentage }}%</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Pass mark') }}</p>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-5 text-center animate-fade-up" style="animation-delay: 200ms">
            <i class="ti ti-clock text-2xl text-secondary"></i>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $quiz->time_limit_minutes ? $quiz->time_limit_minutes : '—' }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $quiz->time_limit_minutes ? __('Minutes') : __('No time limit') }}</p>
        </div>
    </div>

    {{-- Instructions --}}
    @if ($quiz->instructions)
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-6 animate-fade-up" style="animation-delay: 260ms">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400 mb-2">{{ __('Instructions') }}</h2>
            <p class="text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ $quiz->instructions }}</p>
        </div>
    @endif

    {{-- Start / retake-locked --}}
    @if ($canStart)
        <form method="POST" action="{{ route('student.quizzes.start', $quiz->id) }}">
            @csrf
            <button type="submit" data-anim-hover="pulse"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-brand-grad text-white font-semibold text-lg shadow-lg shadow-brand-500/25 hover:opacity-95 transition">
                <i class="ti ti-player-play"></i>
                {{ $isRetake ? __('Retake Assessment Test') : __('Start Assessment Test') }}
            </button>
        </form>
        @if ($isRetake)
            <p class="text-center text-xs text-emerald-600 -mt-3">
                <i class="ti ti-circle-check"></i> {{ __('A retake has been approved for you.') }}
            </p>
        @endif
    @else
        <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-5 flex items-start gap-3">
            <i class="ti ti-lock text-xl text-amber-600 shrink-0"></i>
            <div>
                <p class="font-semibold text-amber-800 dark:text-amber-300">{{ __('Retake locked') }}</p>
                <p class="text-sm text-amber-700 dark:text-amber-400 mt-0.5">
                    {{ __('You have already used your attempt. A trainer must approve a retake before you can take this Assessment Test again.') }}
                </p>
            </div>
        </div>
    @endif

    {{-- Attempt history --}}
    @if ($attempts->isNotEmpty())
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 overflow-hidden animate-fade-up" style="animation-delay: 320ms">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                <h2 class="font-bold text-slate-900 dark:text-white">{{ __('Your attempts') }}</h2>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700">
                @foreach ($attempts as $attempt)
                    <a href="{{ route('student.quizzes.result', [$quiz->id, $attempt->id]) }}"
                       class="flex items-center justify-between px-6 py-4 hover:bg-slate-50 dark:hover:bg-slate-700/40 transition">
                        <div class="flex items-center gap-3">
                            @if ($attempt->passed)
                                <span class="grid place-items-center w-9 h-9 rounded-full bg-emerald-50 text-emerald-600"><i class="ti ti-check"></i></span>
                            @else
                                <span class="grid place-items-center w-9 h-9 rounded-full bg-rose-50 text-rose-600"><i class="ti ti-x"></i></span>
                            @endif
                            <div>
                                <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $attempt->score }} / {{ $attempt->total_questions }} {{ __('correct') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attempt->completed_at?->format('d M Y, g:i A') }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-extrabold {{ $attempt->passed ? 'text-emerald-600' : 'text-rose-600' }}">{{ rtrim(rtrim((string) $attempt->percentage, '0'), '.') }}%</p>
                            <p class="text-xs text-slate-400">{{ $attempt->passed ? __('Passed') : __('Failed') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>

@endsection
