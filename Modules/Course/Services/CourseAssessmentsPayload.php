<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;

/**
 * Builds the plain-array state the "Assessment Tests" Vue island renders from —
 * the Vue counterpart of the old Livewire AssessmentsManager render(). Carries
 * the quiz table rows (module-scoped + course-level), the summary tiles, the
 * module list (with a has-quiz flag, for the scope dropdown + coverage) and the
 * edit/create permission flag.
 *
 * Used by the assessments host tab (for($course)) and by
 * CourseAssessmentsController, which returns assessments($course) after a mutation.
 */
class CourseAssessmentsPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Course $course): array
    {
        $course = self::load($course);
        $user = Auth::user();

        return [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
            ],
            'urls' => [
                'quizStore' => route('backend.courses.quizzes.store', $course->id),
            ],
            'can' => [
                'edit' => (bool) $user?->can('edit_courses'),
            ],
            'modules' => $course->modules->map(fn (CourseModule $m) => [
                'id' => $m->id,
                'position' => $m->position,
                'title' => $m->title,
                'hasQuiz' => (bool) $m->quiz,
            ])->values()->all(),
            'assessments' => self::assessmentList($course),
            'summary' => self::summary($course),
        ];
    }

    /**
     * Just the quiz rows — returned after a mutation so the island can swap state.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function assessments(Course $course): array
    {
        return self::assessmentList(self::load($course));
    }

    /** Summary tiles — returned alongside the rows so the counts refresh too. */
    public static function summaryFor(Course $course): array
    {
        return self::summary(self::load($course));
    }

    private static function load(Course $course): Course
    {
        return Course::with([
            'modules' => fn ($q) => $q->orderBy('position'),
            'modules.quiz' => fn ($q) => $q->withCount('questions'),
            'quizzes' => fn ($q) => $q->withCount('questions'),
        ])->findOrFail($course->id);
    }

    /**
     * Module-scoped quizzes (in module order) followed by course-level ones.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function assessmentList(Course $course): array
    {
        $rows = [];

        foreach ($course->modules as $module) {
            if ($module->quiz) {
                $rows[] = self::row($course, $module->quiz, $module);
            }
        }

        foreach ($course->quizzes->whereNull('course_module_id') as $quiz) {
            $rows[] = self::row($course, $quiz, null);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Course $course, ModuleAssessment $quiz, ?CourseModule $module): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'scope' => $module ? 'module' : 'course',
            'moduleId' => $quiz->course_module_id,
            'moduleLabel' => $module ? $module->position.'. '.$module->title : null,
            'questionsCount' => $quiz->questions_count,
            'perAttempt' => $quiz->question_count
                ? min($quiz->question_count, $quiz->questions_count)
                : $quiz->questions_count,
            'passPercentage' => (int) $quiz->pass_percentage,
            'questionCount' => $quiz->question_count,
            'timeLimit' => $quiz->time_limit_minutes,
            'instructions' => $quiz->instructions,
            'isPublished' => (bool) $quiz->is_published,
            'shuffleQuestions' => (bool) $quiz->shuffle_questions,
            'shuffleOptions' => (bool) $quiz->shuffle_options,
            'questionsUrl' => route('backend.courses.quizzes.questions.index', [$course->id, $quiz->id]),
            'updateUrl' => route('backend.courses.quizzes.update', [$course->id, $quiz->id]),
            'deleteUrl' => route('backend.courses.quizzes.destroy', [$course->id, $quiz->id]),
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function summary(Course $course): array
    {
        $moduleQuizzes = $course->modules->filter(fn (CourseModule $m) => $m->quiz)->map(fn (CourseModule $m) => $m->quiz);
        $finalQuizzes = $course->quizzes->whereNull('course_module_id');
        $all = $moduleQuizzes->concat($finalQuizzes);

        $perAttempt = $all->sum(fn (ModuleAssessment $q) => $q->question_count
            ? min($q->question_count, $q->questions_count)
            : $q->questions_count);

        return [
            'testCount' => $all->count(),
            'totalQuestions' => (int) $all->sum('questions_count'),
            'perAttempt' => (int) $perAttempt,
            'moduleQuizCount' => $moduleQuizzes->count(),
            'moduleCount' => $course->modules->count(),
            'noQuizCount' => $course->modules->filter(fn (CourseModule $m) => ! $m->quiz)->count(),
        ];
    }
}
