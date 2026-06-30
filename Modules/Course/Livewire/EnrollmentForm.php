<?php

namespace Modules\Course\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;

/**
 * Livewire-driven "enroll a student" form. Mirrors the validation and redirect
 * behaviour of EnrollmentsController@store, but validates reactively — most
 * notably the composite (student, course) uniqueness check, which surfaces the
 * "already enrolled" message as soon as both fields are chosen, before submit.
 */
class EnrollmentForm extends Component
{
    public ?int $student_id = null;

    public ?int $course_id = null;

    public ?string $started_at = null;

    public ?string $expires_at = null;

    public int $status = 1;

    /** Where to return after a successful save (course|student|students|null). */
    public ?string $redirectHint = null;

    /**
     * The inline "enroll" panels pass ?student_id=/?course_id= to pre-select, and
     * ?redirect= to control where a successful save lands.
     */
    public function mount(?int $student_id = null, ?int $course_id = null, ?string $redirect = null): void
    {
        $this->student_id = $student_id;
        $this->course_id = $course_id;
        $this->redirectHint = $redirect;
        $this->started_at = now()->toDateString();
    }

    /**
     * Same rules as StoreEnrollmentRequest, including the composite-uniqueness
     * guard so a student cannot be enrolled in the same course twice.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'student_id' => [
                'required', 'integer', 'exists:students,id',
                Rule::unique('course_enrollments')->where(
                    fn ($q) => $q->where('course_id', $this->course_id)
                ),
            ],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', 'integer', 'in:0,1,2,3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'student_id.unique' => __('This student is already enrolled in the selected course.'),
        ];
    }

    /**
     * Validate each field as it changes. The duplicate-enrollment rule depends on
     * both student and course, so changing the course re-checks the student too.
     */
    public function updated(string $field): void
    {
        $this->validateOnly($field);

        if ($field === 'course_id' && $this->student_id) {
            $this->validateOnly('student_id');
        }
    }

    public function save()
    {
        $data = $this->validate();

        $enrollment = DB::transaction(fn () => CourseEnrollment::create($data));

        flash("New 'Enrollment' Added")->success()->important();

        logUserAccess('Enrollments Store | Id: '.$enrollment->id);

        return match ($this->redirectHint) {
            'course' => $this->redirectRoute('backend.courses.show', $enrollment->course_id),
            'student' => $this->redirectRoute('backend.students.show', $enrollment->student_id),
            'students' => $this->redirectRoute('backend.students.index'),
            default => $this->redirectRoute('backend.enrollments.show', $enrollment->id),
        };
    }

    public function render()
    {
        return view('course::livewire.enrollment-form', [
            'students' => Student::orderBy('name')->get(['id', 'name', 'enrollment_number']),
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'statuses' => CourseEnrollment::statuses(),
        ]);
    }
}
