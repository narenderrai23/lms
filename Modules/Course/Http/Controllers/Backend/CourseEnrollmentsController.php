<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Services\CourseEnrollmentsPayload;

/**
 * JSON endpoints for the "Enrolled Students" Vue island — enroll / unenroll
 * without a page reload. The Vue port of the old Livewire EnrollmentsManager.
 * Standalone per-enrollment CRUD (show/edit/update) still lives on
 * EnrollmentsController; this only backs the inline course-editor tab.
 */
class CourseEnrollmentsController extends Controller
{
    public function store(Request $request, int $course): JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $data = $request->validate([
            'student_id' => [
                'required',
                Rule::exists('students', 'id'),
                Rule::unique('course_enrollments', 'student_id')
                    ->where('course_id', $courseModel->id)
                    ->whereNull('deleted_at'),
            ],
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
        ], [
            'student_id.required' => 'Please choose a student.',
            'student_id.unique' => 'That student is already enrolled in this course.',
        ]);

        $enrollment = CourseEnrollment::create([
            'student_id' => $data['student_id'],
            'course_id' => $courseModel->id,
            'started_at' => $data['started_at'] ?: now()->toDateString(),
            'expires_at' => $data['expires_at'] ?: null,
            'status' => 1,
        ]);

        logUserAccess("Course Enrollment Store | Course: {$courseModel->id} | Enrollment: {$enrollment->id}");

        return response()->json([
            'notice' => 'Student enrolled.',
            'enrollments' => CourseEnrollmentsPayload::enrollments($courseModel),
            'availableStudents' => CourseEnrollmentsPayload::availableStudents($courseModel),
        ]);
    }

    public function destroy(int $course, int $enrollment): JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        CourseEnrollment::where('course_id', $courseModel->id)
            ->findOrFail($enrollment)
            ->delete();

        logUserAccess("Course Enrollment Destroy | Course: {$courseModel->id} | Enrollment: {$enrollment}");

        return response()->json([
            'notice' => 'Student unenrolled.',
            'enrollments' => CourseEnrollmentsPayload::enrollments($courseModel),
            'availableStudents' => CourseEnrollmentsPayload::availableStudents($courseModel),
        ]);
    }
}
