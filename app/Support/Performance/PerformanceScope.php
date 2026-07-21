<?php

namespace App\Support\Performance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Center\Models\Center;
use Modules\Course\Models\Batch;
use Modules\Trainer\Models\Trainer;
use RuntimeException;

/**
 * Who a set of performance figures is about.
 *
 * The four dashboards (student, trainer, center, admin) show the same metric
 * families over different audiences. Rather than four sets of queries, the
 * queries live once in PerformanceMetrics and this object narrows them.
 *
 * The narrowing is expressed as WHERE clauses against an enrollment-rooted
 * query (see apply()), NOT as a materialised list of student ids — a center
 * can have thousands of students and the admin scope has all of them, so an
 * id list would be both large and stale-prone.
 */
final class PerformanceScope
{
    public const ROLE_STUDENT = 'student';
    public const ROLE_TRAINER = 'trainer';
    public const ROLE_CENTER  = 'center';
    public const ROLE_ADMIN   = 'admin';

    private function __construct(
        public readonly string $role,
        private readonly ?int $studentId = null,
        private readonly ?int $centerId = null,
        private readonly ?array $batchIds = null,
    ) {
    }

    public static function forStudent(int $studentId): self
    {
        return new self(self::ROLE_STUDENT, studentId: $studentId);
    }

    public static function forCenter(Center $center): self
    {
        return new self(self::ROLE_CENTER, centerId: (int) $center->getKey());
    }

    /**
     * Trainer scope.
     *
     * NOTE — the codebase is inconsistent about what a trainer may see:
     * ScopesToTrainer::batchIds() returns every batch at the trainer's centers,
     * while Trainer::batches()/enrollments() return only batches whose
     * trainer_id is theirs. We default to the narrower, literal reading (their
     * own batches) because performance data is per-learner and attributing
     * another trainer's cohort to them would misread. Pass $ownBatchesOnly
     * false to widen it to center-mates once that policy question is settled.
     */
    public static function forTrainer(Trainer $trainer, bool $ownBatchesOnly = true): self
    {
        $batchIds = $ownBatchesOnly
            ? Batch::where('trainer_id', $trainer->getKey())->pluck('id')
            : Batch::whereIn('center_id', $trainer->centers()->pluck('centers.id'))->pluck('id');

        return new self(self::ROLE_TRAINER, batchIds: $batchIds->map('intval')->all());
    }

    public static function forAdmin(): self
    {
        return new self(self::ROLE_ADMIN);
    }

    /**
     * Build the scope for whichever panel the request is authenticated against.
     * Guards are checked most-specific first; `web` (admin) is the fallback.
     */
    public static function fromAuth(): self
    {
        if ($student = Auth::guard('student')->user()) {
            return self::forStudent((int) $student->getKey());
        }

        if ($center = Auth::guard('center')->user()) {
            return self::forCenter($center);
        }

        if ($trainer = Auth::guard('trainer')->user()) {
            return self::forTrainer($trainer);
        }

        if (Auth::guard('web')->check()) {
            return self::forAdmin();
        }

        throw new RuntimeException('No authenticated panel to build a performance scope for.');
    }

    /** True when the audience is exactly one learner — unlocks per-attempt detail. */
    public function isSingleStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function studentId(): ?int
    {
        return $this->studentId;
    }

    /**
     * True when the scope can match nothing at all (a trainer with no batches).
     * Callers short-circuit on this instead of issuing `IN ()` queries.
     */
    public function isEmpty(): bool
    {
        return $this->batchIds !== null && $this->batchIds === [];
    }

    /**
     * Narrow a query to this audience.
     *
     * Most metric queries join down to `course_enrollments` aliased `ce` and
     * `students` aliased `s`, so the defaults suit them and each clause hits an
     * existing index (course_enrollments.student_id, students.center_id,
     * course_enrollments.batch_id).
     *
     * The columns are overridable because not every metric can route through an
     * enrollment: attendance hangs off class_sessions.batch_id directly, since
     * course_enrollments.batch_id is nullable and joining through it would
     * silently drop the attendance of any student enrolled without a batch.
     */
    public function apply(
        Builder $query,
        string $studentColumn = 'ce.student_id',
        string $centerColumn = 's.center_id',
        string $batchColumn = 'ce.batch_id',
    ): Builder {
        return match ($this->role) {
            self::ROLE_STUDENT => $query->where($studentColumn, $this->studentId),
            self::ROLE_CENTER  => $query->where($centerColumn, $this->centerId),
            self::ROLE_TRAINER => $query->whereIn($batchColumn, $this->batchIds ?? []),
            default            => $query,
        };
    }

    /**
     * Cache discriminator. Two scopes with the same key see identical figures.
     */
    public function cacheKey(): string
    {
        $suffix = match ($this->role) {
            self::ROLE_STUDENT => (string) $this->studentId,
            self::ROLE_CENTER  => (string) $this->centerId,
            self::ROLE_TRAINER => md5(implode(',', $this->batchIds ?? [])),
            default            => 'all',
        };

        return "perf:{$this->role}:{$suffix}";
    }
}
