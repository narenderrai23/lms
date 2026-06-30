<?php

namespace Modules\Course\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Course\Http\Controllers\Portal\ContentStreamController;
use Modules\Course\Livewire\Concerns\ResolvesCourseAccess;

/**
 * The course-wide reels strip + Instagram-style full-screen feed. Every reel in
 * the course is shown here (reels are kept out of the lesson outline).
 *
 * It takes no reactive props, so it never re-renders as the student moves
 * between lessons — its feed's player / IntersectionObserver state (managed by
 * the orchestrator in the page view) survives navigation untouched. The feed's
 * DOM is additionally wrapped in wire:ignore as a belt-and-braces guard.
 */
class CourseReelsStrip extends Component
{
    use ResolvesCourseAccess;

    /** Owning course (set once; needed by the access trait). */
    public int $courseId;

    /** Every reel in the course, each paired with its module. */
    #[Computed]
    public function courseReels()
    {
        return $this->modules
            ->flatMap(fn ($m) => $m->contents
                ->where('type', 'reel')
                ->map(fn ($c) => (object) ['content' => $c, 'module' => $m]))
            ->values();
    }

    public function render()
    {
        $courseReels = $this->courseReels;

        // Playable (released) reels, indexed — these become the feed slides.
        $releasedReels = $courseReels
            ->filter(fn ($r) => $r->module->unlocked && $r->content->released)
            ->values();

        $reelIndexById = [];
        foreach ($releasedReels as $i => $r) {
            $reelIndexById[$r->content->id] = $i;
        }

        $student = Auth::guard('student')->user();
        $watermark = ($student->name ?? 'Student').' · '.($student->enrollment_number ?? $student->email);

        return view('course::livewire.course-reels-strip', [
            'courseReels' => $courseReels,
            'releasedReels' => $releasedReels,
            'reelIndexById' => $reelIndexById,
            'streamCtrl' => ContentStreamController::class,
            'watermark' => $watermark,
            'courseId' => $this->courseId,
        ]);
    }
}
