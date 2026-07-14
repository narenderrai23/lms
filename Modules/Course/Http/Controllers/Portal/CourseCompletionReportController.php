<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\CourseEnrollment;

/**
 * Student-facing Course Completion Report.
 *
 * The logged-in student's own view of the video-watch tracking captured in
 * `content_views`: how far they've progressed in each enrolled course, how many
 * of its videos they've watched past the 90% completion gate, and how much time
 * they've actually spent. The read-only, self-scoped counterpart to the admin
 * Backend\CourseCompletionReportController — every query is constrained to
 * Auth::guard('student'), so a student can only ever see their own figures.
 */
class CourseCompletionReportController extends Controller
{
    /** Overview: every course this student is enrolled in with its figures. */
    public function index(): View
    {
        $student = Auth::guard('student')->user();

        $enrollments = CourseEnrollment::with([
                'course:id,title',
                'course.modules:id,course_id',
                'course.modules.contents:id,course_module_id,type',
                'contentViews',
            ])
            ->where('student_id', $student->id)
            ->latest('id')
            ->get()
            ->each(function (CourseEnrollment $e) {
                // Same computed figures the admin report shows, read from the
                // already-eager-loaded relations (N+1-free).
                $e->progress_percent = $e->contentProgressPercent();
                $e->video_stats      = $e->videoWatchStats();
            });

        return view('course::portal.reports.course-completion', [
            'enrollments' => $enrollments,
            'statuses'    => CourseEnrollment::statuses(),
        ]);
    }

    /** Per-course detail: each video lesson with this student's watch figures. */
    public function show(int $enrollment): View
    {
        $student = Auth::guard('student')->user();

        // Scope by student_id so one learner can't open another's report by id.
        $enrollment = CourseEnrollment::with([
                'course:id,title',
                'course.modules:id,course_id,position,title',
                'course.modules.contents:id,course_module_id,title,type,position',
                'contentViews.sessions',
            ])
            ->where('student_id', $student->id)
            ->findOrFail($enrollment);

        $views = $enrollment->contentViews->keyBy('course_content_id');

        // Flatten the course's video lessons (module → content) in display order,
        // attaching each one's watch row (or a zeroed placeholder when never opened).
        $lessons = ($enrollment->course?->modules ?? collect())
            ->sortBy('position')
            ->flatMap(function ($module) use ($views) {
                return $module->contents
                    ->where('type', 'video')
                    ->sortBy('position')
                    ->map(function ($content) use ($module, $views) {
                        $view = $views->get($content->id);

                        return [
                            'module'     => $module->title,
                            'title'      => $content->title,
                            'percent'    => (int) ($view->watch_percent ?? 0),
                            'watchTime'  => ContentView::secondsForHumans((int) ($view->total_watch_seconds ?? 0)),
                            'playCount'  => (int) ($view->play_count ?? 0),
                            'completed'  => $view?->completed_at !== null,
                            'started'    => (int) ($view->watched_seconds ?? 0) > 0,
                            'lastSeen'   => $view?->last_viewed_at,
                        ];
                    });
            })->values();

        return view('course::portal.reports.course-completion-show', [
            'enrollment' => $enrollment,
            'lessons'    => $lessons,
            'progress'   => $enrollment->contentProgressPercent(),
            'stats'      => $enrollment->videoWatchStats(),
        ]);
    }
}
