<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Center\Models\Center;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin backend: Student Tracking Report.
 *
 * Every other progress screen in the admin is per *enrollment* — one row per
 * student × course. That answers "how is this student doing on that course" and
 * cannot answer "is this student engaged at all", which is the question behind
 * chasing a cohort. A student on three courses appears three times, and a
 * student who signed up and never returned looks identical to one mid-course.
 *
 * This report is one row per student, aggregating across their enrollments:
 * courses held, average lesson progress, modules signed off, videos watched and
 * time spent, assessment attempts and passes, and — the column the others have
 * no place for — how long since they last did anything.
 *
 * Activity states, used by the filter:
 *   never   never signed in
 *   idle    signed in at some point, nothing watched in the last 30 days
 *   active  watched something in the last 30 days
 *
 * Read-only, gated at the route level (view_students).
 *
 * The per-student aggregates come from two grouped queries over the page's
 * students rather than per-row lookups, so the page cost does not grow with a
 * student's number of enrollments.
 */
class StudentTrackingReportController extends Controller
{
    /** Days without a watch event before a student counts as idle. */
    private const IDLE_DAYS = 30;

    private const ACTIVITY = ['never', 'idle', 'active'];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $students = $this->query($filters)
            ->orderBy('students.name')
            ->paginate(25)
            ->withQueryString();

        $this->attachStats($students->getCollection());

        // Activity is derived from the aggregates, so it filters the page after
        // the fact. Said plainly in the view rather than silently returning a
        // short page.
        if ($filters['activity'] !== null) {
            $students->setCollection(
                $students->getCollection()->filter(
                    fn (Student $s) => $s->activity_state === $filters['activity']
                )->values()
            );
        }

        logUserAccess('Student Tracking Report');

        return view('course::backend.reports.student-tracking', [
            'students' => $students,
            'filters' => $filters,
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'centers' => Center::orderBy('name')->get(['id', 'name']),
            'activityStates' => $this->activityLabels(),
            'idleDays' => self::IDLE_DAYS,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);

        $headings = [
            'Student', 'Enrollment No', 'Center', 'Courses',
            'Avg lesson progress %', 'Modules complete', 'Modules total',
            'Videos watched', 'Videos total', 'Watch time',
            'Assessment attempts', 'Assessments passed',
            'Last login', 'Last activity', 'Activity',
        ];

        $rows = new Collection;

        $this->query($filters)->orderBy('students.name')->chunk(200, function ($chunk) use ($rows, $filters) {
            $this->attachStats($chunk);

            foreach ($chunk as $s) {
                if ($filters['activity'] !== null && $s->activity_state !== $filters['activity']) {
                    continue;
                }

                $rows->push([
                    $s->name,
                    $s->enrollment_number ?? '',
                    $s->center?->name ?? '',
                    $s->courses_count,
                    $s->avg_progress,
                    $s->modules_complete,
                    $s->modules_total,
                    $s->videos_watched,
                    $s->videos_total,
                    ContentView::secondsForHumans($s->watch_seconds),
                    $s->attempts,
                    $s->attempts_passed,
                    $s->last_login?->toDateTimeString() ?? '',
                    $s->last_activity?->toDateTimeString() ?? '',
                    $this->activityLabels()[$s->activity_state] ?? '',
                ]);
            }
        });

        return Excel::download(new SheetExport($headings, $rows), 'student-tracking-report.xlsx');
    }

    /**
     * @return array{q:string, center:?int, course:?int, activity:?string}
     */
    private function filters(Request $request): array
    {
        $activity = (string) $request->query('activity', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'center' => ($c = $request->query('center')) !== null && $c !== '' ? (int) $c : null,
            'course' => ($c = $request->query('course')) !== null && $c !== '' ? (int) $c : null,
            'activity' => in_array($activity, self::ACTIVITY, true) ? $activity : null,
        ];
    }

