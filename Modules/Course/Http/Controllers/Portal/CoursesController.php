<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;

class CoursesController extends Controller
{
    public function index()
    {
        $student = Auth::guard('student')->user();

        // Progress comes from the cached per-enrollment summary, so on a cache hit
        // the card list needs only the course + its cover image — no walking the
        // content tree. On a miss progressSummary() lazily loads what it needs and
        // memoizes the result (invalidated whenever the student watches more).
        $enrollments = CourseEnrollment::with('course.media')
            ->where('student_id', $student->id)
            ->active()
            ->get()
            ->each(fn (CourseEnrollment $e) => $e->progress_percent = $e->progressSummary()['content_percent']);

        return view('course::portal.courses.index', compact('enrollments'));
    }

    public function show(int $courseId)
    {
        $student = Auth::guard('student')->user();

        $enrollment = CourseEnrollment::with(['course.modules.contents', 'course.modules.quiz', 'contentViews'])
            ->where('student_id', $student->id)
            ->where('course_id', $courseId)
            ->active()
            ->firstOrFail();

        // Real learning progress: lessons this student has actually opened/watched
        // (reflects the video-watch tracking), not merely how much is unlocked.
        // Read from the cached summary (shared with the dashboard / course list).
        $summary         = $enrollment->progressSummary();
        $progressPercent = $summary['content_percent'];
        $videoStats      = $summary['video'];

        // This student's watch rows, keyed by content, to surface per-lesson
        // watching details (% watched, completed, time spent) in the outline.
        $views = $enrollment->contentViews->keyBy('course_content_id');

        // Render the full tree on this page: every module with all of its
        // content. Flag each module as unlocked and each content item as
        // released so the view can gate links without extra queries.
        $modules = $enrollment->course->modules->map(function (CourseModule $m) use ($enrollment, $views) {
            $m->unlocked = $enrollment->isModuleUnlocked($m);

            $m->contents->each(function (CourseContent $c) use ($enrollment, $views) {
                $c->released = $c->isReleasedFor($enrollment);

                $v = $views->get($c->id);
                $c->watch = [
                    'tracked'   => $c->type === 'video',
                    'percent'   => (int) ($v->watch_percent ?? 0),
                    'completed' => $v?->completed_at !== null,
                    'started'   => (int) ($v->watched_seconds ?? 0) > 0,
                    'viewed'    => $v?->first_viewed_at !== null,
                    'watchTime' => ContentView::secondsForHumans((int) ($v->total_watch_seconds ?? 0)),
                ];
            });

            return $m;
        });

        return view('course::portal.courses.show', compact('enrollment', 'modules', 'progressPercent', 'videoStats'));
    }

    public function module(int $courseId, int $moduleId)
    {
        $student = Auth::guard('student')->user();

        $enrollment = CourseEnrollment::with('course')
            ->where('student_id', $student->id)
            ->where('course_id', $courseId)
            ->active()
            ->firstOrFail();

        $module = CourseModule::with(['contents', 'quiz'])
            ->where('course_id', $courseId)
            ->findOrFail($moduleId);

        abort_unless($enrollment->isModuleUnlocked($module), 423, 'Module is locked.');

        $contents = $module->contents->map(function (CourseContent $c) use ($enrollment) {
            $c->released = $c->isReleasedFor($enrollment);

            return $c;
        });

        return view('course::portal.courses.module', compact('enrollment', 'module', 'contents'));
    }

    /**
     * Full-course mind map (course → modules → contents) as an interactive
     * markmap — the student-facing counterpart to backend.courses.mindmap.
     * Gated to an active enrollment; reuses the shared CourseMindmap tree.
     */
    public function mindmap(int $courseId)
    {
        $student = Auth::guard('student')->user();

        $enrollment = CourseEnrollment::with('course')
            ->where('student_id', $student->id)
            ->where('course_id', $courseId)
            ->active()
            ->firstOrFail();

        $course = $enrollment->course;
        $tree = \Modules\Course\Services\CourseMindmap::tree($course);

        return view('course::portal.courses.mindmap', compact('course', 'tree'));
    }

    // The content viewer (courses.content) is now a full-page Livewire component:
    // Modules\Course\Livewire\CourseContentPage.
}
