@extends('student::portal.layouts.app')

@section('title', $quiz->title)

@php
    // Question set for the client wizard. Correct option + explanation are
    // included so each answer can be revealed immediately; the final score is
    // still graded server-side on submit.
    //
    // Bilingual display: the English (source) text is shown first, with the
    // student's preferred-language translation below it. The `*_tr` fields are
    // null when the student prefers English or a question has no translation
    // (localized() falls back to English), so no line is ever duplicated.
    $source = (string) config('assessment.translation.source', 'en');
    $bilingual = $locale !== $source;

    $quizData = $questions->map(function ($q) use ($locale, $bilingual) {
        $loc     = $q->localized($locale);
        $english = $q->options(); // letter => English text

        return [
            'id'             => $q->id,
            'question_en'    => $q->question,
            'question_tr'    => ($bilingual && $loc->question !== $q->question) ? $loc->question : null,
            'options'        => $q->displayOptions->map(fn ($o) => [
                'letter'  => $o['letter'],
                'text_en' => $english[$o['letter']] ?? $o['text'],
                'text_tr' => ($bilingual && $o['text'] !== ($english[$o['letter']] ?? null)) ? $o['text'] : null,
            ])->values(),
            'correct'        => strtoupper((string) $q->correct_option),
            'explanation_en' => $q->explanation,
            'explanation_tr' => ($bilingual && $loc->explanation !== $q->explanation) ? $loc->explanation : null,
        ];
    })->values();

    dd($student?->preferred_language)
    // dd(Auth::user('student')->preferred_language);
@endphp

@section('content')

<div x-data="quizTest(@js($quizData), {{ (int) $remaining }})"
     class="max-w-3xl mx-auto space-y-6">

    {{-- Header: progress + score + timer --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-4 sm:p-5 shadow-sm animate-fade-up">
        <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-lg font-bold text-slate-900 dark:text-white truncate">{{ $quiz->title }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Question') }} <span x-text="index + 1"></span> / <span x-text="questions.length"></span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <div class="shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-sm">
                    <i class="ti ti-circle-check"></i><span x-text="correctCount"></span>
                </div>
                @if ($quiz->effectiveTimeLimitMinutes())
                    <div class="shrink-0 flex items-center gap-2 px-3 py-1.5 rounded-lg font-mono font-bold"
                         :class="remaining <= 60 ? 'bg-rose-500 text-white' : 'bg-brand-600 text-white'">
                        <i class="ti ti-clock"></i><span x-text="clock"></span>
                    </div>
                @endif
            </div>
        </div>
        <div class="mt-3 h-1.5 rounded-full bg-slate-100 dark:bg-slate-700 overflow-hidden">
            <div class="h-full bg-brand-grad transition-all" :style="`width: ${((index + 1) / questions.length) * 100}%`"></div>
        </div>
    </div>

    {{-- Current question --}}
    <template x-if="current">
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-6 sm:p-8">
            <div class="mb-5">
                <p class="font-semibold text-lg text-slate-900 dark:text-white" x-text="current.question_en"></p>
                <p class="mt-1 text-base font-medium text-slate-500 dark:text-slate-400"
                   x-show="current.question_tr" x-text="current.question_tr"></p>
            </div>

            <div class="space-y-3">
                <template x-for="option in current.options" :key="option.letter">
                    <button type="button" @click="choose(option.letter)" :disabled="revealed"
                            class="w-full flex items-start gap-3 p-4 rounded-xl border text-left transition"
                            :class="optionClass(option.letter)">
                        <span class="shrink-0 w-7 h-7 grid place-items-center rounded-full border text-sm font-bold"
                              :class="badgeClass(option.letter)">
                            <template x-if="revealed && option.letter === current.correct"><i class="ti ti-check"></i></template>
                            <template x-if="revealed && option.letter === selected && option.letter !== current.correct"><i class="ti ti-x"></i></template>
                            <template x-if="!(revealed && (option.letter === current.correct || option.letter === selected))"><span x-text="option.letter"></span></template>
                        </span>
                        <span class="pt-0.5">
                            <span class="block text-slate-700 dark:text-slate-200" x-text="option.text_en"></span>
                            <span class="block text-sm text-slate-500 dark:text-slate-400"
                                  x-show="option.text_tr" x-text="option.text_tr"></span>
                        </span>
                    </button>
                </template>
            </div>

            {{-- Immediate feedback --}}
            <template x-if="revealed">
                <div class="mt-5">
                    <div class="flex items-center gap-2 font-semibold"
                         :class="selected === current.correct ? 'text-emerald-600' : 'text-rose-600'">
                        <i class="ti" :class="selected === current.correct ? 'ti-circle-check' : 'ti-circle-x'"></i>
                        <span x-text="selected === current.correct ? '{{ __('Correct!') }}' : '{{ __('Incorrect') }}'"></span>
                    </div>
                    <template x-if="current.explanation_en">
                        <div class="mt-3 p-4 rounded-xl bg-slate-50 dark:bg-slate-700/40 border border-slate-100 dark:border-slate-700">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mb-1">{{ __('Explanation') }}</p>
                            <p class="text-sm text-slate-600 dark:text-slate-300" x-text="current.explanation_en"></p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                               x-show="current.explanation_tr" x-text="current.explanation_tr"></p>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Footer actions --}}
            <div class="flex items-center justify-between gap-4 mt-6 pt-5 border-t border-slate-100 dark:border-slate-700">
                <button type="button" @click="next()" x-show="revealed"
                        class="ml-auto inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-brand-grad text-white font-semibold shadow-lg shadow-brand-500/25 hover:opacity-95 transition">
                    <span x-text="isLast ? '{{ __('Finish & See Result') }}' : '{{ __('Next Question') }}'"></span>
                    <i class="ti" :class="isLast ? 'ti-flag-check' : 'ti-arrow-right'"></i>
                </button>
            </div>
        </div>
    </template>

    {{-- Hidden form submitted on finish (server grades + persists the attempt) --}}
    <form method="POST" action="{{ route('student.quizzes.submit', [$quiz->id, $attempt->id]) }}" x-ref="form" class="hidden">
        @csrf
        <div x-ref="fields"></div>
    </form>
