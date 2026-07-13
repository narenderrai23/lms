<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Center\Models\Center;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;

/**
 * Admin backend: Course Completion Report.
 *
 * A per-student × course view of the video-watch tracking captured in
 * `content_views` — how far each learner has progressed, how many of the
 * course's videos they have watched (past the 90% completion gate), and how much
 * time they have actually spent watching. Filterable by course, center and
 * enrollment status, and exportable to Excel.
 *
 * Read-only and gated at the route level (view_courses). It reuses
 * CourseEnrollment::contentProgressPercent() and ::videoWatchStats(), which read
 * the already-eager-loaded relations so the paginated list stays N+1-free.
 */
class CourseCompletionReportController extends Controller
{
    /** Paginated report with filters. */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $enrollments = $this->query($filters)
            ->latest('course_enrollments.id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (CourseEnrollment $e) => $this->decorate($e));

        return view('course::backend.reports.course-completion', [
            'enrollments' => $enrollments,
            'filters'     => $filters,
            'courses'     => Course::orderBy('title')->get(['id', 'title']),
            'centers'     => Center::orderBy('name')->get(['id', 'name']),
            'statuses'    => CourseEnrollment::statuses(),
        ]);
    }

    /** Streaming Excel export of the full (unpaginated) filtered result set. */
    public function export(Request $request)
    {
        $filters = $this->filters($request);

        $headings = [
            'Student', 'Enrollment No', 'Center', 'Course',
            'Overall Progress %', 'Videos Total', 'Videos Watched',
            'Video Completion %', 'Watch Time', 'Status',
        ];

        $rows = new Collection;
        $this->query($filters)->orderBy('course_enrollments.id')->chunk(500, function ($chunk) use ($rows) {
            foreach ($chunk as $e) {
                $d = $this->decorate($e);
                $rows->push([
                    $d->student?->name ?? '—',
                    $d->student?->enrollment_number ?? '',
                    $d->student?->center?->name ?? '',
                    $d->course?->title ?? '—',
                    $d->progress_percent,
                    $d->video_stats['total'],
                    $d->video_stats['completed'],
                    $d->video_stats['percent'],
                    ContentView::secondsForHumans($d->video_stats['watchTime']),
                    CourseEnrollment::statuses()[$d->status] ?? 'Unknown',
                ]);
            }
        });

        return Excel::download(new SheetExport($headings, $rows), 'course-completion-report.xlsx');
    }

    /** Per-enrollment detail: each video lesson with its own watch figures. */
    public function show(int $enrollment): View
    {
        $enrollment = CourseEnrollment::with([
            'student:id,name,enrollment_number,center_id',
            'student.center:id,name',
            'course:id,title',
            'course.modules:id,course_id,position,title',
            'course.modules.contents:id,course_module_id,title,type,position',
            'contentViews.sessions',
        ])->findOrFail($enrollment);

        $views = $enrollment->contentViews->keyBy('course_content_id');

        // Flatten the course's video lessons (module → content), attaching each
        // one's watch row (or a zeroed placeholder when never opened).
        $lessons = ($enrollment->course?->modules ?? collect())
            ->sortBy('position')
            ->flatMap(function ($module) use ($views) {
                return $module->contents
                    ->where('type', 'video')
                    ->sortBy('position')
                    ->map(function ($content) use ($module, $views) {
                        $view = $views->get($content->id);

                        return [
                            'module'    => $module->title,
                            'title'     => $content->title,
                            'percent'   => (int) ($view->watch_percent ?? 0),
                            'watched'   => (int) ($view->watched_seconds ?? 0),
                            'duration'  => (int) ($view->duration_seconds ?? 0),
                            'watchTime'  => ContentView::secondsForHumans((int) ($view->total_watch_seconds ?? 0)),
                            'rate'       => (float) ($view->max_playback_rate ?? 0),
                            'playCount'  => (int) ($view->play_count ?? 0),
                            'firstPlayed' => $view?->first_played_at,
                            'sessions'   => $view
                                ? $view->sessions->sortBy('started_at')->map(fn ($s) => [
                                    'startPercent' => (int) $s->start_percent,
                                    'endPercent'   => (int) $s->end_percent,
                                    'spent'        => $s->spentForHumans(),
                                    'startedAt'    => $s->started_at,
                                ])->values()
                                : collect(),
                            'completed' => $view?->completed_at !== null,
                            'lastSeen'  => $view?->last_viewed_at,
                        ];
                    });
            })->values();

        return view('course::backend.reports.course-completion-show', [
            'enrollment' => $enrollment,
            'lessons'    => $lessons,
            'progress'   => $enrollment->contentProgressPercent(),
            'stats'      => $enrollment->videoWatchStats(),
        ]);
    }

    /**
     * Normalize the request into a filter bag.
     *
     * @return array{q:string, course:?int, center:?int, status:?int}
     */
    private function filters(Request $request): array
    {
        return [
            'q'      => trim((string) $request->query('q', '')),
            'course' => ($c = $request->query('course')) !== null && $c !== '' ? (int) $c : null,
            'center' => ($c = $request->query('center')) !== null && $c !== '' ? (int) $c : null,
            'status' => ($s = $request->query('status')) !== null && $s !== '' ? (int) $s : null,
        ];
    }

    /**
     * Base query with eager loads + filters applied. Shared by index and export.
     *
     * @param  array{q:string, course:?int, center:?int, status:?int}  $filters
     */
    private function query(array $filters): Builder
    {
        return CourseEnrollment::query()
            ->with([
                'student:id,name,enrollment_number,center_id',
                'student.center:id,name',
                'course:id,title',
                'course.modules:id,course_id',
                'course.modules.contents:id,course_module_id,type',
                'contentViews',
            ])
            ->when($filters['course'], fn ($q, $id) => $q->where('course_id', $id))
            ->when($filters['status'] !== null, fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['center'], fn ($q, $id) => $q->whereHas('student', fn ($s) => $s->where('center_id', $id)))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('student', fn ($s) => $s
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('enrollment_number', 'like', "%{$term}%"))
                        ->orWhereHas('course', fn ($c) => $c->where('title', 'like', "%{$term}%"));
                });
            });
    }

    /** Attach the computed progress + video figures used by the views/export. */
    private function decorate(CourseEnrollment $e): CourseEnrollment
    {
        $e->progress_percent = $e->contentProgressPercent();
        $e->video_stats      = $e->videoWatchStats();

        return $e;
    }
}
