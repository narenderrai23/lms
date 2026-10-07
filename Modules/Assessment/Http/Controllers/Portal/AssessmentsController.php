<?php

namespace Modules\Assessment\Http\Controllers\Portal;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Assessment\Support\AssessmentSettings;
use Modules\Course\Models\CourseEnrollment;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Services\RetakePolicy;

/**
 * Student-facing Assessment Test (quiz) flow:
 *   index → show (landing) → start → take → submit → result.
 */
class AssessmentsController extends Controller
{
    /** Slack past the time limit for an answer() request already in flight. */
    private const ANSWER_GRACE_SECONDS = 10;

    /**
     * All Assessment Tests across the student's active enrolments.
     */
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();

        $courseIds = $student->enrollments()->active()->pluck('course_id');

        $all = ModuleAssessment::with(['course', 'module'])
            ->withCount('questions')
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->orderBy('course_id')
            ->orderByRaw('course_module_id is null')   // module quizzes first, course-level (Final Exam) last
            ->orderBy('course_module_id')
            ->get();

        // Attempt stats are needed on the full set to know which tests the student
        // has already attempted.
        $this->attachAttemptStats($all, $student->id);

        // Show one Assessment Test per course — the course-level Final Exam when
        // one exists, otherwise the first module test (module tests share the
        // generic "Assessment Test" title, so listing every one is redundant) —
        // PLUS every test the student has already attempted, so their in-progress
        // and retake-eligible tests always remain visible.
        $representatives = $all
            ->groupBy('course_id')
            ->map(fn ($group) => $group->firstWhere('course_module_id', null) ?? $group->first());

        $attempted = $all->filter(fn ($q) => $q->attempts_count > 0);

        $quizzes = $representatives
            ->concat($attempted)
            ->unique('id')
            ->sortBy([
                ['course_id', 'asc'],
                fn ($a, $b) => ($a->course_module_id === null ? 0 : 1) <=> ($b->course_module_id === null ? 0 : 1),
                ['course_module_id', 'asc'],
            ])
            ->values();