</div>

@push('after-scripts')
<script>
    function quizTest(questions, timeLimit) {
        return {
            questions,
            index: 0,
            selected: null,
            revealed: false,
            answers: {},          // questionId -> chosen letter
            correctCount: 0,
            remaining: timeLimit,
            clock: '',
            _timer: null,
            _done: false,

            get current() { return this.questions[this.index]; },
            get isLast() { return this.index === this.questions.length - 1; },

            init() {
                if (timeLimit > 0) {
                    this.clock = this.format(this.remaining);
                    this._timer = setInterval(() => this.tick(), 1000);
                }
            },

            choose(letter) {
                if (this.revealed) return;
                this.selected = letter;
                this.answers[this.current.id] = letter;
                this.revealed = true;
                if (letter === this.current.correct) this.correctCount++;
            },

            next() {
                this.advance();
            },

            advance() {
                if (this.isLast) { this.finish(); return; }
                this.index++;
                this.selected = null;
                this.revealed = false;
            },

            finish() {
                if (this._done) return;   // guard against double-submit (timer + manual / double-click)
                this._done = true;
                if (this._timer) clearInterval(this._timer);
                const fields = this.$refs.fields;
                // Every presented question id, so skipped ones count toward the total.
                this.questions.forEach((q) => {
                    fields.appendChild(this.hidden('questions[]', q.id));
                });
                // Chosen answers.
                Object.entries(this.answers).forEach(([qid, letter]) => {
                    fields.appendChild(this.hidden(`answers[${qid}]`, letter));
                });
                this.$refs.form.submit();
            },

            hidden(name, value) {
                const el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                el.value = value;
                return el;
            },

            optionClass(letter) {
                if (!this.revealed) {
                    return 'border-slate-200 dark:border-slate-700 hover:border-brand-300 hover:bg-brand-50/40 dark:hover:bg-slate-700/40';
                }
                if (letter === this.current.correct) return 'border-emerald-400 bg-emerald-50 dark:bg-emerald-500/10';
                if (letter === this.selected) return 'border-rose-400 bg-rose-50 dark:bg-rose-500/10';
                return 'border-slate-200 dark:border-slate-700 opacity-70';
            },

            badgeClass(letter) {
                if (!this.revealed) return 'border-slate-300 text-slate-500';
                if (letter === this.current.correct) return 'border-emerald-400 bg-emerald-500 text-white';
                if (letter === this.selected) return 'border-rose-400 bg-rose-500 text-white';
                return 'border-slate-300 text-slate-400';
            },

            tick() {
                if (this.remaining <= 0) { this.finish(); return; }
                this.remaining--;
                this.clock = this.format(this.remaining);
            },

            format(s) {
                const m = Math.floor(s / 60).toString().padStart(2, '0');
                const sec = Math.floor(s % 60).toString().padStart(2, '0');
                return `${m}:${sec}`;
            },
        };
    }
</script>
@endpush

@endsection
