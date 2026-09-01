<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;

/**
 * Public course catalogue. Only active courses are ever shown; lesson titles are
 * listed on the detail page but nothing is playable without an enrollment.
 */
class CoursesController extends Controller
{
    public const PER_PAGE = 12;

    public const SORTS = ['latest', 'title', 'duration'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'latest');

        if (! in_array($sort, self::SORTS, true)) {
            $sort = 'latest';
        }

        $courses = Course::active()
            ->with('media')
            ->withCount('modules')
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $w) use ($q) {
                    $w->where('title', 'like', "%{$q}%")
                        ->orWhere('summary', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            })
            ->when($sort === 'title', fn (Builder $query) => $query->orderBy('title'))
            ->when($sort === 'duration', fn (Builder $query) => $query->orderBy('duration_weeks')->orderBy('title'))
            ->when($sort === 'latest', fn (Builder $query) => $query->latest())
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('frontend.courses.index', compact('courses', 'q', 'sort'));
    }

    public function show(string $slug): View
    {
        $course = Course::active()
            ->where('slug', $slug)
            ->with(['media', 'modules.contents'])
            ->withCount(['modules', 'enrollments'])
            ->firstOrFail();

        // Centers that run (or have run) a batch of this course.
        $centers = Center::query()
            ->where('status', 1)
            ->with('state')
            ->whereHas('batches', fn (Builder $b) => $b->where('course_id', $course->id))
            ->orderBy('city')
            ->orderBy('name')
            ->get();

        $related = Course::active()
            ->with('media')
            ->withCount('modules')
            ->whereKeyNot($course->id)
            ->latest()
            ->take(3)
            ->get();

        $lessonCount = $course->modules->sum(fn (CourseModule $m) => $m->contents->count());

        // e.g. ['video' => 12, 'pdf' => 3] — the "what's inside" mix on the sidebar.
        $contentTypes = $course->modules
            ->flatMap(fn (CourseModule $m) => $m->contents)
            ->countBy('type')
            ->sortDesc();

        return view('frontend.courses.show', compact('course', 'centers', 'related', 'lessonCount', 'contentTypes'));
    }
}
