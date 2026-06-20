<?php

namespace Modules\Student\Http\Controllers\Portal;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\ModuleQuiz;
use Modules\Course\Models\QuizAttempt;
use Modules\Course\Services\RetakePolicy;

/**
 * Student-facing Assessment Test (quiz) flow:
 *   index → show (landing) → start → take → submit → result.
 */
class QuizzesController extends Controller
{
    /**
     * All Assessment Tests across the student's active enrolments.
     */
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();

        $courseIds = $student->enrollments()->active()->pluck('course_id');

        $quizzes = ModuleQuiz::with(['course', 'module'])
            ->withCount('questions')
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->orderBy('course_id')
            ->orderByRaw('course_module_id is null')   // module quizzes first, course-level (Final Exam) last
            ->orderBy('course_module_id')
            ->get();

        $this->attachAttemptStats($quizzes, $student->id);

        return view('student::portal.quizzes.index', [
            'quizzes'       => $quizzes,
            'totalQuizzes'  => $quizzes->count(),
        ]);
    }

    /**
     * Landing page for one Assessment Test: instructions + attempt history.
     */
    public function show(ModuleQuiz $quiz): View
    {
        $this->authorizeQuiz($quiz);
        $quiz->loadCount('questions');

        $student = Auth::guard('student')->user();

        $attempts = QuizAttempt::where('module_quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get();

        // First attempt is free; a retake needs an unconsumed grant.
        $isRetake = $attempts->isNotEmpty();
        $canStart = ! $isRetake || RetakePolicy::pendingGrant($quiz->id, $student->id) !== null;

        return view('student::portal.quizzes.show', [
            'quiz'      => $quiz,
            'attempts'  => $attempts,
            'isRetake'  => $isRetake,
            'canStart'  => $canStart,
        ]);
    }

    /**
     * Begin an attempt: open the attempt row, pick the question set, render the test.
     */
    public function start(ModuleQuiz $quiz)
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

        $questions = $quiz->questions()->get();

        if ($quiz->shuffle_questions) {
            $questions = $questions->shuffle();
        }

        if ($quiz->question_count && $quiz->question_count < $questions->count()) {
            $questions = $questions->take($quiz->question_count)->values();
        }

        // Build the option list to render. Each entry keeps its original letter
        // (A..D) so the posted value still maps to the correct answer, even when
        // the display order is shuffled.
        $questions->each(function ($q) use ($quiz) {
            $options = collect($q->options())
                ->map(fn ($text, $letter) => ['letter' => $letter, 'text' => $text])
                ->values();

            $q->displayOptions = $quiz->shuffle_options ? $options->shuffle() : $options;
        });

        $attempt = QuizAttempt::create([
            'module_quiz_id'  => $quiz->id,
            'student_id'      => $student->id,
            'total_questions' => $questions->count(),
            'started_at'      => now(),
        ]);

        // Spend the retake grant on this attempt.
        if ($grant) {
            $grant->update(['consumed_at' => now(), 'quiz_attempt_id' => $attempt->id]);
        }

        return view('student::portal.quizzes.take', [
            'quiz'      => $quiz,
            'attempt'   => $attempt,
            'questions' => $questions,
        ]);
    }

    /**
     * Grade a submitted attempt and persist per-question answers.
     */
    public function submit(Request $request, ModuleQuiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuiz($quiz);
        $this->authorizeAttempt($attempt, $quiz);

        // Idempotent: an already-graded attempt (double-submit, timer racing the
        // manual submit, back-button resubmit) just lands on its result.
        if ($attempt->completed_at !== null) {
            return redirect()->route('student.quizzes.result', [$quiz->id, $attempt->id]);
        }

        // Hidden field lists every presented question id, so skipped ones still
        // count toward the total. answers[<id>] holds the chosen letter, if any.
        $questionIds = collect($request->input('questions', []))->map('intval')->filter()->unique();
        $answers     = (array) $request->input('answers', []);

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
                    ['quiz_question_id' => $question->id],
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
    public function result(ModuleQuiz $quiz, QuizAttempt $attempt): View
    {
        $this->authorizeQuiz($quiz);
        $this->authorizeAttempt($attempt, $quiz);

        $attempt->load(['answers.question']);

        return view('student::portal.quizzes.result', [
            'quiz'    => $quiz,
            'attempt' => $attempt,
        ]);
    }

    /**
     * Ensure the logged-in student has an active enrolment in the quiz's course
     * and the quiz is published; 404 otherwise.
     */
    private function authorizeQuiz(ModuleQuiz $quiz): void
    {
        abort_unless($quiz->is_published, 404);

        $student = Auth::guard('student')->user();

        $enrolled = CourseEnrollment::where('student_id', $student->id)
            ->where('course_id', $quiz->course_id)
            ->active()
            ->exists();

        abort_unless($enrolled, 404);
    }

    private function authorizeAttempt(QuizAttempt $attempt, ModuleQuiz $quiz): void
    {
        $student = Auth::guard('student')->user();

        abort_unless(
            $attempt->module_quiz_id === $quiz->id && $attempt->student_id === $student->id,
            404
        );
    }

    /**
     * Decorate each quiz with the student's attempt count, best score and pass flag.
     */
    private function attachAttemptStats($quizzes, int $studentId): void
    {
        $attempts = QuizAttempt::where('student_id', $studentId)
            ->whereIn('module_quiz_id', $quizzes->pluck('id'))
            ->whereNotNull('completed_at')
            ->get()
            ->groupBy('module_quiz_id');

        // Quizzes for which the student currently holds an unconsumed retake grant.
        $grantedQuizIds = \Modules\Course\Models\QuizRetakeGrant::where('student_id', $studentId)
            ->whereIn('module_quiz_id', $quizzes->pluck('id'))
            ->unconsumed()
            ->pluck('module_quiz_id')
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
