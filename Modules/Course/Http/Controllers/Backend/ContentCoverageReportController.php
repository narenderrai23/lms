<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Content Coverage Report — which courses and modules are missing content.
 *
 * Answers "does every module actually have its video, PDF, mindmap and test?"
 * without clicking through the course builder module by module.
 *
 * Read-only, gated at the route level (view_courses).
 *
 * TWO THINGS ARE AUDITED AT DIFFERENT LEVELS, deliberately:
 *
 *   Per module — video, PDF, mindmap, assessment. Each module is expected to
 *   carry its own.
 *
 *   Per course — FAQ. FAQs are course-wide Q&A that happen to be stored as
 *   content rows on whichever module came first (see AddFaqToAllCoursesSeeder),
 *   so checking them per module would report almost every module as "missing"
 *   when nothing is actually wrong. CourseMindmap::tree() excludes FAQ rows from
 *   the content chain for the same reason.
 *
 * Three queries total regardless of catalogue size: one for the course tree, one
 * grouped count of every content row, one for published assessments.
 */
class ContentCoverageReportController extends Controller
{
    /**
     * The content types every module is expected to have, in display order.
     * Keys are course_contents.type values.
     */
    private const REQUIRED_TYPES = ['video', 'pdf', 'mindmap'];

    /**
     * Types that are legitimate but optional — surfaced as counts so nothing in
     * the catalogue is invisible, but never counted as a gap.
     *
     * `ppt` is here because 15 rows exist in the database while the type is
     * absent from both the ContentType enum and StoreCourseContentRequest's
     * validation rules. It can no longer be created through the UI, but the
     * existing rows are real content and should not vanish from an audit.
     */
    private const OPTIONAL_TYPES = ['reel', 'ppt', 'audio'];

