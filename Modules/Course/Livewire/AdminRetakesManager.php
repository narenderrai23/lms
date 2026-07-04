<?php

namespace Modules\Course\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Assessment\Models\AssessmentRetakeGrant;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Services\RetakePolicy;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;

/**
 * Full-page admin manager for Assessment Test retakes across every course.
 *
 * Student-centric, mirroring the trainer portal's retakes screen: one row per
 * student enrolled in a course that has a published Assessment Test. "Manage"
 * expands an inline panel to grant a fresh retake or revoke a pending one —
 * all without a page reload. Unlike the trainer view there is no center
 * scoping: the admin sees every student.
 *
 * Viewing is gated by `view_courses` at the route; the grant / revoke actions
 * re-check `edit_courses` inside the component.
 */
class AdminRetakesManager extends Component
{
    /** Inline success feedback (rendered in-component; the layout flash include
     *  does not re-render on an in-place Livewire update). */
    public ?string $notice = null;

    /** Live student search (name / enrolment number), kept in the URL. */
    #[Url(as: 'q', history: true, keep: false)]
    public string $search = '';

    // --- Inline "manage" panel (one student open at a time) ---------------
    public ?int $managingStudentId = null;
    public ?int $gQuizId = null;
    public ?string $gNote = null;

    // ---------------------------------------------------------------------
    // Data
    // ---------------------------------------------------------------------
    /**
     * One row per student who can take an Assessment Test (enrolled in a course
     * with at least one published test), with their available-test and pending
     * retake counts. Filtered by the search box.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function rows()
    {
        // Published Assessment Tests, grouped by the course they belong to.
        $quizzesByCourse = ModuleAssessment::query()
            ->where('is_published', true)
            ->get(['id', 'title', 'course_id'])
            ->groupBy('course_id');

        // student_id => [enrolled course_ids]
        $courseIdsByStudent = CourseEnrollment::query()
            ->get(['student_id', 'course_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('course_id')->unique()->values());

        // Outstanding (unconsumed) grants, counted per student.
        $pendingByStudent = AssessmentRetakeGrant::query()
            ->unconsumed()
            ->get(['id', 'student_id'])
            ->groupBy('student_id');

        $search = trim(mb_strtolower($this->search));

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
                    'id'                => $student->id,
                    'name'              => $student->name,
                    'enrollment_number' => $student->enrollment_number,
                    'tests'             => $testCount,
                    'pending'           => ($pendingByStudent->get($student->id)?->count()) ?? 0,
                ];
            })
            // Only students who actually have a test they could retake.
            ->filter(fn ($row) => $row['tests'] > 0)
            ->when($search !== '', fn ($c) => $c->filter(
                fn ($row) => str_contains(mb_strtolower($row['name'].' '.$row['enrollment_number']), $search)
            ))
            ->values();
    }

    /**
     * The student whose "manage" panel is open, with their available tests and
     * full grant history. Null when no panel is open.
     */
    #[Computed]
    public function managed(): ?array
    {
        if (! $this->managingStudentId) {
            return null;
        }

        $student = Student::find($this->managingStudentId);
        if (! $student) {
            return null;
        }

        $courseIds = CourseEnrollment::where('student_id', $student->id)
            ->pluck('course_id')->unique();

        $quizzes = ModuleAssessment::query()
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->with('course:id,title')
            ->get(['id', 'title', 'course_id'])
            ->sortBy(fn ($q) => ($q->course?->title ?? '').' '.$q->title)
            ->values()
            ->map(fn ($q) => [
                'id'    => $q->id,
                'label' => trim(($q->course?->title ? $q->course->title.' — ' : '').$q->title),
            ]);

        $grants = AssessmentRetakeGrant::query()
            ->where('student_id', $student->id)
            ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['quiz:id,title,course_id', 'quiz.course:id,title'])
            ->latest('id')
            ->get();

        return [
            'student' => $student,
            'quizzes' => $quizzes,
            'grants'  => $grants,
        ];
    }

    // ---------------------------------------------------------------------
    // Actions
    // ---------------------------------------------------------------------
    public function manage(int $studentId): void
    {
        $this->reset('gQuizId', 'gNote');
        $this->resetErrorBag();
        $this->managingStudentId = $studentId;
    }

    public function closeManage(): void
    {
        $this->reset('managingStudentId', 'gQuizId', 'gNote');
        $this->resetErrorBag();
    }

    public function grant(): void
    {
        $this->authorizeEdit();

        $student = Student::findOrFail((int) $this->managingStudentId);

        $this->validate([
            'gQuizId' => ['required', 'integer', 'exists:module_assessments,id'],
            'gNote'   => ['nullable', 'string', 'max:255'],
        ], [
            'gQuizId.required' => __('course::text.select_assessment_test'),
        ]);

        $quiz = ModuleAssessment::findOrFail((int) $this->gQuizId);

        // The student must be enrolled in the test's course.
        $enrolled = CourseEnrollment::where('course_id', $quiz->course_id)
            ->where('student_id', $student->id)
            ->exists();

        if (! $enrolled) {
            $this->addError('gQuizId', __('course::text.student_not_enrolled'));

            return;
        }

        $admin = Auth::user();

        RetakePolicy::grant(
            $quiz->id,
            $student->id,
            'admin',
            $admin?->id,
            $admin?->name,
            $this->gNote ?: null,
        );

        logUserAccess("Assessment Retake Grant | Quiz: {$quiz->id} | Student: {$student->id}");

        $this->reset('gQuizId', 'gNote');
        unset($this->rows, $this->managed);
        $this->notice = __('course::text.retake_granted');
    }

    public function revoke(int $grantId): void
    {
        $this->authorizeEdit();

        $grant = AssessmentRetakeGrant::findOrFail($grantId);

        // Only an unconsumed grant can be revoked — a used one is history.
        abort_if($grant->isConsumed(), 422, 'This retake has already been used.');

        $grant->delete();

        logUserAccess("Assessment Retake Revoke | Grant: {$grantId}");

        unset($this->rows, $this->managed);
        $this->notice = __('course::text.retake_revoked');
    }

    private function authorizeEdit(): void
    {
        abort_unless(Gate::allows('edit_courses'), 403);
    }

    public function render()
    {
        return view('course::livewire.admin-retakes-manager')
            ->extends('backend.layouts.app')
            ->section('content')
            ->title(__('course::text.assessment_retakes'));
    }
}
