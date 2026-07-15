<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;

/**
 * Builds the plain-array state the "Enrolled Students" Vue island renders from —
 * the Vue counterpart of the old Livewire EnrollmentsManager render(). Carries
 * the enrolled list (with progress + status), the students still available to
 * enroll, the add/delete permission flags and the action URLs.
 *
 * Used by the enrollments host tab (for($course)) and by CourseEnrollmentsController,
 * which returns the enrollments + availableStudents after every mutation.
 */
class CourseEnrollmentsPayload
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
                'enrollStore' => route('backend.courses.enrollments.store', $course->id),
            ],
            'can' => [
                'add' => (bool) $user?->can('add_enrollments'),
                'delete' => (bool) $user?->can('delete_enrollments'),
            ],
            'enrollments' => self::enrollmentList($course),
            'availableStudents' => self::studentList($course),
        ];
    }

    /**
     * The enrolled list — returned after a mutation so the island can swap state.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function enrollments(Course $course): array
    {
        return self::enrollmentList(self::load($course));
    }

    /**
     * Students not yet enrolled in the course (for the enroll dropdown).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function availableStudents(Course $course): array
    {
        return self::studentList(self::load($course));
    }

    private static function load(Course $course): Course
    {
        $course = Course::with([
            'modules',
            'enrollments.student',
            'enrollments.moduleCompletions',
        ])->findOrFail($course->id);

        // progressPercent() reads $enrollment->course->modules; point each
        // enrollment's course relation at the already-loaded instance so it isn't
        // a (disabled) lazy load. Mirrors CoursesController@show.
        $course->enrollments->each(fn (CourseEnrollment $e) => $e->setRelation('course', $course));

        return $course;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function enrollmentList(Course $course): array
    {
        return $course->enrollments->map(fn (CourseEnrollment $e) => [
            'id' => $e->id,
            'studentName' => $e->student?->name ?? '—',
            'enrollmentNumber' => $e->student?->enrollment_number,
            'initial' => strtoupper(mb_substr($e->student?->name ?? '?', 0, 1)),
            'statusLabel' => $e->status_label,
            'progressPercent' => $e->progressPercent(),
            'showUrl' => route('backend.enrollments.show', $e->id),
            'unenrollUrl' => route('backend.courses.enrollments.destroy', [$course->id, $e->id]),
        ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function studentList(Course $course): array
    {
        $enrolledIds = $course->enrollments->pluck('student_id')->all();

        return Student::whereNotIn('id', $enrolledIds)
            ->orderBy('name')
            ->get(['id', 'name', 'enrollment_number'])
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'enrollmentNumber' => $s->enrollment_number,
            ])->all();
    }
}
