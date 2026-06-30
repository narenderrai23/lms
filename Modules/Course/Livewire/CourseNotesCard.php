<?php

namespace Modules\Course\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Modules\Course\Livewire\Concerns\ResolvesCourseAccess;

/**
 * The aggregated "Course Notes" card. Every released notes lesson in the course
 * is surfaced here on every content page, so study notes are always at hand.
 *
 * currentContentId is a #[Reactive] prop fed by the page: when the student opens
 * another lesson the "Viewing" highlight follows. The "Open notes" links drive
 * the page's selectContent() via the $parent magic action, so navigation still
 * flows through the one component that owns the lesson state and the gates.
 */
class CourseNotesCard extends Component
{
    use ResolvesCourseAccess;

    /** Owning course (set once; needed by the access trait). */
    public int $courseId;

    /** The currently-open lesson — drives the "Viewing" highlight. */
    #[Reactive]
    public int $currentContentId;

    /**
     * Released + unlocked notes lessons across the whole course, each paired with
     * its module (for the label and the open-notes route).
     */
    #[Computed]
    public function courseNotes()
    {
        return $this->modules
            ->flatMap(fn ($m) => $m->contents
                ->where('type', 'notes')
                ->filter(fn ($c) => $m->unlocked && $c->released)
                ->map(fn ($c) => (object) ['content' => $c, 'module' => $m]))
            ->values();
    }

    public function render()
    {
        return view('course::livewire.course-notes-card', [
            'courseNotes' => $this->courseNotes,
            'currentContentId' => $this->currentContentId,
            'courseId' => $this->courseId,
        ]);
    }
}