    /**
     * @param  array{q:string, center:?int, course:?int, activity:?string}  $filters
     */
    private function query(array $filters): Builder
    {
        return Student::query()
            ->with(['center:id,name'])
            ->when($filters['center'], fn ($q, $id) => $q->where('center_id', $id))
            ->when($filters['course'], fn ($q, $id) => $q->whereHas(
                'enrollments', fn ($e) => $e->where('course_id', $id)
            ))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('enrollment_number', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            });
    }

    /**
     * Attach the cross-enrollment aggregates to a page of students.
     *
     * Enrollments are loaded once for the whole page with the relations
     * contentProgressPercent() and videoWatchStats() read, so those methods stay
     * on their already-loaded fast path. Assessment attempts and the last watch
     * timestamp are two grouped queries over the same student ids.
     *
     * @param  \Illuminate\Support\Collection<int, Student>  $students
     */
    private function attachStats(Collection $students): void
    {
        if ($students->isEmpty()) {
            return;
        }

        $ids = $students->pluck('id');

        $enrollments = CourseEnrollment::query()
            ->whereIn('student_id', $ids)
            ->with([
                'course:id,title',
                'course.modules:id,course_id,position,title,requires_trainer_approval',
                'course.modules.contents:id,course_module_id,type',
                'moduleCompletions',
                'contentViews',
            ])
            ->get()
            ->groupBy('student_id');

        $attempts = AssessmentAttempt::query()
            ->whereIn('student_id', $ids)
            ->selectRaw('student_id, COUNT(*) as total, SUM(passed) as passed')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        // Last watch event per student, across every enrollment they hold.
        $lastSeen = ContentView::query()
            ->join('course_enrollments', 'content_views.course_enrollment_id', '=', 'course_enrollments.id')
            ->whereIn('course_enrollments.student_id', $ids)
            ->selectRaw('course_enrollments.student_id, MAX(content_views.last_viewed_at) as last_viewed_at')
            ->groupBy('course_enrollments.student_id')
            ->pluck('last_viewed_at', 'student_id');

        foreach ($students as $student) {
            $own = $enrollments->get($student->id, collect());

            $progress = $own->map(fn (CourseEnrollment $e) => $e->contentProgressPercent());
            $video = $own->map(fn (CourseEnrollment $e) => $e->videoWatchStats());

            $student->courses_count = $own->count();
            $student->avg_progress = $progress->isEmpty() ? 0 : (int) round($progress->avg());

            $student->modules_total = $own->sum(fn (CourseEnrollment $e) => $e->course?->modules->count() ?? 0);
            $student->modules_complete = $own->sum(fn (CourseEnrollment $e) => $this->modulesComplete($e));

            $student->videos_total = (int) $video->sum('total');
            $student->videos_watched = (int) $video->sum('completed');
            $student->watch_seconds = (int) $video->sum('watchTime');

            $attempt = $attempts->get($student->id);
            $student->attempts = (int) ($attempt->total ?? 0);
            $student->attempts_passed = (int) ($attempt->passed ?? 0);

            $raw = $lastSeen->get($student->id);
            $student->last_activity = $raw ? Carbon::parse($raw) : null;
            $student->activity_state = $this->activityState($student);
        }
    }

    /**
     * Modules signed off on one enrollment.
     *
     * The same rule CourseEnrollment::progressPercent() applies — a completion
     * row with completed_at, and trainer_approved too when the module demands
     * it — counted rather than derived back out of that method's percentage,
     * which would round a 1-of-3 course to the wrong whole number.
     */
    private function modulesComplete(CourseEnrollment $enrollment): int
    {
        $completions = $enrollment->moduleCompletions->keyBy('course_module_id');

        return ($enrollment->course?->modules ?? collect())
            ->filter(function ($module) use ($completions) {
                $completion = $completions->get($module->id);

                if (! $completion || ! $completion->completed_at) {
                    return false;
                }

                return $module->requires_trainer_approval
                    ? (bool) $completion->trainer_approved
                    : true;
            })
            ->count();
    }

    /**
     * never  — no login has ever been recorded.
     * active — watched something within IDLE_DAYS.
     * idle   — everything else: they got in, then stopped.
     */
    private function activityState(Student $student): string
    {
        if ($student->last_login === null) {
            return 'never';
        }

        return $student->last_activity !== null
            && $student->last_activity->gt(now()->subDays(self::IDLE_DAYS))
                ? 'active'
                : 'idle';
    }

    /** @return array<string, string> */
    private function activityLabels(): array
    {
        return [
            'active' => __('Active'),
            'idle' => __('Idle'),
            'never' => __('Never signed in'),
        ];
    }
}
