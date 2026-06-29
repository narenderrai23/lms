<?php

namespace Modules\Assessment\Services;

use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\AssessmentRetakeGrant;

/**
 * Decides whether a student may (re)take an Assessment Test.
 *
 * Rule: the first completed attempt is free. Every subsequent attempt is a
 * "retake" and requires an unconsumed {@see AssessmentRetakeGrant}, which is spent
 * when the retake starts.
 */
class RetakePolicy
{
    /** Completed attempts a student has made on a quiz. */
    public static function completedAttempts(int $quizId, int $studentId): int
    {
        return AssessmentAttempt::where('module_assessment_id', $quizId)
            ->where('student_id', $studentId)
            ->whereNotNull('completed_at')
            ->count();
    }

    /** True once the student has at least one completed attempt (so the next is a retake). */
    public static function isRetake(int $quizId, int $studentId): bool
    {
        return self::completedAttempts($quizId, $studentId) > 0;
    }

    /** The oldest unconsumed retake grant for this student+quiz, if any. */
    public static function pendingGrant(int $quizId, int $studentId): ?AssessmentRetakeGrant
    {
        return AssessmentRetakeGrant::where('module_assessment_id', $quizId)
            ->where('student_id', $studentId)
            ->unconsumed()
            ->orderBy('id')
            ->first();
    }

    /** A student may start if it's their first attempt, or they hold a pending grant. */
    public static function canStart(int $quizId, int $studentId): bool
    {
        return ! self::isRetake($quizId, $studentId)
            || self::pendingGrant($quizId, $studentId) !== null;
    }

    /**
     * Grant a retake. Idempotent: returns the existing pending grant if one is
     * already outstanding rather than stacking duplicates.
     */
    public static function grant(
        int $quizId,
        int $studentId,
        string $byType,
        ?int $byId,
        ?string $byName,
        ?string $note = null
    ): AssessmentRetakeGrant {
        $existing = self::pendingGrant($quizId, $studentId);
        if ($existing) {
            return $existing;
        }

        return AssessmentRetakeGrant::create([
            'module_assessment_id'  => $quizId,
            'student_id'      => $studentId,
            'granted_by_type' => $byType,
            'granted_by_id'   => $byId,
            'granted_by_name' => $byName,
            'note'            => $note,
        ]);
    }
}
