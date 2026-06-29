@extends('student::portal.layouts.app')

@section('title', __('Assessment Tests'))

@section('content')

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between animate-fade-up">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ __('Assessment Tests') }}</h1>
            <p class="text-slate-500 dark:text-slate-400">{{ __('Take the Assessment Test for each course module') }}</p>
        </div>
        <div class="text-right">
            <p class="text-4xl font-extrabold text-brand-600">{{ $totalQuizzes }}</p>
            <p class="text-slate-500 dark:text-slate-400 text-sm">{{ __('Available tests') }}</p>
        </div>
    </div>

    {{-- Tests list --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($quizzes as $quiz)
            <a href="{{ route('student.quizzes.show', $quiz->id) }}"
               style="animation-delay: {{ $loop->index * 60 }}ms"
               class="relative flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm shadow-slate-200/40 dark:shadow-none hover:shadow-md hover:shadow-slate-300/50 hover:-translate-y-1 transition group animate-fade-up">

                {{-- Status badge --}}
                <div class="absolute top-4 right-4 z-10">
                    @if ($quiz->retake_locked)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-500 text-white text-xs font-semibold shadow-sm">
                            <i class="ti ti-lock text-sm"></i>{{ __('Retake locked') }}
                        </span>
                    @elseif ($quiz->has_passed)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-600 text-white text-xs font-semibold shadow-sm">
                            <i class="ti ti-circle-check text-sm"></i>{{ __('Passed') }}
                        </span>
                    @elseif ($quiz->attempts_count > 0)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-500 text-white text-xs font-semibold shadow-sm">
                            <i class="ti ti-refresh text-sm"></i>{{ __('Retake') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-brand-600 text-white text-xs font-semibold shadow-sm">
                            <i class="ti ti-clipboard-check text-sm"></i>{{ __('Assessment') }}
                        </span>
                    @endif
                </div>

                {{-- Content --}}
                <div class="flex-1 flex flex-col p-6">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1 group-hover:text-secondary transition pr-24">
                        {{ $quiz->title }}
                    </h3>

                    @if ($quiz->course)
                        <p class="text-sm text-slate-500 dark:text-slate-400 mb-4">
                            {{ __('From') }}: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $quiz->course->title }}</span>
                        </p>
                    @endif

                    {{-- Stats --}}
                    <div class="flex flex-wrap items-center gap-4 text-sm text-slate-600 dark:text-slate-400 mb-5">
                        <div class="flex items-center gap-1.5">
                            <i class="ti ti-help text-base text-slate-400"></i>
                            <span>{{ $quiz->question_count ? min($quiz->question_count, $quiz->questions_count) : $quiz->questions_count }} {{ __('Questions') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="ti ti-target text-base text-slate-400"></i>
                            <span>{{ $quiz->pass_percentage }}% {{ __('Pass') }}</span>
                        </div>
                        @if ($quiz->time_limit_minutes)
                            <div class="flex items-center gap-1.5">
                                <i class="ti ti-clock text-base text-slate-400"></i>
                                <span>{{ $quiz->time_limit_minutes }} {{ __('mins') }}</span>
                            </div>
                        @endif
                    </div>

                    {{-- Best score --}}
                    @if ($quiz->attempts_count > 0)
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                            {{ __('Best score') }}: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ rtrim(rtrim((string) $quiz->best_percentage, '0'), '.') }}%</span>
                            · {{ trans_choice('{1}:count attempt|[2,*]:count attempts', $quiz->attempts_count, ['count' => $quiz->attempts_count]) }}
                        </p>
                    @endif

                    {{-- Action --}}
                    <div class="mt-auto pt-4 border-t border-slate-100 dark:border-slate-700">
                        @if ($quiz->retake_locked)
                            <span class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300 font-semibold">
                                <i class="ti ti-lock"></i>{{ __('Awaiting retake approval') }}
                            </span>
                        @else
                            <span class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-brand-grad text-white font-semibold shadow-md shadow-brand-500/25 group-hover:opacity-95 transition">
                                <i class="ti ti-player-play"></i>
                                {{ $quiz->attempts_count > 0 ? __('Retake Assessment Test') : __('Take Assessment Test') }}
                            </span>
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <div class="col-span-full">
                <div class="text-center py-12">
                    <i class="ti ti-clipboard-x text-6xl text-slate-300 dark:text-slate-600 mb-4 block"></i>
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-2">{{ __('No assessment tests yet') }}</h3>
                    <p class="text-slate-500 dark:text-slate-400">{{ __('Once you enroll in courses with assessment tests, they will appear here.') }}</p>
                </div>
            </div>
        @endforelse
    </div>

</div>

@endsection
