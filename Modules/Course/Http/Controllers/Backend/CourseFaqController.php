<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Models\Course;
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
