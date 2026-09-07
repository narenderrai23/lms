<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Attendance\Services\MonthlyAttendance;
use Modules\Course\Models\Certificate;
use Modules\Course\Models\ClassSession;
use Modules\Student\Models\Student;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal home, organised around what needs the trainer today:
 * this morning's attendance and classes first, then the handful of things
 * that have slipped (low attendance, classes left open), then the standing
 * counts and reference panels.
 */
class DashboardController extends Controller
{
    use ScopesToTrainer;

    /** A student below this month-to-date percentage is flagged. */
    private const LOW_ATTENDANCE_PERCENT = 75;

    /** …but only once they have enough tracked days for the figure to mean anything. */
    private const MIN_TRACKED_DAYS = 5;

    /** How many low-attendance students to name before collapsing into a count. */
    private const NAMED_ALERTS = 4;

    public function index(MonthlyAttendance $monthly): View
    {
        $trainer   = $this->trainer();
        $trainer->loadMissing('centers');

        $centerIds = $this->centerIds($trainer);
        $batchIds  = $this->batchIds($trainer);

        $studentCount = Student::whereIn('center_id', $centerIds)->count();
        $rosterCount  = Student::whereIn('center_id', $centerIds)->where('status', 1)->count();

        $upcomingCount = ClassSession::whereIn('batch_id', $batchIds)->upcoming()->count();

        $todaysClasses = ClassSession::with(['batch.course:id,title', 'module:id,title'])
            ->whereIn('batch_id', $batchIds)
            ->whereDate('scheduled_at', today())
            ->where('status', '!=', 0)
            ->orderBy('scheduled_at')
            ->get();

        $certificateCount = Certificate::whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->where('status', 1)
            ->count();

        $recentCertificates = Certificate::with(['student:id,name,enrollment_number', 'course:id,title'])
            ->whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->latest('issued_at')
            ->take(5)
            ->get();

        [$attendanceToday, $lowAttendance] = $this->attendanceSignals($centerIds, $rosterCount, $monthly);

        return view('trainer::portal.dashboard', [
            'trainer'            => $trainer,
            // getRawOriginal, not ->avatar: the signed-in model is not always
            // hydrated with every column, and strict mode turns a missing one
            // into a 500 rather than a null.
            'avatarUrl'          => asset($trainer->getRawOriginal('avatar') ?: 'img/default-avatar.jpg'),
            'batchCount'         => count($batchIds),
            'studentCount'       => $studentCount,
            'rosterCount'        => $rosterCount,
            'upcomingCount'      => $upcomingCount,
            'certificateCount'   => $certificateCount,
            'todaysClasses'      => $todaysClasses,
            'recentCertificates' => $recentCertificates,
            'attendanceToday'    => $attendanceToday,
            'lowAttendance'      => $lowAttendance,
            'lowAttendanceMark'  => self::LOW_ATTENDANCE_PERCENT,
            'openPastClasses'    => $this->openPastClasses($batchIds),
            'unmarkedToday'      => $this->unmarkedClassesToday($batchIds),
        ]);
    }

    /**
     * Today's headline numbers and the month-to-date stragglers, from one pass
     * over this month's rows — the same query answers both.
     *
     * Returns [null, empty] when the Attendance module is switched off, which
     * the route check detects without touching its tables.
     *
     * @param  array<int, int>  $centerIds
     * @return array{0: ?array<string, int>, 1: \Illuminate\Support\Collection}
     */
    private function attendanceSignals(array $centerIds, int $rosterCount, MonthlyAttendance $monthly): array
    {
        if (! Route::has('trainer.attendance.index')) {
            return [null, collect()];
        }

        $rows = StudentAttendance::whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->toDateString()])
            ->get(['student_id', 'date', 'status']);

        $todayRows = $rows->filter(fn ($r) => $r->date->isToday());

        $present = $todayRows->where('status', StudentAttendance::STATUS_PRESENT)->count();
        $half    = $todayRows->where('status', StudentAttendance::STATUS_HALF_DAY)->count();
        $absent  = $todayRows->where('status', StudentAttendance::STATUS_ABSENT)->count();

        $attendanceToday = [
            'present'  => $present,
            'half'     => $half,
            'absent'   => $absent,
            'recorded' => $present + $half + $absent,
            'roster'   => $rosterCount,
            // Nobody has punched yet at 9am, so "pending" is the honest label for
            // the rest of the roster rather than counting them absent.
            'pending'  => max(0, $rosterCount - ($present + $half + $absent)),
        ];

        return [$attendanceToday, $this->lowAttendance($rows, $monthly)];
    }

    /**
     * Students whose month-to-date attendance has fallen below the mark, worst
     * first. Off days are dropped through the same rule the calendars use.
     *
     * @param  \Illuminate\Support\Collection<int, StudentAttendance>  $rows
     */
    private function lowAttendance($rows, MonthlyAttendance $monthly): \Illuminate\Support\Collection
    {
        $summaries = $rows
            ->reject(fn ($r) => $monthly->isOffDay($r->date))
            ->groupBy('student_id')
            ->map(function ($days) {
                $tracked = $days->count();
                $score   = $days->where('status', StudentAttendance::STATUS_PRESENT)->count()
                    + 0.5 * $days->where('status', StudentAttendance::STATUS_HALF_DAY)->count();

                return [
                    'tracked'    => $tracked,
                    'percentage' => round($score / $tracked * 100, 1),
                ];
            })
            ->filter(fn ($m) => $m['tracked'] >= self::MIN_TRACKED_DAYS
                && $m['percentage'] < self::LOW_ATTENDANCE_PERCENT)
            ->sortBy('percentage');

        if ($summaries->isEmpty()) {
            return collect();
        }

        // Names are fetched only for the students actually flagged.
        $names = Student::whereIn('id', $summaries->keys())->pluck('name', 'id');

        return $summaries->map(fn ($m, $id) => $m + [
            'id'   => $id,
            'name' => $names[$id] ?? '—',
        ])->values();
    }

    /** Classes whose slot has passed but that are still marked Scheduled. */
    private function openPastClasses(array $batchIds): int
    {
        return ClassSession::whereIn('batch_id', $batchIds)
            ->where('status', 1)
            ->where('scheduled_at', '<', now())
            ->count();
    }

    /** Today's classes that have no attendance marked against them yet. */
    private function unmarkedClassesToday(array $batchIds): int
    {
        return ClassSession::whereIn('batch_id', $batchIds)
            ->whereDate('scheduled_at', today())
            ->where('status', '!=', 0)
            ->doesntHave('attendances')
            ->count();
    }
}
