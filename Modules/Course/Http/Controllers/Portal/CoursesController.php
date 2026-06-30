<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;

class CoursesController extends Controller
{
    public function index()
    {
        $student = Auth::guard('student')->user();

        $enrollments = CourseEnrollment::with('course.media')
            ->where('student_id', $student->id)
            ->active()
            ->get();

        return view('course::portal.courses.index', compact('enrollments'));
    }

    public function show(int $courseId)
    {
        $student = Auth::guard('student')->user();

        $enrollment = CourseEnrollment::with(['course.modules.contents', 'course.modules.quiz'])
            ->where('student_id', $student->id)
            ->where('course_id', $courseId)
            ->active()
            ->firstOrFail();

        // Render the full tree on this page: every module with all of its
        // content. Flag each module as unlocked and each content item as
        // released so the view can gate links without extra queries.
        $modules = $enrollment->course->modules->map(function (CourseModule $m) use ($enrollment) {
            $m->unlocked = $enrollment->isModuleUnlocked($m);

            $m->contents->each(function (CourseContent $c) use ($enrollment) {
                $c->released = $c->isReleasedFor($enrollment);
            });

            return $m;
        });

        return view('course::portal.courses.show', compact('enrollment', 'modules'));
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

    // The content viewer (courses.content) is now a full-page Livewire component:
    // Modules\Course\Livewire\CourseContentPage.
}
