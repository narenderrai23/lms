<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Models\Course;
use Modules\Course\Services\CourseModulesPayload;
use Modules\Course\Services\FaqImporter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin: file-download endpoints for a course's FAQ list (Excel template +
 * export). Adding the FAQ items and importing an uploaded sheet are handled by
 * the "Modules & Content" Livewire manager {@see \Modules\Course\Livewire\ModulesManager};
 * the import parsing itself lives in {@see \Modules\Course\Services\FaqImporter}.
 */
class CourseFaqController extends Controller
{
    /** Column order shared by the template and the export (round-trippable). */
    private const COLUMNS = ['module', 'question', 'answer', 'release_day'];

    /**
     * Import an uploaded Excel/CSV FAQ list into the course. Backs the "Import
     * FAQ" panel of the Vue modules island (formerly the Livewire
     * ModulesManager::importFaq). Returns the refreshed modules tree + a notice
     * on success, or a 422 with the per-row errors so the panel can list them.
     */
    public function import(Request $request, Course $course, FaqImporter $importer): JsonResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['file' => __('course::text.import_file')]
        );

        $result = $importer->import($course, $request->file('file'));

        if (! empty($result['errors'])) {
            return response()->json(['errors' => $result['errors']], 422);
        }

        logUserAccess("Course FAQ Import | Course: {$course->id} | Rows: {$result['count']}");

        return response()->json([
            'notice'  => __('course::text.faq_import_success', ['count' => $result['count']]),
            'modules' => CourseModulesPayload::modules($course),
        ]);
    }

    /**
     * Download a ready-to-fill Excel template (header + one example row).
     */
    public function importTemplate(Course $course): BinaryFileResponse
    {
        $example = new Collection([[
            $course->modules()->orderBy('position')->value('title') ?? 'Module 1',
            'How long do I have access to this course?',
            'Your enrollment stays active for the full duration shown on the course page.',
            1,
        ]]);

        return Excel::download(new SheetExport(self::COLUMNS, $example), 'course-faq-template.xlsx');
    }

    /**
     * Export the course's FAQ items to an Excel file. The column layout matches
     * the importer exactly, so an exported file can be edited and re-imported.
     */
    public function export(Course $course): BinaryFileResponse
    {
        $course->load([
            'modules' => fn ($q) => $q->orderBy('position'),
            'modules.contents' => fn ($q) => $q->where('type', 'faq')->orderBy('position'),
        ]);

        $rows = new Collection;
        foreach ($course->modules as $module) {
            foreach ($module->contents as $faq) {
                $rows->push([
                    $module->title,
                    $faq->title,
                    (string) $faq->body,
                    $faq->release_day,
                ]);
            }
        }

        $slug = preg_replace('/[^a-z0-9]+/i', '-', trim((string) $course->title)) ?: 'course';
        $filename = strtolower(trim($slug, '-')).'-faq.xlsx';

        logUserAccess("Course FAQ Export | Course: {$course->id} | Rows: {$rows->count()}");

        return Excel::download(new SheetExport(self::COLUMNS, $rows), $filename);
    }
}
