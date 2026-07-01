<?php

namespace Modules\Course\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;

/**
 * Shared course-access resolution for the content-page Livewire components
 * (the page itself and its viewer / notes / reels children).
 *
 * Each component is handed only scalar IDs (courseId/moduleId/contentId) and
 * rebuilds the enrollment + outline tree itself, instead of receiving heavy
 * Eloquent collections as props. That keeps Livewire payloads small and — more
 * importantly — re-applies the same student-scoped unlock/release gates in every
 * component, so a child can never surface a lesson the student may not reach.
 *
 * The using component must declare `public int $courseId`.
 */
trait ResolvesCourseAccess
{
    /**
     * The active enrollment, scoped to the authenticated student. Memoised for the
     * request (plain #[Computed]) so each component on the page resolves it once.
     *
     * Deliberately NOT persist:true — that caches on the default store for an hour
     * keyed by the per-load component id (so cross-request reuse is marginal here),
     * and would let a stale unlock/release gate survive up to 3600s after an admin
     * changes the rules. The real win is the in-request memo, which plain #[Computed]
     * already gives us, without the staleness window.
     */
    #[Computed]
    public function enrollment(): CourseEnrollment
    {
        $student = Auth::guard('student')->user();

        return CourseEnrollment::with(['course.modules.contents', 'course.modules.quiz'])
            ->where('student_id', $student->id)
            ->where('course_id', $this->courseId)
            ->active()
            ->firstOrFail();
    }

    /**
     * Full course outline with per-module unlock and per-content release flags —
     * drives the navigation sidebar, reels strip and notes card. Plain #[Computed]
     * (request memo only) for the same reason as enrollment() above.
     */
    #[Computed]
    public function modules()
    {
        return $this->enrollment->course->modules->map(function (CourseModule $m) {
            $m->unlocked = $this->enrollment->isModuleUnlocked($m);

            $m->contents->each(function (CourseContent $c) {
                $c->released = $c->isReleasedFor($this->enrollment);
            });

            return $m;
        });
    }

    protected function resolveModule(int $moduleId): CourseModule
    {
        return CourseModule::where('course_id', $this->courseId)->findOrFail($moduleId);
    }

    protected function resolveContent(CourseModule $module, int $contentId): CourseContent
    {
        return CourseContent::where('course_module_id', $module->id)->findOrFail($contentId);
    }
}
