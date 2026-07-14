<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Course\Enums\ContentType;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;

/**
 * Student portal search (student.portal.search) — powers the topbar search box.
 *
 * Scoped to the logged-in student's active enrollments: it matches course
 * titles and lesson titles the student can actually reach (unlocked module +
 * released content), so results never link to a gated/dead lesson.
 */
class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();
        $q = trim((string) $request->query('q', ''));

        $courses = collect();
        $lessons = collect();

        if ($q !== '' && Str::length($q) >= 2) {
            $needle = Str::lower($q);

            $enrollments = CourseEnrollment::with(['course.modules.contents'])
                ->where('student_id', $student->id)
                ->active()
                ->get();

            foreach ($enrollments as $enrollment) {
                $course = $enrollment->course;
                if (! $course) {
                    continue;
                }

                if (Str::contains(Str::lower($course->title), $needle)) {
                    $courses->push([
                        'title' => $course->title,
                        'url'   => route('student.portal.courses.show', $course->id),
                    ]);
                }

                foreach ($course->modules as $module) {
                    if (! $enrollment->isModuleUnlocked($module)) {
                        continue;
                    }

                    foreach ($module->contents as $content) {
                        if (in_array($content->type, ['reel', 'faq'], true)) {
                            continue;
                        }
                        if (! $content->isReleasedFor($enrollment)) {
                            continue;
                        }
                        if (! Str::contains(Str::lower($content->title), $needle)) {
                            continue;
                        }

                        $lessons->push([
                            'title'  => $content->title,
                            'course' => $course->title,
                            'module' => $module->title,
                            'icon'   => ContentType::iconFor($content->type),
                            'type'   => ucfirst((string) $content->type),
                            'url'    => route('student.portal.courses.content', [$course->id, $module->id, $content->id]),
                        ]);
                    }
                }
            }
        }

        return view('course::portal.search', [
            'q'       => $q,
            'courses' => $courses->values(),
            'lessons' => $lessons->values(),
        ]);
    }
}
