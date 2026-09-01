<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\Frontend;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Center\Models\Center;
use Modules\Course\Models\Batch;
use Modules\Course\Models\Course;

/**
 * The public website is a single page (resources/views/frontend/index.blade.php):
 * hero, course catalogue (details open in modals), about, centers (with the
 * Centre Locator map) and the contact form are sections of "/" reached
 * through #anchors. Only the legal pages are separate; the former multi-page
 * URLs redirect to their section.
 */
class FrontendController extends Controller
{
    public function index(Request $request): View
    {
        // Eager-load everything the cards and detail modals read: the app runs
        // with Model::shouldBeStrict() outside production, so lazy loads throw.
        $courses = Course::active()
            ->with(['media', 'modules.contents'])
            ->withCount(['modules', 'enrollments'])
            ->latest()
            ->get();

        $centers = Center::query()
            ->where('status', 1)
            ->with('state')
            ->orderBy('city')
            ->orderBy('name')
            ->get();

        // Active centers that run (or have run) a batch of each course, keyed
        // by course id — one query for the distinct course/center pairs.
        $centersByCourse = Batch::query()
            ->whereIn('course_id', $courses->modelKeys())
            ->whereIn('center_id', $centers->modelKeys())
            ->distinct()
            ->get(['course_id', 'center_id'])
            ->groupBy('course_id')
            ->map(fn ($pairs) => $centers->only($pairs->pluck('center_id')->all()));

        $centerGroups = $centers
            ->groupBy(fn (Center $center) => $center->state?->name ?? __('Other locations'))
            ->sortKeys();

        $locator = $this->locator($centerGroups);

        // "/?course={slug}#contact" (where the old /contact?course= link lands)
        // pre-selects the course in the enquiry form.
        $selectedCourse = $courses->firstWhere('slug', self::slugQuery($request));

        return view('frontend.index', [
            'courses' => $courses,
            'centers' => $centers,
            'centerGroups' => $centerGroups,
            'centersByCourse' => $centersByCourse,
            'regionKeys' => $locator['keys'],
            'locatorMap' => $locator['map'],
            'selectedCourseId' => $selectedCourse?->id,
            'stats' => Frontend::stats(),
        ]);
    }

    /** Former course detail URL → the course's modal on the single page (404 when not public). */
    public function course(string $slug): RedirectResponse
    {
        $course = Course::active()->where('slug', $slug)->firstOrFail(['id', 'slug']);

        return redirect()->to(Frontend::anchor('course-'.$course->slug));
    }

    /** Former contact page URL → the contact section, keeping the ?course= pre-selection. */
    public function contact(Request $request): RedirectResponse
    {
        $slug = self::slugQuery($request);

        return redirect()->to(Frontend::anchor('contact', $slug !== '' ? ['course' => $slug] : []));
    }

    public function privacy(): View
    {
        return view('frontend.privacy');
    }

    public function terms(): View
    {
        return view('frontend.terms');
    }

    /**
     * Data for the Centre Locator (the jVectorMap India map in the centers
     * section): the filter key of every state group, which map regions have
     * centers (how many, in which cities) and one marker per state. States
     * that are not on the India map get a plain "x-…" key so the state pills
     * can still filter the list.
     *
     * @param  Collection<string, Collection<int, Center>>  $centerGroups  active centers grouped by state name
     * @return array{keys: array<string, string>, map: array{regions: array<string, array{name: string, count: int, cities: list<string>}>, markers: list<array{code: string, name: string, count: int, cities: list<string>, latLng: array{float, float}}>, labels: array<string, string>}}
     */
    private function locator(Collection $centerGroups): array
    {
        $keys = [];
        $regions = [];
        $markers = [];

        foreach ($centerGroups as $stateName => $stateCenters) {
            $region = Frontend::mapRegion($stateCenters->first()->state);
            $keys[$stateName] = $region['code'] ?? 'x-'.Str::slug($stateName);

            if (! $region) {
                continue;
            }

            $count = $stateCenters->count();
            $cities = $stateCenters->pluck('city')->filter()->unique()->values()->all();
            $known = $regions[$region['code']] ?? null;

            // Two states can share one region (Telangana sits inside the map's
            // pre-2014 Andhra Pradesh), so the region totals both.
            $regions[$region['code']] = [
                'name' => $known ? $known['name'].' & '.$stateName : $stateName,
                'count' => ($known['count'] ?? 0) + $count,
                'cities' => array_values(array_unique(array_merge($known['cities'] ?? [], $cities))),
            ];

            $markers[] = [
                'code' => $region['code'],
                'name' => $stateName,
                'count' => $count,
                'cities' => $cities,
                'latLng' => $region['latLng'],
            ];
        }

        return [
            'keys' => $keys,
            'map' => [
                'regions' => $regions,
                'markers' => $markers,
                'labels' => [
                    'one' => __(':count center'),
                    'many' => __(':count centers'),
                    'none' => __('No centers here yet'),
                ],
            ],
        ];
    }

    private static function slugQuery(Request $request): string
    {
        $slug = $request->query('course');

        return is_string($slug) ? trim($slug) : '';
    }
}
