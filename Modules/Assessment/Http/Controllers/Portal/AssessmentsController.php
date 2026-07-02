<?php

namespace Modules\Assessment\Http\Controllers\Portal;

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
    /**
     * All Assessment Tests across the student's active enrolments.
     */
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();

        $courseIds = $student->enrollments()->active()->pluck('course_id');

        $quizzes = ModuleAssessment::with(['course', 'module'])
            ->withCount('questions')
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->orderBy('course_id')
            ->orderByRaw('course_module_id is null')   // module quizzes first, course-level (Final Exam) last
            ->orderBy('course_module_id')
            ->get();

        $this->attachAttemptStats($quizzes, $student->id);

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
     * Begin an attempt: open the attempt row, pick the question set, render the test.
     */
    public function start(ModuleAssessment $quiz)
    {
        $this->authorizeQuiz($quiz);

        $student = Auth::guard('student')->user();

        // Gate retakes: a 2nd+ attempt needs an unconsumed grant from a trainer/admin.
        $isRetake = RetakePolicy::isRetake($quiz->id, $student->id);
        $grant    = $isRetake ? RetakePolicy::pendingGrant($quiz->id, $student->id) : null;

        if ($isRetake && ! $grant) {
            flash(__('A retake must be approved by your trainer before you can take this Assessment Test again.'))->error();

            return redirect()->route('student.quizzes.show', $quiz->id);
        }

        // Serve the test in the student's preferred language (English fallback).
        $locale = $this->studentLocale($student);

        $questions = $quiz->questions()
            ->with(['translations' => fn ($q) => $q->where('locale', $locale)])
            ->get();

        if ($quiz->shuffle_questions) {
            $questions = $questions->shuffle();
        }

        if ($quiz->question_count && $quiz->question_count < $questions->count()) {
            $questions = $questions->take($quiz->question_count)->values();
        }

        // Build the option list to render. Each entry keeps its original letter
        // (A..D) so the posted value still maps to the correct answer, even when
        // the display order is shuffled; the text is localized to $locale.
        $questions->each(function ($q) use ($quiz, $locale) {
            $options = collect($q->localized($locale)->options)
                ->map(fn ($text, $letter) => ['letter' => $letter, 'text' => $text])
                ->values();

            $q->displayOptions = $quiz->shuffle_options ? $options->shuffle() : $options;
        });

        $attempt = AssessmentAttempt::create([
            'module_assessment_id'         => $quiz->id,
            'student_id'             => $student->id,
            'total_questions'        => $questions->count(),
            // Persist the exact presented set so grading/review never depends on
            // the client echoing every question id back.
            'presented_question_ids' => $questions->pluck('id')->values()->all(),
            'started_at'             => now(),
        ]);

        // Spend the retake grant on this attempt.
        if ($grant) {
            $grant->update(['consumed_at' => now(), 'assessment_attempt_id' => $attempt->id]);
        }

        return view('assessment::portal.assessments.take', [
            'quiz'      => $quiz,
            'attempt'   => $attempt,
            'questions' => $questions,
            'locale'    => $locale,
        ]);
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

        // The authoritative question set is the one persisted at start() time, so
        // a partial/stale client submission can't shrink the attempt. Fall back to
        // the posted questions[] only for older attempts saved before that column.
        $questionIds = collect($attempt->presented_question_ids ?? [])->map('intval')->filter()->unique();

        if ($questionIds->isEmpty()) {
            $questionIds = collect($request->input('questions', []))->map('intval')->filter()->unique();
        }

        // answers[<id>] holds the chosen letter, if any (skipped ones stay null).
        $answers = (array) $request->input('answers', []);

        $questions = $quiz->questions()->whereIn('id', $questionIds)->get()->keyBy('id');

        $score = 0;

        DB::transaction(function () use ($questions, $answers, $attempt, &$score) {
            foreach ($questions as $question) {
                $selected = $answers[$question->id] ?? null;
                $selected = $selected ? strtoupper((string) $selected) : null;
                $correct  = $question->isCorrect($selected);

                if ($correct) {
                    $score++;
                }

                $attempt->answers()->updateOrCreate(
                    ['assessment_question_id' => $question->id],
                    [
                        'selected_option' => in_array($selected, ['A', 'B', 'C', 'D'], true) ? $selected : null,
                        'is_correct'      => $correct,
                    ]
                );
            }

            $total      = max($questions->count(), 1);
            $percentage = round($score / $total * 100, 2);

            $attempt->update([
                'score'           => $score,
                'total_questions' => $questions->count(),
                'percentage'      => $percentage,
                'passed'          => $percentage >= $attempt->quiz->pass_percentage,
                'completed_at'    => now(),
            ]);
        });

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
     * Grade an expired attempt with no answers (everything unanswered → 0).
     */
    private function autoSubmitExpired(AssessmentAttempt $attempt): void
    {
        $attempt->update([
            'score'        => 0,
            'percentage'   => 0,
            'passed'       => false,
            'completed_at' => now(),
        ]);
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
