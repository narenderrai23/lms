<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Batch;
use Modules\Course\Models\ClassAttendance;
use Modules\Course\Models\ClassSession;
use Modules\Course\Models\CourseEnrollment;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: monitor each student's journey through their course —
 * module-by-module progress, assessment attempts and class attendance.
 */
class StudentJourneyController extends Controller
{
    use ScopesToTrainer;

    /**
     * All enrollments of students at the trainer's centers, with progress.
     */
    public function index(): View
    {
        $centerIds = $this->centerIds();

        $enrollments = CourseEnrollment::with([
                'student:id,name,enrollment_number,center_id',
                'course:id,title',
                'course.modules:id,course_id,position,requires_trainer_approval',
            ])
            ->whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->latest('id')
            ->get()
            ->map(function (CourseEnrollment $e) {
                $e->progress_percent = $e->progressPercent();
                $e->modules_total    = $e->course?->modules->count() ?? 0;

                return $e;
            });

        return view('trainer::portal.journey.index', compact('enrollments'));
    }

    /**
     * One enrollment's detailed journey.
     */
    public function show(int $enrollment): View
    {
        $centerIds  = $this->centerIds();
        $enrollment = CourseEnrollment::with([
                'student:id,name,enrollment_number,center_id,preferred_language',
                'course:id,title',
                'course.modules',
            ])->findOrFail($enrollment);

        abort_unless(in_array((int) $enrollment->student?->center_id, $centerIds, true), 403);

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

        // Class attendance for this student across the course's sessions.
        $courseBatchIds  = Batch::where('course_id', $enrollment->course_id)
            ->whereIn('center_id', $centerIds)
            ->pluck('id');
        $courseSessionIds = ClassSession::whereIn('batch_id', $courseBatchIds)->pluck('id');

        $attendance = ClassAttendance::where('student_id', $enrollment->student_id)
            ->whereIn('class_session_id', $courseSessionIds)
            ->get()
            ->groupBy('status')
            ->map->count();

        return view('trainer::portal.journey.show', [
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
