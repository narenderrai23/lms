<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Assessment\Models\AssessmentRetakeGrant;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Services\RetakePolicy;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;

/**
 * Admin manager for Assessment Test retakes across every course.
 *
 * Student-centric: one row per student enrolled in a course that has a published
 * Assessment Test. "Manage" opens an inline panel to grant a fresh retake or
 * revoke a pending one. Unlike the trainer portal's equivalent there is no
 * center scoping — the admin sees every student.
 *
 * Backs the Vue island in resources/js/backend/quiz-retakes.
 *
 * Authorization mirrors the Livewire component this replaced: the route requires
 * `view_courses`, while grant/revoke re-check `edit_courses` here, so a
 * read-only admin can look but not mutate.
 */
class QuizRetakesController extends Controller
{
    /** Render the host page for the island. */
    public function index(): View
    {
        logUserAccess('Assessment Retakes List');

        return view('course::backend.quiz-retakes.index', [
            'module_title' => __('course::text.assessment_retakes'),
            'module_icon' => 'ti ti-refresh',
            'payload' => [
                'rows' => $this->rowsFor(''),
                'canEdit' => Gate::allows('edit_courses'),
                'urls' => [
                    'rows' => route('backend.quiz-retakes.rows'),
                    // {student}/{grant} are placeholders the island substitutes.
                    'managed' => route('backend.quiz-retakes.managed', ['student' => '__ID__']),
                    'grant' => route('backend.quiz-retakes.grant'),
                    'revoke' => route('backend.quiz-retakes.revoke', ['grant' => '__ID__']),
                ],
                'labels' => $this->labels(),
            ],
        ]);
    }

    /** Rows for the live search box. */
    public function rows(Request $request): JsonResponse
    {
        return response()->json(['rows' => $this->rowsFor((string) $request->query('q', ''))]);
    }

    /** The inline "manage" panel for one student: their tests + grant history. */
    public function managed(int $student): JsonResponse
    {
        $model = Student::find($student);

        if (! $model) {
            return response()->json(['message' => __('Not found.')], 404);
        }

        $courseIds = CourseEnrollment::where('student_id', $model->id)
            ->pluck('course_id')->unique();

        $quizzes = ModuleAssessment::query()
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->with('course:id,title')
            ->get(['id', 'title', 'course_id'])
            ->sortBy(fn ($q) => ($q->course?->title ?? '').' '.$q->title)
            ->values()
            ->map(fn ($q) => [
                'id' => $q->id,
                'label' => trim(($q->course?->title ? $q->course->title.' — ' : '').$q->title),
            ])->all();

        $grants = AssessmentRetakeGrant::query()
            ->where('student_id', $model->id)
            ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['quiz:id,title,course_id', 'quiz.course:id,title'])
            ->latest('id')
            ->get()
            ->map(fn (AssessmentRetakeGrant $g) => [
                'id' => $g->id,
                'quizTitle' => $g->quiz?->title ?? '—',
                'courseTitle' => $g->quiz?->course?->title,
                'grantedByType' => $g->granted_by_type,
                'grantedByName' => $g->granted_by_name,
                'grantedOn' => $g->created_at?->format('d M Y, g:i A'),
                'note' => $g->note,
                'consumed' => $g->isConsumed(),
                'consumedAt' => $g->consumed_at?->format('d M Y, g:i A'),
            ])->all();

