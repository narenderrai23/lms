<?php

namespace Modules\Course\Livewire;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;

/**
 * Livewire manager for the "Enrolled Students" tab — enroll / unenroll without
 * a page reload. (The standalone enrollment edit still lives on its own page.)
 */
class EnrollmentsManager extends Component
{
    public int $courseId;
    public ?string $notice = null;

    public bool $showEnroll = false;
    public ?int $studentId = null;
    public ?string $startedAt = null;
    public ?string $expiresAt = null;

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
    }

    #[Computed]
    public function course(): Course
    {
        $course = Course::with(['modules', 'enrollments.student'])->findOrFail($this->courseId);

        // progressPercent() reads $enrollment->course->modules; point each
        // enrollment's course relation at the already-loaded instance so it
        // isn't a (disabled) lazy load. Mirrors CoursesController@show.
        $course->enrollments->each(fn ($enrollment) => $enrollment->setRelation('course', $course));

        return $course;
    }

    #[Computed]
    public function availableStudents()
    {
        $enrolledIds = $this->course->enrollments->pluck('student_id')->all();

        return Student::whereNotIn('id', $enrolledIds)
            ->orderBy('name')
            ->get(['id', 'name', 'enrollment_number']);
    }

    public function enroll(): void
    {
        $data = $this->validate([
            'studentId' => [
                'required',
                Rule::exists('students', 'id'),
                Rule::unique('course_enrollments', 'student_id')
                    ->where('course_id', $this->courseId)
                    ->whereNull('deleted_at'),
            ],
            'startedAt' => ['nullable', 'date'],
            'expiresAt' => ['nullable', 'date', 'after_or_equal:startedAt'],
        ], [
            'studentId.required' => 'Please choose a student.',
            'studentId.unique'   => 'That student is already enrolled in this course.',
        ]);

        CourseEnrollment::create([
            'student_id' => $data['studentId'],
            'course_id'  => $this->courseId,
            'started_at' => $data['startedAt'] ?: now()->toDateString(),
            'expires_at' => $data['expiresAt'] ?: null,
            'status'     => 1,
        ]);

        $this->reset('studentId', 'startedAt', 'expiresAt', 'showEnroll');
        unset($this->course, $this->availableStudents);
        $this->notice = 'Student enrolled.';
    }

    public function unenroll(int $enrollmentId): void
    {
        CourseEnrollment::where('course_id', $this->courseId)
            ->findOrFail($enrollmentId)
            ->delete();

        unset($this->course, $this->availableStudents);
        $this->notice = 'Student unenrolled.';
    }

    public function render()
    {
        return view('course::livewire.enrollments-manager', [
            'course'            => $this->course,
            'availableStudents' => $this->availableStudents,
        ]);
    }
}
