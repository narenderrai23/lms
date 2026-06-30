<?php

namespace Modules\Course\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Course\Livewire\Concerns\ResolvesCourseAccess;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Full-page Livewire component behind the student content viewer (the route
 * student.portal.courses.content points here). Navigation between lessons uses
 * wire:navigate — Livewire handles URL updates, history, and Back/Forward
 * natively. This component's only job is mounting the page for the given
 * route params and rendering the child components.
 */
class CourseContentPage extends Component
{
    use ResolvesCourseAccess;

    /** Course currently being viewed (route-bound, immutable in practice). */
    public int $courseId;

    /** The open module — changes as the student navigates the outline. */
    public int $moduleId;

    /** The open lesson — changes as the student navigates the outline. */
    public int $contentId;

    /**
     * Route params {course}/{module}/{content} are passed in by name. Validates
     * that the opening lesson is reachable (enrolled, unlocked, released).
     */
    public function mount(int $course, int $module, int $content): void
    {
        $this->courseId = $course;
        $this->moduleId = $module;
        $this->contentId = $content;

        // Mirror the controller's gates: locked module / unreleased content abort.
        $mod = $this->resolveModule($module);
        abort_unless($this->enrollment->isModuleUnlocked($mod), 423, 'Module is locked.');
        abort_unless($this->resolveContent($mod, $content)->isReleasedFor($this->enrollment), 425, 'Content not yet released.');
    }

    #[Computed]
    public function module(): CourseModule
    {
        return $this->resolveModule($this->moduleId);
    }

    #[Computed]
    public function content(): CourseContent
    {
        return $this->resolveContent($this->module, $this->contentId);
    }

    public function render()
    {
        return view('course::livewire.course-content-page', [
            'enrollment' => $this->enrollment,
            'module' => $this->module,
            'content' => $this->content,
            'modules' => $this->modules,
        ])->extends('student::portal.layouts.app')->section('content');
    }
}
