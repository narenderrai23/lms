@extends('student::portal.layouts.app')

@section('title', __('Result') . ' · ' . $quiz->title)

@section('content')

@php $grade = $attempt->grade(); @endphp

<div class="max-w-3xl mx-auto space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
        <a href="{{ route('student.quizzes.index') }}" class="hover:text-brand-600">{{ __('Assessment Tests') }}</a>
        <i class="ti ti-chevron-right text-xs"></i>
        <a href="{{ route('student.quizzes.show', $quiz->id) }}" class="hover:text-brand-600">{{ $quiz->title }}</a>
        <i class="ti ti-chevron-right text-xs"></i>
        <span class="text-slate-700 dark:text-slate-300 font-medium">{{ __('Result') }}</span>
    </nav>

    {{-- Score card --}}
    <div class="rounded-2xl p-8 text-center text-white shadow-lg animate-scale-in {{ $attempt->passed ? 'bg-gradient-to-br from-emerald-500 to-emerald-600 shadow-emerald-500/25' : 'bg-gradient-to-br from-rose-500 to-rose-600 shadow-rose-500/25' }}">
        <i class="ti {{ $attempt->passed ? 'ti-trophy' : 'ti-mood-sad' }} text-5xl mb-2"></i>
        <h1 class="text-2xl font-extrabold mb-1">{{ $attempt->passed ? __('Congratulations, you passed!') : __('Not quite — keep going') }}</h1>
        <p class="text-white/85">{{ $attempt->passed ? __('You met the pass mark of :pct%', ['pct' => $quiz->pass_percentage]) : __('You need :pct% to pass', ['pct' => $quiz->pass_percentage]) }}</p>

        <div class="flex items-center justify-center gap-8 mt-6">
            <div>
                <p class="text-4xl font-extrabold">{{ rtrim(rtrim((string) $attempt->percentage, '0'), '.') }}%</p>
                <p class="text-xs text-white/80 uppercase tracking-wide">{{ __('Score') }}</p>
            </div>
            <div class="w-px h-12 bg-white/30"></div>
            <div>
                <p class="text-4xl font-extrabold">{{ $attempt->score }} / {{ $attempt->total_questions }}</p>
                <p class="text-xs text-white/80 uppercase tracking-wide">{{ __('Correct') }}</p>
            </div>
        </div>

        {{-- Grade band --}}
        <div class="mt-6 inline-flex flex-col items-center gap-1 rounded-xl bg-white/15 px-5 py-3 backdrop-blur-sm">
            <div class="flex items-center gap-2">
                @if ($grade->stars)
                    <span class="text-lg leading-none tracking-tight">{{ str_repeat('★', $grade->stars) }}{{ str_repeat('☆', max(0, 5 - $grade->stars)) }}</span>
                @endif
                <span class="font-bold uppercase tracking-wide">{{ __($grade->label) }}</span>
            </div>
            <p class="text-sm text-white/85">{{ __($grade->message) }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-3 animate-fade-up" style="animation-delay: 120ms">
        <a href="{{ route('student.quizzes.show', $quiz->id) }}" data-anim-hover="pulse"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-grad text-white font-semibold shadow shadow-brand-500/25 hover:opacity-95 transition">
            <i class="ti ti-refresh"></i>{{ __('Retake Assessment Test') }}
        </a>
        <a href="{{ route('student.quizzes.index') }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-semibold hover:bg-slate-50 transition">
            <i class="ti ti-list"></i>{{ __('All Assessment Tests') }}
        </a>
    </div>

    {{-- Answer review --}}
    <div class="space-y-4">
        <h2 class="text-lg font-bold text-slate-900 text-ink">{{ __('Review answers') }}</h2>

        {{-- English (source) is shown first, the student's preferred-language
             translation below it — only when they differ. --}}
        @php $bilingual = $locale !== (string) config('assessment.translation.source', 'en'); @endphp

        @foreach ($attempt->answers as $i => $answer)
            @php $question = $answer->question; @endphp
            @continue(! $question)
            @php
                $localized = $question->localized($locale);
                $english   = $question->options();
            @endphp
            <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-6 animate-fade-up" style="animation-delay: {{ min($i * 40, 360) }}ms">
                <div class="flex gap-3 mb-4">
                    <span class="shrink-0 grid place-items-center w-7 h-7 rounded-full text-sm font-bold {{ $answer->is_correct ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                        <i class="ti {{ $answer->is_correct ? 'ti-check' : 'ti-x' }}"></i>
                    </span>
                    <div class="pt-0.5">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ $i + 1 }}. {{ $question->question }}</p>
                        @if ($bilingual && $localized->question !== $question->question)
                            <p class="mt-0.5 text-sm font-medium text-slate-500 dark:text-slate-400">{{ $localized->question }}</p>
                        @endif
                    </div>
                </div>

                <div class="space-y-2 pl-10">
                    @foreach ($english as $letter => $text)
                        @php
                            $isCorrect  = strtoupper((string) $question->correct_option) === $letter;
                            $isSelected = strtoupper((string) $answer->selected_option) === $letter;
                            $textTr     = ($bilingual && ($localized->options[$letter] ?? null) !== $text)
                                ? ($localized->options[$letter] ?? null) : null;
                        @endphp
                        <div @class([
                            'flex items-center gap-3 p-3 rounded-xl border',
                            'border-emerald-300 bg-emerald-50 dark:bg-emerald-500/10' => $isCorrect,
                            'border-rose-300 bg-rose-50 dark:bg-rose-500/10' => $isSelected && ! $isCorrect,
                            'border-slate-200 dark:border-slate-700' => ! $isCorrect && ! $isSelected,
                        ])>
                            <span class="shrink-0 w-6 h-6 grid place-items-center rounded-full border text-xs font-bold {{ $isCorrect ? 'border-emerald-400 text-emerald-600' : ($isSelected ? 'border-rose-400 text-rose-600' : 'border-slate-300 text-slate-400') }}">{{ $letter }}</span>
                            <span class="text-slate-700 dark:text-slate-300 flex-1">
                                <span class="block">{{ $text }}</span>
                                @if ($textTr)
                                    <span class="block text-sm text-slate-500 dark:text-slate-400">{{ $textTr }}</span>
                                @endif
                            </span>
                            @if ($isCorrect)
                                <span class="text-xs font-semibold text-emerald-600">{{ __('Correct answer') }}</span>
                            @elseif ($isSelected)
                                <span class="text-xs font-semibold text-rose-600">{{ __('Your answer') }}</span>
                            @endif
                        </div>
                    @endforeach
                    @if (is_null($answer->selected_option))
                        <p class="text-xs text-amber-600 font-medium pl-1">{{ __('You skipped this question.') }}</p>
                    @endif
                </div>

                @if ($question->explanation)
                    <div class="mt-4 ml-10 p-4 rounded-xl bg-slate-50 dark:bg-slate-700/40 border border-slate-100 dark:border-slate-700">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1">{{ __('Explanation') }}</p>
                        <p class="text-sm text-slate-600 dark:text-slate-300">{{ $question->explanation }}</p>
                        @if ($bilingual && $localized->explanation !== $question->explanation)
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $localized->explanation }}</p>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>

</div>

@endsection
