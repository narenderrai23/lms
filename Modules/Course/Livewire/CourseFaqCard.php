<?php

namespace Modules\Course\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Modules\Course\Livewire\Concerns\ResolvesCourseAccess;

/**
 * The aggregated "Course FAQ" card. Every released FAQ lesson in the course
 * is surfaced here on every content page, so answers are always at hand.
 *
 * currentContentId is a #[Reactive] prop fed by the page: when the student opens
 * another lesson the "Viewing" highlight follows. The "Open FAQ" links drive
 * the page's selectContent() via the $parent magic action, so navigation still
 * flows through the one component that owns the lesson state and the gates.
 */
class CourseFaqCard extends Component
{
    use ResolvesCourseAccess;

    /** Owning course (set once; needed by the access trait). */
    public int $courseId;

    /** The currently-open lesson — drives the "Viewing" highlight. */
    #[Reactive]
    public int $currentContentId;

    /**
     * Released + unlocked FAQ lessons across the whole course, each paired with
     * its module (for the label and the open-FAQ route).
     */
    #[Computed]
    public function courseFaqs()
    {
        return $this->modules
            ->flatMap(fn ($m) => $m->contents
                ->where('type', 'faq')
                ->filter(fn ($c) => $m->unlocked && $c->released)
                ->map(fn ($c) => (object) ['content' => $c, 'module' => $m]))
            ->values();
    }

    public function render()
    {
        return view('course::livewire.course-faq-card', [
            'courseFaqs' => $this->courseFaqs,
            'currentContentId' => $this->currentContentId,
            'courseId' => $this->courseId,
        ]);
    }
}
