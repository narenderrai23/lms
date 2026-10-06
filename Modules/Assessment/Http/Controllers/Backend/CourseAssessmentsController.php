<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Course;
use Modules\Course\Services\CourseAssessmentsPayload;

/**
 * Admin: create / update / delete Assessment Tests (quizzes) attached to a
 * course module or to the course itself (Final Exam, course_module_id null).
 */
class CourseAssessmentsController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request, $course);

        $course->quizzes()->create($data);

        if ($request->expectsJson()) {
            return $this->json($course, __('course::text.quiz_created'));
        }

        flash(__('course::text.quiz_created'))->success()->important();

        return redirect()->route('backend.courses.show', $course->id);
    }

    public function update(Request $request, Course $course, ModuleAssessment $quiz): RedirectResponse|JsonResponse
    {
        abort_if($quiz->course_id !== $course->id, 404);

        $quiz->update($this->validated($request, $course, $quiz));

        if ($request->expectsJson()) {
            return $this->json($course, __('course::text.quiz_updated'));
        }

        flash(__('course::text.quiz_updated'))->success()->important();

        return redirect()->route('backend.courses.show', $course->id);
    }

    public function destroy(Request $request, Course $course, ModuleAssessment $quiz): RedirectResponse|JsonResponse
    {
        abort_if($quiz->course_id !== $course->id, 404);

        $quiz->delete();

        if ($request->expectsJson()) {
            return $this->json($course, __('course::text.quiz_deleted'));
        }

        flash(__('course::text.quiz_deleted'))->success()->important();

        return redirect()->route('backend.courses.show', $course->id);
    }

    /** Refreshed assessments payload for the Vue island after a mutation. */
    private function json(Course $course, string $notice): JsonResponse
    {
        return response()->json([
            'notice' => $notice,
            'assessments' => CourseAssessmentsPayload::assessments($course),
            'summary' => CourseAssessmentsPayload::summaryFor($course),
        ]);
    }

    /**
     * Validate and normalise the quiz form. A module may hold at most one quiz
     * (course_module_id is uniquely indexed), so the scope is checked against
     * the modules belonging to this course, excluding the quiz being edited.
     */
    private function validated(Request $request, Course $course, ?ModuleAssessment $quiz = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_module_id' => [
                'nullable',
                Rule::exists('course_modules', 'id')->where('course_id', $course->id),
                Rule::unique('module_assessments', 'course_module_id')
                    ->ignore($quiz?->id)
                    ->whereNull('deleted_at'),
            ],
            'instructions' => ['nullable', 'string'],
            'pass_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'question_count' => ['nullable', 'integer', 'min:1'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        // At most one course-wise (final) assessment per course.
        if ($data['course_module_id'] === null) {
            $finalExists = $course->quizzes()
                ->whereNull('course_module_id')
                ->when($quiz, fn ($q) => $q->where('id', '!=', $quiz->id))
                ->exists();

            if ($finalExists) {
                throw ValidationException::withMessages([
                    'course_module_id' => __('This course already has a final assessment.'),
                ]);
            }
        }

        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_options'] = $request->boolean('shuffle_options');
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
