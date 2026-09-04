<?php

namespace Modules\Course\Services;

use Illuminate\Support\Collection;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\CourseEnrollment;

/**
 * The single source of truth for "is this student eligible for their course
 * certificate?".
 *
 * The rule: every module complete (module-completion progress at 100%) AND, when
 * the course publishes a final exam, at least one passed attempt at it. A course
 * with no published final exam needs module completion alone.
 *
 * Note this is `progressPercent()` — the MODULE-completion percentage an admin
 * drives by hand — not the lesson-view percentage students see on their course
 * cards. The two rarely agree; see docs/Course_Completion_And_Expiry.md.
 *
 * Shared by the trainer certification screen (which issues certificates) and the
 * admin certificate report (which only reads), so the two can never drift apart.
 *
 * Built for lists: for() prefetches the final exams and passing attempts for a
 * whole page of enrollments in two queries, then evaluate() runs with no further
 * queries. Evaluating one enrollment is just a one-element collection.
 */
final class CertificateEligibility
{
    /**
     * @param  Collection<int, ModuleAssessment>  $finalExams  keyed by course_id
     * @param  Collection<string, AssessmentAttempt>  $passedAttempts  keyed "studentId-examId"
     */
    private function __construct(
        private readonly Collection $finalExams,
        private readonly Collection $passedAttempts,
    ) {}

    /**
     * Prefetch everything the given enrollments need, in two queries total.
     *
     * @param  Collection<int, CourseEnrollment>|iterable<CourseEnrollment>  $enrollments
     */
    public static function for(iterable $enrollments): self
    {
        $enrollments = $enrollments instanceof Collection ? $enrollments : collect($enrollments);

        $courseIds = $enrollments->pluck('course_id')->filter()->unique()->values();

        // A course's final exam is the published assessment with no module — the
        // module-level quizzes never count toward certification.
        $finalExams = $courseIds->isEmpty()
            ? collect()
            : ModuleAssessment::whereIn('course_id', $courseIds)
                ->whereNull('course_module_id')
                ->where('is_published', true)
                ->get()
                ->keyBy('course_id');

        $examIds = $finalExams->pluck('id')->values();
        $studentIds = $enrollments->pluck('student_id')->filter()->unique()->values();

        // Best passing attempt per (student, exam) — highest percentage wins, so
        // the certificate records the student's best result.
        $passedAttempts = ($examIds->isEmpty() || $studentIds->isEmpty())
            ? collect()
            : AssessmentAttempt::whereIn('module_assessment_id', $examIds)
                ->whereIn('student_id', $studentIds)
                ->where('passed', true)
                ->orderByDesc('percentage')
                ->get()
                ->groupBy(fn ($a) => $a->student_id.'-'.$a->module_assessment_id)
                ->map(fn ($group) => $group->first());

        return new self($finalExams, $passedAttempts);
    }

    /**
     * Evaluate one enrollment against the prefetched lookups.
     *
     * @return array{eligible: bool, progress: int, final_exam: ?ModuleAssessment, final_pct: ?float, passed_final: bool}
     */
    public function evaluate(CourseEnrollment $enrollment): array
    {
        $progress = $enrollment->progressPercent();

        $finalExam = $this->finalExams->get($enrollment->course_id);

        $passed = $finalExam
            ? $this->passedAttempts->get($enrollment->student_id.'-'.$finalExam->id)
            : null;

        return [
            'eligible' => $progress >= 100 && ($finalExam === null || $passed !== null),
            'progress' => $progress,
            'final_exam' => $finalExam,
            'final_pct' => $passed?->percentage !== null ? (float) $passed->percentage : null,
            'passed_final' => $passed !== null,
        ];
    }
}