        return view('assessment::portal.assessments.index', [
            'quizzes'       => $quizzes,
            'totalQuizzes'  => $quizzes->count(),
        ]);
    }

    /**
     * Landing page for one Assessment Test: instructions + attempt history.
     */
    public function show(ModuleAssessment $quiz): View|RedirectResponse
    {
        $this->authorizeQuiz($quiz);
        $quiz->loadCount('questions');

        $student = Auth::guard('student')->user();

        // Server-side auto-submit: if the participant left the test running and
        // returns after the deadline has already passed, grade the in-progress
        // attempt now (no answers) and send them to the result — provided
        // auto-submit is enabled in settings.
        if (AssessmentSettings::autoSubmit()) {
            $expired = $this->expiredInProgressAttempt($quiz, $student->id);

            if ($expired) {
                $this->autoSubmitExpired($expired);

                return redirect()->route('student.quizzes.result', [$quiz->id, $expired->id]);
            }
        }

        $attempts = AssessmentAttempt::where('module_assessment_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get();

        // First attempt is free; a retake needs an unconsumed grant.
        $isRetake = $attempts->isNotEmpty();
        $canStart = ! $isRetake || RetakePolicy::pendingGrant($quiz->id, $student->id) !== null;

        return view('assessment::portal.assessments.show', [
            'quiz'      => $quiz,
            'attempts'  => $attempts,
            'isRetake'  => $isRetake,
            'canStart'  => $canStart,
        ]);
    }

    /**
     * Begin (or resume) an attempt and render the test.
     *
     * Refreshing this page must NOT restart the quiz: once an attempt is open we
     * resume the SAME attempt — same presented questions, same option order and a
     * countdown that continues from the original start time — instead of creating
     * a fresh attempt (which reset the timer and reshuffled the questions).
     *
     * The route accepts GET as well as POST so a refresh / back-navigation lands
     * here cleanly instead of hitting a 405. Creating a *new* attempt still needs
     * a deliberate POST (the "Start" button); a GET with nothing to resume falls
     * back to the landing page.
     */
    public function start(Request $request, ModuleAssessment $quiz)
    {
        $this->authorizeQuiz($quiz);

        $student = Auth::guard('student')->user();

        // Serve the test in the student's preferred language (English fallback).
        $locale  = $this->studentLocale($student);
        $minutes = $quiz->effectiveTimeLimitMinutes();

        // ── Resume an in-progress attempt (page refresh / back navigation) ────
        $attempt = AssessmentAttempt::where('module_assessment_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNull('completed_at')
            ->whereNotNull('started_at')
            ->latest('started_at')
            ->first();

        if ($attempt) {
            // Time already ran out while the student was away → grade it now (no
            // answers) and send them to the result, same as the landing page's
            // auto-submit. Otherwise resume the exact same question set.
            if ($minutes > 0 && now()->greaterThanOrEqualTo($attempt->started_at->copy()->addMinutes($minutes))) {
                $this->autoSubmitExpired($attempt);

                return redirect()->route('student.quizzes.result', [$quiz->id, $attempt->id]);
            }

            $questions = $this->resumeQuestionSet($quiz, $attempt, $locale);
        } else {
            // Nothing to resume. Starting a fresh attempt is a deliberate action
            // (it opens a timed row and may spend a retake grant), so only a POST
            // may create one. A GET here is a stray refresh/navigation after the
            // attempt ended — send the student to the landing page, not a 405 and
            // not a surprise new attempt.
            if (! $request->isMethod('post')) {
                return redirect()->route('student.quizzes.show', $quiz->id);
            }

            // ── Fresh attempt: gate retakes, pick the set, open the row ───────
            // A 2nd+ attempt needs an unconsumed grant from a trainer/admin.
            $isRetake = RetakePolicy::isRetake($quiz->id, $student->id);
            $grant    = $isRetake ? RetakePolicy::pendingGrant($quiz->id, $student->id) : null;

            if ($isRetake && ! $grant) {
                flash(__('A retake must be approved by your trainer before you can take this Assessment Test again.'))->error();

                return redirect()->route('student.quizzes.show', $quiz->id);
            }

            $questions = $quiz->questions()
                ->with(['translations' => fn ($q) => $q->where('locale', $locale)])
                ->get();

            if ($quiz->shuffle_questions) {
                $questions = $questions->shuffle();
            }

            if ($quiz->question_count && $quiz->question_count < $questions->count()) {
                $questions = $questions->take($quiz->question_count)->values();
            }

            $attempt = AssessmentAttempt::create([
                'module_assessment_id'   => $quiz->id,
                'student_id'             => $student->id,
                'total_questions'        => $questions->count(),
                // Persist the exact presented set so grading/review — and a resume
                // on refresh — never depend on the client echoing question ids back.
                'presented_question_ids' => $questions->pluck('id')->values()->all(),
                'started_at'             => now(),
            ]);

            // Spend the retake grant on this attempt.
            if ($grant) {
                $grant->update(['consumed_at' => now(), 'assessment_attempt_id' => $attempt->id]);
            }

            $this->decorateOptions($questions, $quiz, $locale, $attempt->id);
        }

        // Seconds left on the clock, continuing from the original start time (0 for
        // untimed quizzes — the view hides the timer in that case).
        $remaining = $minutes > 0
            ? max(0, $attempt->started_at->copy()->addMinutes($minutes)->timestamp - now()->timestamp)
            : 0;

        // Answers already checked server-side (resume after refresh). They are
        // locked, so the view shows them revealed instead of re-askable.
        $recorded = $this->recordedAnswers($attempt);
        $revealed = $questions
            ->filter(fn ($q) => isset($recorded[$q->id]))
            ->mapWithKeys(fn ($q) => [$q->id => $this->revealPayload($q, $locale, $recorded[$q->id])])
            ->all();

        return view('assessment::portal.assessments.take', [
            'quiz'      => $quiz,
            'attempt'   => $attempt,
            'questions' => $questions,
            'locale'    => $locale,
            'remaining' => $remaining,
            'revealed'  => $revealed,
        ]);
    }

    /**
     * Check one answer on the server (AJAX from the take page). The correct
     * option never reaches the browser before the student commits: the first
     * answer per question is kept in the student's (server-side) session and
     * locked, and only then is the verdict, correct letter and explanation
     * returned for the instant-feedback reveal. Nothing touches the database
     * until the attempt is graded.
     */
    public function answer(Request $request, ModuleAssessment $quiz, AssessmentAttempt $attempt): JsonResponse
    {
        $this->authorizeQuiz($quiz);
        $this->authorizeAttempt($attempt, $quiz);

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'option'      => ['required', 'string', 'in:A,B,C,D,a,b,c,d'],
        ]);

        if ($attempt->completed_at !== null) {
            return response()->json(['message' => __('This attempt has already been submitted.')], 409);
        }

        $minutes = $quiz->effectiveTimeLimitMinutes();
        if ($minutes > 0 && now()->greaterThan($attempt->started_at->copy()->addMinutes($minutes)->addSeconds(self::ANSWER_GRACE_SECONDS))) {
            return response()->json(['message' => __('Time is up.'), 'expired' => true], 409);
        }

        // Only questions presented in this attempt may be answered.
        $presented = collect($attempt->presented_question_ids ?? [])->map('intval');
        abort_if($presented->isNotEmpty() && ! $presented->contains((int) $data['question_id']), 404);

        $locale   = $this->studentLocale(Auth::guard('student')->user());
        $question = $quiz->questions()
            ->with(['translations' => fn ($q) => $q->where('locale', $locale)])
            ->findOrFail($data['question_id']);

        $selected = strtoupper($data['option']);

        // First answer wins; a resend after the reveal can't swap in the
        // now-known correct letter.
        $recorded = $this->recordedAnswers($attempt);

        if (! isset($recorded[$question->id])) {
            $request->session()->put($this->sessionKey($attempt).'.'.$question->id, $selected);
            $recorded[$question->id] = $selected;
        }

        return response()->json($this->revealPayload($question, $locale, $recorded[$question->id]));
    }

    /**
     * Session key holding an in-progress attempt's answers (question id => letter).
     */
    private function sessionKey(AssessmentAttempt $attempt): string
    {
        return 'assessment_answers.'.$attempt->id;
    }

    /**
     * Answers recorded so far for an attempt: the session copy, plus any rows
     * already in the database (attempts answered before answers moved to the
     * session). The first recorded answer wins.
     *
     * @return array<int, string>  question id => letter
     */
    private function recordedAnswers(AssessmentAttempt $attempt): array
    {
        $answers = $attempt->answers()
            ->whereNotNull('selected_option')
            ->pluck('selected_option', 'assessment_question_id')
            ->all();

        foreach ((array) session($this->sessionKey($attempt), []) as $questionId => $letter) {
            $answers[(int) $questionId] ??= $letter;
        }

        return $answers;
    }

    /**
     * Verdict + correct option + explanation for an answered question — only
     * ever built for a question whose answer is already recorded.
     */
    private function revealPayload($question, string $locale, ?string $selected): array
    {
        $source = (string) config('assessment.translation.source', 'en');
        $loc    = $question->localized($locale);

        return [
            'selected'       => $selected,
            'is_correct'     => $question->isCorrect($selected),
            'correct'        => strtoupper((string) $question->correct_option),
            'explanation_en' => $question->explanation,
            'explanation_tr' => ($locale !== $source && $loc->explanation !== $question->explanation) ? $loc->explanation : null,
        ];
    }

    /**
     * Rebuild the exact question set an in-progress attempt was started with, in
     * the stored order, so a refresh shows the same questions.
     */
    private function resumeQuestionSet(ModuleAssessment $quiz, AssessmentAttempt $attempt, string $locale)
    {
        $ids = collect($attempt->presented_question_ids ?? [])->map('intval')->filter()->all();

        $questions = $quiz->questions()
            ->with(['translations' => fn ($q) => $q->where('locale', $locale)])
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->get();

        if ($ids) {
            $order = array_flip($ids);
            $questions = $questions->sortBy(fn ($q) => $order[$q->id] ?? PHP_INT_MAX)->values();
        }

        $this->decorateOptions($questions, $quiz, $locale, $attempt->id);

        return $questions;
    }

    /**
     * Attach the display option list (letter + localized text) to each question.
     * Each entry keeps its original letter (A..D) so the posted value still maps
     * to the correct answer. When option shuffling is on, the order is made
     * deterministic per (attempt, question) so a page refresh keeps the same
     * order instead of reshuffling.
     */
    private function decorateOptions(\Illuminate\Support\Collection $questions, ModuleAssessment $quiz, string $locale, int $seed): void
    {
        $questions->each(function ($q) use ($quiz, $locale, $seed) {
            $options = collect($q->localized($locale)->options)
                ->map(fn ($text, $letter) => ['letter' => $letter, 'text' => $text])
                ->values();

            if ($quiz->shuffle_options) {
                $options = $options
                    ->sortBy(fn ($opt) => md5($seed.':'.$q->id.':'.$opt['letter']))
                    ->values();
            }

            $q->displayOptions = $options;
        });
    }

    /**
     * Grade a submitted attempt and persist per-question answers.
     */
    public function submit(Request $request, ModuleAssessment $quiz, AssessmentAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuiz($quiz);
        $this->authorizeAttempt($attempt, $quiz);

        // Idempotent: an already-graded attempt (double-submit, timer racing the
        // manual submit, back-button resubmit) just lands on its result.
        if ($attempt->completed_at !== null) {
            return redirect()->route('student.quizzes.result', [$quiz->id, $attempt->id]);
        }

        // Answers were checked one by one via answer() and kept in the session;
        // the posted form carries no answers, so the client can't alter the grade.
        $this->gradeAttempt($attempt, $request->input('questions', []));

        flash(__('Assessment Test submitted.'))->success();

        return redirect()->route('student.quizzes.result', [$quiz->id, $attempt->id]);
    }

    /**
     * Result + answer review for a completed attempt.
     */
    public function result(ModuleAssessment $quiz, AssessmentAttempt $attempt): View
    {
        // dd($attempt->toArray());
        $this->authorizeQuiz($quiz);
        $this->authorizeAttempt($attempt, $quiz);

        $locale = $this->studentLocale(Auth::guard('student')->user());

        $attempt->load(['answers.question.translations' => fn ($q) => $q->where('locale', $locale)]);

        return view('assessment::portal.assessments.result', [
            'quiz'    => $quiz,
            'attempt' => $attempt,
            'locale'  => $locale,
        ]);
    }

    /**
     * The locale to render questions in: the student's preferred language, or the
     * configured source language (English) when they have none. When a question
     * lacks a translation for the locale, {@see AssessmentQuestion::localized()}
     * falls back to English field-by-field.
     */
    private function studentLocale(object $student): string
    {
        return $student->preferred_language ?: (string) config('assessment.translation.source', 'en');
    }

    /**
     * Ensure the logged-in student has an active enrolment in the quiz's course
     * and the quiz is published; 404 otherwise.
     */
    private function authorizeQuiz(ModuleAssessment $quiz): void
    {
        abort_unless($quiz->is_published, 404);

        $student = Auth::guard('student')->user();

        $enrolled = CourseEnrollment::where('student_id', $student->id)
            ->where('course_id', $quiz->course_id)
            ->active()
            ->exists();

        abort_unless($enrolled, 404);
    }

    /**
     * The student's latest in-progress attempt for this quiz whose time limit
     * has already elapsed, or null. Uses the quiz's effective time limit (its
     * own, falling back to the global AssessmentSettings duration).
     */
    private function expiredInProgressAttempt(ModuleAssessment $quiz, int $studentId): ?AssessmentAttempt
    {
        $minutes = $quiz->effectiveTimeLimitMinutes();

        if ($minutes <= 0) {
            return null;
        }

        $attempt = AssessmentAttempt::where('module_assessment_id', $quiz->id)
            ->where('student_id', $studentId)
            ->whereNull('completed_at')
            ->whereNotNull('started_at')
            ->latest('started_at')
            ->first();

        if (! $attempt || now()->lessThanOrEqualTo($attempt->started_at->copy()->addMinutes($minutes))) {
            return null;
        }

        return $attempt;
    }

    /**
     * Grade an expired attempt from whatever answers were recorded in time.
     */
    private function autoSubmitExpired(AssessmentAttempt $attempt): void
    {
        $this->gradeAttempt($attempt);
    }

    /**
     * Grade an attempt purely from the answers recorded server-side (session),
     * write them to the database in one go, then drop the session copy.
     * Presented questions with no recorded answer are saved as skipped (wrong).
     *
     * @param  array  $fallbackQuestionIds  posted questions[] — used only for old
     *                                       attempts saved before presented_question_ids existed
     */
    private function gradeAttempt(AssessmentAttempt $attempt, array $fallbackQuestionIds = []): void
    {
        $questionIds = collect($attempt->presented_question_ids ?? [])->map('intval')->filter()->unique();

        if ($questionIds->isEmpty()) {
            $questionIds = collect($fallbackQuestionIds)->map('intval')->filter()->unique();
        }

        DB::transaction(function () use ($attempt, $questionIds) {
            $quiz      = $attempt->quiz;
            $questions = $quiz->questions()->whereIn('id', $questionIds)->get()->keyBy('id');
            $recorded  = $this->recordedAnswers($attempt);

            $score = 0;

            foreach ($questions as $question) {
                $selected = $recorded[$question->id] ?? null;
                $correct  = $question->isCorrect($selected);

                if ($correct) {
                    $score++;
                }

                $attempt->answers()->updateOrCreate(
                    ['assessment_question_id' => $question->id],
                    ['selected_option' => $selected, 'is_correct' => $correct]
                );
            }

            $total      = max($questions->count(), 1);
            $percentage = round($score / $total * 100, 2);

            $attempt->update([
                'score'           => $score,
                'total_questions' => $questions->count(),
                'percentage'      => $percentage,
                'passed'          => $percentage >= $quiz->pass_percentage,
                'completed_at'    => now(),
            ]);
        });

        session()->forget($this->sessionKey($attempt));
    }

    private function authorizeAttempt(AssessmentAttempt $attempt, ModuleAssessment $quiz): void
    {
        $student = Auth::guard('student')->user();

        abort_unless(
            $attempt->module_assessment_id === $quiz->id && $attempt->student_id === $student->id,
            404
        );
    }

    /**
     * Decorate each quiz with the student's attempt count, best score and pass flag.
     */
    private function attachAttemptStats($quizzes, int $studentId): void
    {
        $attempts = AssessmentAttempt::where('student_id', $studentId)
            ->whereIn('module_assessment_id', $quizzes->pluck('id'))
            ->whereNotNull('completed_at')
            ->get()
            ->groupBy('module_assessment_id');

        // Quizzes for which the student currently holds an unconsumed retake grant.
        $grantedQuizIds = \Modules\Assessment\Models\AssessmentRetakeGrant::where('student_id', $studentId)
            ->whereIn('module_assessment_id', $quizzes->pluck('id'))
            ->unconsumed()
            ->pluck('module_assessment_id')
            ->unique()
            ->flip();

        $quizzes->each(function ($quiz) use ($attempts, $grantedQuizIds) {
            $set = $attempts->get($quiz->id);
            $quiz->attempts_count  = $set?->count() ?? 0;
            $quiz->best_percentage = $set?->max('percentage');
            $quiz->has_passed      = (bool) ($set?->contains(fn ($a) => $a->passed));
            // Already attempted but no pending grant → retake is locked.
            $quiz->retake_locked   = $quiz->attempts_count > 0 && ! $grantedQuizIds->has($quiz->id);
        });
    }
}
