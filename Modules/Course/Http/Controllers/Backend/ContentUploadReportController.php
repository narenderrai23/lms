<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin backend: Content Upload Report.
 *
 * An inventory of every file the catalogue holds — what was uploaded, where it
 * lives, how big it is, and crucially whether the file is still there. A row can
 * outlive its file (a database restored against an empty storage volume, a disk
 * migration that missed a directory), and until now the only way to find that
 * out was `php artisan course:pdf-status`, which covers PDFs alone.
 *
 * Scope is deliberately wider than uploads: content that streams from Vimeo or
 * is authored in place (typed FAQs, markmap mindmaps) is listed too, because
 * "which lessons have no file and are not supposed to have one" is exactly the
 * question that makes a missing-file count trustworthy. The `source` column
 * separates them, and only `upload` rows are ever counted as missing.
 *
 * Read-only, gated at the route level (view_courses).
 *
 * Cost: one filesystem stat per upload row, so the listing pages and the export
 * chunks. Storage totals are summed in SQL over the filtered set.
 */
class ContentUploadReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $rows = $this->query($filters)
            ->orderByDesc('course_contents.id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (CourseContent $c) => $this->decorate($c));

        logUserAccess('Content Upload Report');

        return view('course::backend.reports.content-uploads', [
            'rows' => $rows,
            'filters' => $filters,
            'summary' => $this->summary($filters),
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'types' => $this->distinct('type'),
            'sources' => $this->distinct('source'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);

        $headings = [
            'ID', 'Course', 'Module', 'Title', 'Type', 'Source',
            'File on disk', 'Size', 'Size (bytes)', 'Disk', 'Path', 'Mime',
            'Duration (s)', 'Pages', 'Uploaded',
        ];

        $rows = new Collection;

        $this->query($filters)->orderBy('course_contents.id')->chunk(200, function ($chunk) use ($rows) {
            foreach ($chunk as $content) {
                $c = $this->decorate($content);

                $rows->push([
                    $c->id,
                    $c->module?->course?->title ?? '—',
                    $c->module?->title ?? '—',
                    $c->title,
                    $c->type,
                    $c->source,
                    $c->is_upload ? ($c->file_present ? 'Yes' : 'MISSING') : 'n/a',
                    $c->sizeForHumans(),
                    (int) $c->size_bytes,
                    $c->storage_disk ?: '—',
                    $c->storage_path ?: '—',
                    $c->mime ?: '—',
                    (int) $c->duration_seconds ?: '',
                    (int) $c->page_count ?: '',
                    $c->created_at?->toDateTimeString() ?? '',
                ]);
            }
        });

        return Excel::download(new SheetExport($headings, $rows), 'content-upload-report.xlsx');
    }

    /**
     * @return array{q:string, course:?int, type:?string, source:?string, missing:bool}
     */
    private function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'course' => ($c = $request->query('course')) !== null && $c !== '' ? (int) $c : null,
            'type' => ($t = $request->query('type')) !== null && $t !== '' ? (string) $t : null,
            'source' => ($s = $request->query('source')) !== null && $s !== '' ? (string) $s : null,
            'missing' => $request->boolean('missing'),
        ];
    }

    /**
     * @param  array{q:string, course:?int, type:?string, source:?string, missing:bool}  $filters
     */
    private function query(array $filters): Builder
    {
        $query = CourseContent::query()
            ->with(['module:id,course_id,title,position', 'module.course:id,title'])
            ->when($filters['course'], fn ($q, $id) => $q->whereHas('module', fn ($m) => $m->where('course_id', $id)))
            ->when($filters['type'], fn ($q, $t) => $q->where('type', $t))
            ->when($filters['source'], fn ($q, $s) => $q->where('source', $s))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];
                $q->where(fn ($sub) => $sub
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('storage_path', 'like', "%{$term}%")
                    ->orWhereHas('module', fn ($m) => $m->where('title', 'like', "%{$term}%")));
            });

        // Presence is a filesystem fact, not a column, so narrow to the ids that
        // fail the stat and let the database paginate those. Only upload rows
        // are considered — a Vimeo video has no file to be missing.
        if ($filters['missing']) {
            $ids = (clone $query)
                ->where('source', 'upload')
                ->get()
                ->reject(fn (CourseContent $c) => $c->fileExists())
                ->pluck('id');

            $query->whereIn('course_contents.id', $ids);
        }

        return $query;
    }

    /**
     * Totals for the summary tiles over the filtered set: how many rows, how
     * many are uploads, how much they weigh, and how many have lost their file.
     */
    private function summary(array $filters): array
    {
        $base = $this->query($filters);

        $uploads = (clone $base)->where('source', 'upload')->get();

        return [
            'total' => (clone $base)->count(),
            'uploads' => $uploads->count(),
            'bytes' => (int) $uploads->sum('size_bytes'),
            'missing' => $uploads->reject(fn (CourseContent $c) => $c->fileExists())->count(),
        ];
    }

    /**
     * The values actually present in a column, so the filter dropdowns offer
     * what the catalogue holds rather than a hardcoded list that drifts from it
     * (the retired `ppt` type still has rows, and should stay findable).
     *
     * @return array<int, string>
     */
    private function distinct(string $column): array
    {
        return CourseContent::query()
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->all();
    }

    /** Attach the computed columns the view and export both read. */
    private function decorate(CourseContent $content): CourseContent
    {
        $content->is_upload = $content->source === 'upload';
        $content->file_present = $content->is_upload && $content->fileExists();

        return $content;
    }
}