    /**
     * The catalogue is small (single-digit courses, tens of modules), so the
     * whole report ships to the client once and the Vue island filters it in
     * memory. That keeps every filter instant and costs one request instead of
     * one per keystroke. If the catalogue ever grows past a few hundred modules,
     * move filtering back to the server and add a rows endpoint.
     */
    public function index(Request $request): View
    {
        return view('course::backend.reports.content-coverage', [
            'payload' => [
                // Unfiltered — the client owns filtering from here.
                'courses' => $this->report($this->neutralFilters()),

                // Seeded from the query string so a bookmarked or shared link
                // still opens on the right view.
                'filters' => $this->filters($request),

                'options' => [
                    'courses' => Course::orderBy('title')->get(['id', 'title'])->all(),
                    'kinds'   => ['theory', 'practical', 'live', 'assessment'],
                ],

                'urls' => [
                    'export'     => route('backend.reports.content-coverage.export'),
                    'courseEdit' => route('backend.courses.edit', ['course' => '__ID__']),
                ],

                // Translated server-side, matching the other admin islands.
                'labels' => [
                    'intro'        => __('Which modules are missing content. A module is counted complete when it has at least one video, one PDF, one mindmap and a published assessment test.'),
                    'faqNote'      => __('FAQs are course-wide and stored against a single module, so they are checked per course rather than per module.'),
                    'search'       => __('Search course or module'),
                    'allCourses'   => __('All courses'),
                    'allKinds'     => __('All module kinds'),
                    'onlyGaps'     => __('Only show gaps'),
                    'reset'        => __('Reset'),
                    'export'       => __('Export'),
                    'modules'      => __('Modules'),
                    'complete'     => __('Complete'),
                    'withGaps'     => __('With gaps'),
                    'noVideo'      => __('No video'),
                    'noPdf'        => __('No PDF'),
                    'noMindmap'    => __('No mindmap'),
                    'noTest'       => __('No test'),
                    'module'       => __('Module'),
                    'kind'         => __('Kind'),
                    'video'        => __('Video'),
                    'pdf'          => __('PDF'),
                    'mindmap'      => __('Mindmap'),
                    'test'         => __('Test'),
                    'other'        => __('Other'),
                    'missing'      => __('Missing'),
                    'courseFaq'    => __('Course FAQ'),
                    'noCourseFaq'  => __('No course FAQ'),
                    'noModules'    => __('This course has no modules.'),
                    'noMatches'    => __('No courses match these filters.'),
                    'noGaps'       => __('No gaps found — every module in this selection is complete.'),
                    'noAssessment' => __('No published assessment'),
                    'missingLabel' => __('Missing'),
                    'collapseAll'  => __('Collapse all'),
                    'expandAll'    => __('Expand all'),
                ],
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $courses = $this->report($filters);

        $headings = [
            'Course', 'Module', 'Position', 'Kind',
            'Video', 'PDF', 'Mindmap', 'Assessment',
            'Other content', 'Missing',
        ];

        $rows = new Collection;

        foreach ($courses as $course) {
            foreach ($course['modules'] as $module) {
                $rows->push([
                    $course['title'],
                    $module['title'],
                    $module['position'],
                    $module['kind'],
                    $module['counts']['video'],
                    $module['counts']['pdf'],
                    $module['counts']['mindmap'],
                    $module['has_assessment'] ? 'Yes' : 'No',
                    $module['other_total'],
                    $module['missing'] ? implode(', ', $module['missing']) : '—',
                ]);
            }
        }

        return Excel::download(new SheetExport($headings, $rows), 'content-coverage-report.xlsx');
    }

    /** No-op filter bag, for the unfiltered index payload. */
    private function neutralFilters(): array
    {
        return ['course' => null, 'kind' => null, 'gaps' => false];
    }

    /**
     * @return array{course: ?int, kind: ?string, gaps: bool}
     */
    private function filters(Request $request): array
    {
        return [
            'course' => ($c = $request->query('course')) !== null && $c !== '' ? (int) $c : null,
            'kind'   => ($k = $request->query('kind')) !== null && $k !== '' ? (string) $k : null,
            'gaps'   => $request->boolean('gaps'),
        ];
    }

    /**
     * Build the whole report. Returns a plain array so the view does no querying
     * and the export shares exactly the same shape.
     */
    private function report(array $filters): array
    {
        $courses = Course::query()
            ->with(['modules' => fn ($q) => $q->orderBy('position')])
            ->when($filters['course'], fn ($q, $id) => $q->where('id', $id))
            ->orderBy('title')
            ->get(['id', 'title']);

        // One grouped count covering every module and type at once.
        $counts = CourseContent::query()
            ->selectRaw('course_module_id, type, COUNT(*) as total')
            ->groupBy('course_module_id', 'type')
            ->get()
            ->groupBy('course_module_id')
            ->map(fn ($rows) => $rows->pluck('total', 'type'));

        // Absence of a row is the realistic "missing" signal: is_published
        // defaults to true, so an unpublished quiz is the rarer case — but it
        // still should not count as covered.
        $assessments = ModuleAssessment::query()
            ->where('is_published', true)
            ->whereNotNull('course_module_id')
            ->pluck('course_module_id')
            ->flip();

        $out = [];

        foreach ($courses as $course) {
            $modules = [];
            $faqTotal = 0;

            foreach ($course->modules as $module) {
                $moduleCounts = $counts->get($module->id, collect());

                // FAQ is course-wide; tally it up here rather than judging the
                // module that happens to hold the rows.
                $faqTotal += (int) $moduleCounts->get('faq', 0);

                $required = [];
                foreach (self::REQUIRED_TYPES as $type) {
                    $required[$type] = (int) $moduleCounts->get($type, 0);
                }

                $other = [];
                foreach (self::OPTIONAL_TYPES as $type) {
                    $other[$type] = (int) $moduleCounts->get($type, 0);
                }

                $hasAssessment = $assessments->has($module->id);

                $missing = [];
                foreach ($required as $type => $n) {
                    if ($n === 0) {
                        $missing[] = $type;
                    }
                }
                if (! $hasAssessment) {
                    $missing[] = 'assessment';
                }

                $row = [
                    'id'             => $module->id,
                    'title'          => $module->title,
                    'position'       => $module->position,
                    'kind'           => $module->kind,
                    'counts'         => $required,
                    'other'          => $other,
                    'other_total'    => array_sum($other),
                    'has_assessment' => $hasAssessment,
                    'missing'        => $missing,
                    'complete'       => $missing === [],
                ];

                if ($filters['kind'] !== null && $module->kind !== $filters['kind']) {
                    continue;
                }
                if ($filters['gaps'] && $row['complete']) {
                    continue;
                }

                $modules[] = $row;
            }

            // A course with no rows left after filtering is dropped, so "gaps
            // only" does not leave a page of empty course headers.
            if ($modules === [] && ($filters['gaps'] || $filters['kind'] !== null)) {
                continue;
            }

            $out[] = [
                'id'        => $course->id,
                'title'     => $course->title,
                'modules'   => $modules,
                'faq_total' => $faqTotal,
                'has_faq'   => $faqTotal > 0,
            ];
        }

        return $out;
    }

}
