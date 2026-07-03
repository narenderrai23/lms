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
        // Published Assessment Tests, grouped by the course they belong to so we
        // can offer each student only the tests for courses they're enrolled in.
        $quizzesByCourse = ModuleAssessment::with('course:id,title')
            ->where('is_published', true)
            ->get()
            ->sortBy(fn ($q) => ($q->course?->title ?? '').' '.$q->title)
            ->groupBy('course_id');

        // student_id => [enrolled course_ids]
        $courseIdsByStudent = CourseEnrollment::query()
            ->get(['student_id', 'course_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('course_id')->unique()->values());

        // Outstanding (unconsumed) grants, grouped per student for the modal.
        $grantsByStudent = AssessmentRetakeGrant::with(['quiz:id,title,course_id', 'quiz.course:id,title'])
            ->unconsumed()
            ->latest('id')
            ->get()
            ->groupBy('student_id');

        // Build one row per student, carrying the Assessment Tests available to
        // them and their pending grants — the modal is populated from these.
        $students = Student::orderBy('name')
            ->get(['id', 'name', 'enrollment_number'])
            ->map(function (Student $student) use ($quizzesByCourse, $courseIdsByStudent, $grantsByStudent) {
                $courseIds = $courseIdsByStudent->get($student->id, collect());

                $quizzes = $courseIds
                    ->flatMap(fn ($cid) => $quizzesByCourse->get($cid, collect()))
                    ->sortBy(fn ($q) => ($q->course?->title ?? '').' '.$q->title)
                    ->values()
                    ->map(fn ($q) => [
                        'id'    => $q->id,
                        'label' => trim(($q->course?->title ? $q->course->title.' — ' : '').$q->title),
                    ]);

                $grants = ($grantsByStudent->get($student->id) ?? collect())
                    ->map(fn ($g) => [
                        'id'              => $g->id,
                        'quiz'            => $g->quiz?->title ?? '—',
                        'course'          => $g->quiz?->course?->title ?? '',
                        'granted_by_type' => $g->granted_by_type,
                        'granted_by'      => $g->granted_by_name,
                        'granted_on'      => $g->created_at?->format('d M Y, g:i A'),
                        'note'            => $g->note,
                        'revoke_url'      => route('trainer.retakes.destroy', $g->id),
                    ])
                    ->values();

                return [
                    'id'                => $student->id,
                    'name'              => $student->name,
                    'enrollment_number' => $student->enrollment_number,
                    'quizzes'           => $quizzes,
                    'grants'            => $grants,
                ];
            })
            // Only students who have at least one Assessment Test they could retake.
            ->filter(fn ($row) => $row['quizzes']->isNotEmpty())
            ->values();

        return view('trainer::portal.retakes.index', compact('students'));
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
