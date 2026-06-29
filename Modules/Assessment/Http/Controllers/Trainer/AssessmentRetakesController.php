<?php

namespace Modules\Assessment\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Course\Models\CourseEnrollment;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Models\AssessmentRetakeGrant;
use Modules\Assessment\Services\RetakePolicy;
use Modules\Student\Models\Student;

/**
 * Trainer portal: grant / revoke Assessment Test retakes.
 */
class AssessmentRetakesController extends Controller
{
    public function index(): View
    {
        $quizzes = ModuleAssessment::with('course:id,title')
            ->where('is_published', true)
            ->get()
            ->sortBy(fn ($q) => ($q->course?->title ?? '').' '.$q->title)
            ->values();

        $students = Student::orderBy('name')->get(['id', 'name', 'enrollment_number']);

        $grants = AssessmentRetakeGrant::with(['student:id,name,enrollment_number', 'quiz:id,title,course_id', 'quiz.course:id,title'])
            ->unconsumed()
            ->latest('id')
            ->get();

        return view('trainer::portal.retakes.index', compact('quizzes', 'students', 'grants'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'module_assessment_id' => ['required', 'exists:module_assessments,id'],
            'student_id'     => ['required', 'exists:students,id'],
            'note'           => ['nullable', 'string', 'max:255'],
        ]);

        $quiz = ModuleAssessment::findOrFail($data['module_assessment_id']);

        // The student must be enrolled in the quiz's course.
        $enrolled = CourseEnrollment::where('course_id', $quiz->course_id)
            ->where('student_id', $data['student_id'])
            ->exists();

        if (! $enrolled) {
            flash(__('course::text.student_not_enrolled'))->error();

            return back();
        }

        $trainer = Auth::guard('trainer')->user();

        RetakePolicy::grant(
            $quiz->id,
            (int) $data['student_id'],
            'trainer',
            $trainer?->id,
            $trainer?->name,
            $data['note'] ?? null,
        );

        flash(__('course::text.retake_granted'))->success();

        return back();
    }

    public function destroy(AssessmentRetakeGrant $grant): RedirectResponse
    {
        abort_if($grant->isConsumed(), 422, 'This retake has already been used.');

        $grant->delete();

        flash(__('course::text.retake_revoked'))->success();

        return back();
    }
}
