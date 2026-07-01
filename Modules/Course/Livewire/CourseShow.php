<?php

namespace Modules\Course\Livewire;

use Livewire\Component;
use Modules\Course\Models\Course;

/**
 * Version 1 — the admin course editor as a full-page Livewire component
 * (route → CourseShow::class), rendered into the backend layout via
 * ->extends()->section('content'), matching the portal CourseContentPage
 * pattern.
 *
 * It renders the tab shell and mounts the per-tab manager components (currently
 * the modules/content manager; the other tabs link back to the classic page
 * until they are converted). Version 2 embeds the same managers into the
 * existing controller-rendered show.blade.php instead.
 */
class CourseShow extends Component
{
    public int $courseId;

    public function mount(int $course): void
    {
        // Access is gated by the route's permission middleware (can:edit_courses).
        $this->courseId = $course;

        logUserAccess('Courses Show (Livewire) | Id: '.$course);
    }

    public function render()
    {
        // modules.contents + enrollments feed the shared course-hero stat chips.
        $course = Course::with(['modules.contents', 'enrollments', 'quizzes'])->findOrFail($this->courseId);

        return view('course::livewire.course-show', [
            'course' => $course,
        ])->extends('backend.layouts.app')->section('content')->title($course->title);
    }
}
