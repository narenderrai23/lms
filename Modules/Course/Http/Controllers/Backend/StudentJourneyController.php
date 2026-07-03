<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Batch;
use Modules\Course\Models\ClassAttendance;
use Modules\Course\Models\ClassSession;
use Modules\Course\Models\CourseEnrollment;

/**
 * Admin backend: monitor every student's journey through their course —
 * module-by-module progress, assessment attempts and class attendance.
 *
 * This is the admin-wide counterpart of the trainer portal's Monitor Students
 * screen (Modules\Trainer\Http\Controllers\Portal\StudentJourneyController).
 * The admin sees every enrollment across all centers — there is no scoping.
 * Access is gated at the route level (view_courses).
 */
class StudentJourneyController extends Controller
{
    /**
     * List every enrollment, newest first, with live progress and an optional
     * search over the student's name / enrollment number and the course title.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $enrollments = CourseEnrollment::query()
            ->with([
                'student:id,name,enrollment_number,center_id',
                'student.center:id,name',
                'course:id,title',
                'course.modules:id,course_id,position,requires_trainer_approval',
            ])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereHas('student', fn ($s) => $s
                            ->where('name', 'like', "%{$q}%")
                            ->orWhere('enrollment_number', 'like', "%{$q}%"))
                        ->orWhereHas('course', fn ($c) => $c->where('title', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(function (CourseEnrollment $e) {
                $e->progress_percent = $e->progressPercent();
                $e->modules_total    = $e->course?->modules->count() ?? 0;

                return $e;
            });

        logUserAccess('Student Journey List');

        return view('course::backend.journey.index', compact('enrollments', 'q'));
    }

    /**
     * One enrollment's detailed journey (no center scoping — admin sees all).
     */
    public function show(int $enrollment): View
    {
        $enrollment = CourseEnrollment::with([
            'student:id,name,enrollment_number,center_id',
            'student.center:id,name',
            'course:id,title',
            'course.modules',
        ])->findOrFail($enrollment);

        // Module-by-module progress (mirrors the sequential-unlock rule).
        $completions = $enrollment->moduleCompletions()->get()->keyBy('course_module_id');

        $modules = ($enrollment->course?->modules ?? collect())->map(function ($m) use ($enrollment, $completions) {
            $completion = $completions->get($m->id);
            $m->is_completed      = (bool) ($completion?->completed_at);
            $m->trainer_approved  = (bool) ($completion?->trainer_approved);
            $m->manually_unlocked = (bool) ($completion?->manually_unlocked);
            $m->unlocked          = $enrollment->isModuleUnlocked($m);

            return $m;
        });

        // Assessment attempts for this course's published quizzes, by this student.
        $quizIds = ModuleAssessment::where('course_id', $enrollment->course_id)
            ->where('is_published', true)
            ->pluck('id');

        $attempts = AssessmentAttempt::with('quiz:id,title,course_module_id,pass_percentage')
            ->where('student_id', $enrollment->student_id)
            ->whereIn('module_assessment_id', $quizIds)
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get();

        // Class attendance for this student across the course's sessions (all centers).
        $courseSessionIds = ClassSession::whereIn(
            'batch_id',
            Batch::where('course_id', $enrollment->course_id)->pluck('id')
        )->pluck('id');

        $attendance = ClassAttendance::where('student_id', $enrollment->student_id)
            ->whereIn('class_session_id', $courseSessionIds)
            ->get()
            ->groupBy('status')
            ->map->count();

        logUserAccess('Student Journey Detail');

        return view('course::backend.journey.show', [
            'enrollment'      => $enrollment,
            'modules'         => $modules,
            'attempts'        => $attempts,
            'progressPercent' => $enrollment->progressPercent(),
            'attendance'      => [
                'present' => (int) ($attendance[1] ?? 0),
                'absent'  => (int) ($attendance[0] ?? 0),
                'late'    => (int) ($attendance[2] ?? 0),
            ],
        ]);
    }
}
