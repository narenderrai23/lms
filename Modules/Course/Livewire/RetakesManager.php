<?php

namespace Modules\Course\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Assessment\Models\AssessmentRetakeGrant;
use Modules\Assessment\Services\RetakePolicy;
use Modules\Course\Models\Course;

/**
 * Livewire manager for the "Assessment Test retakes" card — grant / revoke a
 * retake for an enrolled student without a page reload.
 */
class RetakesManager extends Component
{
    public int $courseId;
    public ?string $notice = null;

    public ?int $quizId = null;
    public ?int $gStudentId = null;
    public ?string $gNote = null;

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
    }

    #[Computed]
    public function course(): Course
    {
        return Course::with(['quizzes', 'enrollments.student'])->findOrFail($this->courseId);
    }

    #[Computed]
    public function grants()
    {
        return AssessmentRetakeGrant::with(['student:id,name,enrollment_number', 'quiz:id,title'])
            ->whereIn('module_assessment_id', $this->course->quizzes->pluck('id'))
            ->unconsumed()
            ->latest('id')
            ->get();
    }

    public function grant(): void
    {
        $data = $this->validate([
            'quizId' => [
                'required',
                Rule::exists('module_assessments', 'id')->where('course_id', $this->courseId),
            ],
            'gStudentId' => [
                'required',
                Rule::exists('course_enrollments', 'student_id')->where('course_id', $this->courseId),
            ],
            'gNote' => ['nullable', 'string', 'max:255'],
        ], [
            'quizId.required'     => 'Please choose an assessment test.',
            'gStudentId.required' => 'Please choose a student.',
        ]);

        $admin = Auth::user();

        RetakePolicy::grant(
            (int) $data['quizId'],
            (int) $data['gStudentId'],
            'admin',
            $admin?->id,
            $admin?->name,
            $data['gNote'] ?? null,
        );

        $this->reset('quizId', 'gStudentId', 'gNote');
        unset($this->grants);
        $this->notice = __('course::text.retake_granted');
    }

    public function revoke(int $grantId): void
    {
        $grant = AssessmentRetakeGrant::whereIn('module_assessment_id', $this->course->quizzes->pluck('id'))
            ->findOrFail($grantId);

        abort_if($grant->isConsumed(), 422, 'This retake has already been used.');

        $grant->delete();

        unset($this->grants);
        $this->notice = __('course::text.retake_revoked');
    }

    public function render()
    {
        return view('course::livewire.retakes-manager', [
            'course' => $this->course,
            'grants' => $this->grants,
        ]);
    }
}
