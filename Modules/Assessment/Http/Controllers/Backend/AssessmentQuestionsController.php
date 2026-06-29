<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Course\Models\Course;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Models\AssessmentQuestion;

/**
 * Admin: manage the question bank of a single Assessment Test (quiz).
 * Questions can also be bulk-imported via the ImportLaserAssessmentBank command;
 * this gives a manual add / edit / delete surface per quiz.
 */
class AssessmentQuestionsController extends Controller
{
    /**
     * Manage page: the quiz's questions with inline add / edit / delete.
     */
    public function index(int $course, int $quiz): View
    {
        $courseModel = Course::findOrFail($course);

        $moduleQuiz = ModuleAssessment::with(['module', 'questions'])
            ->where('course_id', $courseModel->id)
            ->findOrFail($quiz);

        logUserAccess("Quiz Questions | Course: {$courseModel->id} | Quiz: {$moduleQuiz->id}");

        return view('assessment::backend.course-assessments.questions', [
            'course'        => $courseModel,
            'quiz'          => $moduleQuiz,
            'module_title'  => 'Courses',
            'module_name'   => 'courses',
            'module_icon'   => 'ti ti-clipboard-check',
            'module_action' => 'Show',
        ]);
    }

    public function store(Request $request, Course $course, ModuleAssessment $quiz): RedirectResponse
    {
        $this->guard($course, $quiz);

        $data = $this->validated($request);
        $data['position'] = (int) $quiz->questions()->max('position') + 1;

        $quiz->questions()->create($data);

        flash(__('course::text.question_created'))->success()->important();

        return back();
    }

    public function update(Request $request, Course $course, ModuleAssessment $quiz, AssessmentQuestion $question): RedirectResponse
    {
        $this->guard($course, $quiz, $question);

        $question->update($this->validated($request));

        flash(__('course::text.question_updated'))->success()->important();

        return back();
    }

    public function destroy(Course $course, ModuleAssessment $quiz, AssessmentQuestion $question): RedirectResponse
    {
        $this->guard($course, $quiz, $question);

        $question->delete();

        flash(__('course::text.question_deleted'))->success()->important();

        return back();
    }

    /**
     * Ensure the quiz belongs to the course (and the question to the quiz).
     */
    private function guard(Course $course, ModuleAssessment $quiz, ?AssessmentQuestion $question = null): void
    {
        abort_if($quiz->course_id !== $course->id, 404);
        abort_if($question && $question->module_assessment_id !== $quiz->id, 404);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'question'       => ['required', 'string'],
            'option_a'       => ['required', 'string'],
            'option_b'       => ['required', 'string'],
            'option_c'       => ['required', 'string'],
            'option_d'       => ['required', 'string'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'topic'          => ['nullable', 'string', 'max:255'],
            'difficulty'     => ['nullable', 'in:E,M,H'],
            'explanation'    => ['nullable', 'string'],
        ]);
    }
}