        return response()->json(['quizzes' => $quizzes, 'grants' => $grants]);
    }

    /** Grant a student a fresh retake of one Assessment Test. */
    public function grant(Request $request): JsonResponse
    {
        $this->authorizeEdit();

        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'quiz_id' => ['required', 'integer', 'exists:module_assessments,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'quiz_id.required' => __('course::text.select_assessment_test'),
        ]);

        $student = Student::findOrFail($data['student_id']);
        $quiz = ModuleAssessment::findOrFail($data['quiz_id']);

        // The student must be enrolled in the test's course. Returned as a
        // field error (not a 403) so it lands on the select, as it did before.
        $enrolled = CourseEnrollment::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->exists();

        if (! $enrolled) {
            return response()->json([
                'message' => __('course::text.student_not_enrolled'),
                'errors' => ['quiz_id' => [__('course::text.student_not_enrolled')]],
            ], 422);
        }

        $admin = Auth::user();

        RetakePolicy::grant(
            $quiz->id,
            $student->id,
            'admin',
            $admin?->id,
            $admin?->name,
            $data['note'] ?: null,
        );

        logUserAccess("Assessment Retake Grant | Quiz: {$quiz->id} | Student: {$student->id}");

        return response()->json(['notice' => __('course::text.retake_granted')]);
    }

    /** Revoke a pending retake. A consumed grant is history and cannot be undone. */
    public function revoke(int $grant): JsonResponse
    {
        $this->authorizeEdit();

        $model = AssessmentRetakeGrant::findOrFail($grant);

        abort_if($model->isConsumed(), 422, 'This retake has already been used.');

        $model->delete();

        logUserAccess("Assessment Retake Revoke | Grant: {$grant}");

        return response()->json(['notice' => __('course::text.retake_revoked')]);
    }

    /**
     * One row per student who could take an Assessment Test (enrolled in a course
     * with at least one published test), with their test + pending-retake counts.
     *
     * @return array<int, array<string, mixed>>
     */
    private function rowsFor(string $search): array
    {
        $quizzesByCourse = ModuleAssessment::query()
            ->where('is_published', true)
            ->get(['id', 'title', 'course_id'])
            ->groupBy('course_id');

        $courseIdsByStudent = CourseEnrollment::query()
            ->get(['student_id', 'course_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('course_id')->unique()->values());

        $pendingByStudent = AssessmentRetakeGrant::query()
            ->unconsumed()
            ->get(['id', 'student_id'])
            ->groupBy('student_id');

        $needle = trim(mb_strtolower($search));

        return Student::query()
            ->orderBy('name')
            ->get(['id', 'name', 'enrollment_number'])
            ->map(function (Student $student) use ($quizzesByCourse, $courseIdsByStudent, $pendingByStudent) {
                $courseIds = $courseIdsByStudent->get($student->id, collect());

                $testCount = $courseIds
                    ->flatMap(fn ($cid) => $quizzesByCourse->get($cid, collect()))
                    ->unique('id')
                    ->count();

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'enrollment_number' => $student->enrollment_number,
                    'tests' => $testCount,
                    'pending' => ($pendingByStudent->get($student->id)?->count()) ?? 0,
                ];
            })
            // Only students who actually have a test they could retake.
            ->filter(fn ($row) => $row['tests'] > 0)
            ->when($needle !== '', fn (Collection $c) => $c->filter(
                fn ($row) => str_contains(mb_strtolower($row['name'].' '.$row['enrollment_number']), $needle)
            ))
            ->values()
            ->all();
    }

    /**
     * Translated strings for the island — it has no i18n runtime, so everything
     * user-facing has to resolve through course::text here.
     *
     * @return array<string, string>
     */
    private function labels(): array
    {
        return [
            'title' => __('course::text.assessment_retakes'),
            'search_students' => __('course::text.search_students'),
            'help' => __('course::text.retakes_admin_help'),
            'no_students_match' => __('course::text.no_students_match'),
            'no_students_with_tests' => __('course::text.no_students_with_tests'),
            'student' => __('course::text.student'),
            'available_tests' => __('course::text.available_tests'),
            'pending_retakes' => __('course::text.pending_retakes'),
            'action' => __('course::text.action'),
            'manage_retakes' => __('course::text.manage_retakes'),
            'close' => __('Close'),
            'assessment_test' => __('course::text.assessment_test'),
            'select' => __('Select'),
            'note' => __('course::text.note'),
            'optional' => __('course::text.optional'),
            'retake_note_ph' => __('course::text.retake_note_ph'),
            'grant' => __('course::text.grant'),
            'retake_history' => __('course::text.retake_history'),
            'no_retakes_for_student' => __('course::text.no_retakes_for_student'),
            'granted_on' => __('course::text.granted_on'),
            'used_badge' => __('course::text.used_badge'),
            'pending_badge' => __('course::text.pending_badge'),
            'revoke' => __('course::text.revoke'),
            'confirm_revoke_retake' => __('course::text.confirm_revoke_retake'),
        ];
    }

    private function authorizeEdit(): void
    {
        abort_unless(Gate::allows('edit_courses'), 403);
    }
}
