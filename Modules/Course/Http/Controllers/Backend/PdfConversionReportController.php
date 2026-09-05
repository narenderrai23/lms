<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Exports\SheetExport;
use Modules\Course\Jobs\ConvertPdfToImages;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin backend: PDF Conversion Report.
 *
 * Uploaded PDFs are never served to students as PDFs — they are rasterized into
 * per-page WebP images and shown in the protected flipbook viewer. That happens
 * on the queue (ConvertPdfToImages) and needs imagick + ghostscript on the host,
 * so it fails in ways nothing in the admin UI used to show: the dashboard's
 * "PDF conversions failed" tile linked to the Content Coverage report, which
 * counts content rows and knows nothing about conversion state.
 *
 * This report is that missing screen. Every row lands in exactly one state from
 * CourseContent::flipbookState() — ready, failed, queued, incomplete, none, or
 * stale — and each state has a remedy the page can carry out:
 *
 *   failed / none / incomplete → Retry (re-queue ConvertPdfToImages)
 *   queued                     → nothing to do but check the worker is alive
 *   stale                      → Clear (drop a status the row cannot act on)
 *
 * Read-only viewing is gated on view_courses; the retry and clear actions are
 * writes and require edit_courses, matching the module-unlock toggle.
 *
 * A note on cost: the "source file on disk?" column is one filesystem stat per
 * row. That is why the listing is paginated and the export chunks.
 */
class PdfConversionReportController extends Controller
{
    /** States a retry can actually do something about. */
    private const RETRYABLE = ['failed', 'none', 'incomplete'];

    /** Filterable states, in the order the summary tiles read. */
    private const STATES = ['failed', 'queued', 'incomplete', 'none', 'ready', 'stale'];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $rows = $this->query($filters)
            ->orderBy('course_contents.id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (CourseContent $c) => $this->decorate($c));

        // The state lives in flipbookState(), not in a column, so the summary is
        // counted over the whole candidate set rather than with a GROUP BY.
        // Bounded by the number of PDF uploads (tens), not by the catalogue.
        $summary = $this->summary();

        logUserAccess('PDF Conversion Report');

        return view('course::backend.reports.pdf-conversions', [
            'rows' => $rows,
            'filters' => $filters,
            'summary' => $summary,
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'states' => $this->stateLabels(),
            'retryable' => self::RETRYABLE,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);

        $headings = [
            'ID', 'Course', 'Module', 'Title', 'State',
            'Pages', 'Source file on disk', 'Size', 'Disk', 'Path', 'Updated',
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
                    $this->stateLabels()[$c->state] ?? $c->state,
                    $c->page_count ?: 0,
                    $c->file_present ? 'Yes' : 'No',
                    $c->sizeForHumans(),
                    $c->storage_disk ?: '—',
                    $c->storage_path ?: '—',
                    $c->updated_at?->toDateTimeString() ?? '',
                ]);
            }
        });

        return Excel::download(new SheetExport($headings, $rows), 'pdf-conversion-report.xlsx');
    }

    /**
     * Re-queue one conversion.
     *
     * Mirrors CourseContentsController::regenerateFlipbook — mark the row
     * pending so the badge reflects work in flight, then dispatch. Nothing here
     * converts inline: a big document would blow the request timeout, which is
     * why the job exists.
     */
    public function retry(int $content): RedirectResponse
    {
        $courseContent = CourseContent::findOrFail($content);

        if (! $courseContent->usesFlipbook()) {
            flash(__('course::text.pdf_report_retry_not_pdf', ['title' => $courseContent->title]))->warning();

            return back();
        }

        // Rasterizing reads the uploaded PDF. With the file gone the job can only
        // fail again, so refuse rather than queue work that is certain to error.
        if (! $courseContent->fileExists()) {
            flash(__('course::text.pdf_report_retry_no_file', ['title' => $courseContent->title]))->warning();

            return back();
        }

        $courseContent->update(['pages_status' => 'pending']);
        ConvertPdfToImages::dispatch($courseContent->id);

        logUserAccess("PDF Conversion Retry | Content: {$courseContent->id}");

        flash(__('course::text.pdf_report_retry_queued', ['title' => $courseContent->title]))->success();

        return back();
    }

    /**
     * Re-queue every conversion that a retry can help — failed, never-converted
     * and half-written rows. Rows already queued are left alone so pressing this
     * twice does not pile duplicate jobs onto a worker that is simply busy.
     */
    public function retryAll(Request $request): RedirectResponse
    {
        $ids = $this->candidates()
            ->filter(fn (CourseContent $c) => $this->isRetryable($c))
            ->pluck('id');

        if ($ids->isEmpty()) {
            flash(__('course::text.pdf_report_retry_none'))->warning();

            return back();
        }

        CourseContent::whereIn('id', $ids)->update(['pages_status' => 'pending']);

        foreach ($ids as $id) {
            ConvertPdfToImages::dispatch($id);
        }

        logUserAccess('PDF Conversion Retry All | Count: '.$ids->count());

        flash(__('course::text.pdf_report_retry_all_queued', ['count' => $ids->count()]))->success();

        return back();
    }

    /**
     * Drop the leftover pages_status from rows that are not flipbook PDFs.
     *
     * These are legacy uploads (the ppt type was removed from the UI but its
     * rows remain) whose status the pipeline can never move off "pending", so
     * they would otherwise sit in the queued tile forever. CourseContentWriter
     * already nulls the column when content stops being a flipbook; this is the
     * same cleanup applied to rows written before it did.
     */
    public function clearStale(Request $request): RedirectResponse
    {
        $ids = $this->candidates()
            ->filter(fn (CourseContent $c) => $c->flipbookState() === 'stale')
            ->pluck('id');

        if ($ids->isEmpty()) {
            flash(__('course::text.pdf_report_stale_none'))->warning();

            return back();
        }

        CourseContent::whereIn('id', $ids)->update([
            'pages_status' => null,
            'pages_dir' => null,
            'page_count' => null,
        ]);

        logUserAccess('PDF Conversion Clear Stale | Count: '.$ids->count());

        flash(__('course::text.pdf_report_stale_cleared', ['count' => $ids->count()]))->success();

        return back();
    }

    /**
     * @return array{q:string, course:?int, state:?string, missing:bool}
     */
    private function filters(Request $request): array
    {
        $state = (string) $request->query('state', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'course' => ($c = $request->query('course')) !== null && $c !== '' ? (int) $c : null,
            'state' => in_array($state, self::STATES, true) ? $state : null,
            'missing' => $request->boolean('missing'),
        ];
    }

    /**
     * Every row the flipbook pipeline has an opinion about: PDF uploads, plus
     * anything still carrying a pages_status from an earlier life. The second
     * half is what surfaces the stale rows — without it they are invisible
     * everywhere except the queued count on the dashboard.
     */
    private function baseQuery(): Builder
    {
        return CourseContent::query()
            ->with(['module:id,course_id,title,position', 'module.course:id,title'])
            ->where(function ($q) {
                $q->where(fn ($pdf) => $pdf->where('source', 'upload')->where('type', 'pdf'))
                    ->orWhereNotNull('pages_status');
            });
    }

    /**
     * The candidate set as a collection, for the counts and the bulk actions.
     * Bounded by the number of PDF uploads, so loading it whole is cheaper than
     * the repeated queries a per-state count would need.
     *
     * @return \Illuminate\Support\Collection<int, CourseContent>
     */
    private function candidates(): Collection
    {
        return $this->baseQuery()->get();
    }

    /**
     * @param  array{q:string, course:?int, state:?string, missing:bool}  $filters
     */
    private function query(array $filters): Builder
    {
        $query = $this->baseQuery()
            ->when($filters['course'], fn ($q, $id) => $q->whereHas('module', fn ($m) => $m->where('course_id', $id)))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];
                $q->where(fn ($sub) => $sub
                    ->where('title', 'like', "%{$term}%")
                    ->orWhereHas('module', fn ($m) => $m->where('title', 'like', "%{$term}%")));
            });

        // State is computed, not stored, so it cannot go in the SQL. Narrow to
        // the matching ids first and let the database paginate those.
        if ($filters['state'] !== null || $filters['missing']) {
            $ids = $this->candidates()
                ->when($filters['state'] !== null, fn ($rows) => $rows->filter(
                    fn (CourseContent $c) => $c->flipbookState() === $filters['state']
                ))
                ->when($filters['missing'], fn ($rows) => $rows->reject(
                    fn (CourseContent $c) => $c->fileExists()
                ))
                ->pluck('id');

            $query->whereIn('course_contents.id', $ids);
        }

        return $query;
    }

    /** Per-state totals for the summary tiles, plus the missing-file count. */
    private function summary(): array
    {
        $rows = $this->candidates();

        $counts = [];
        foreach (self::STATES as $state) {
            $counts[$state] = $rows->filter(fn (CourseContent $c) => $c->flipbookState() === $state)->count();
        }

        $counts['total'] = $rows->count();

        // Only an upload can be missing a file; anything else has none to lose.
        $counts['missing'] = $rows
            ->where('source', 'upload')
            ->reject(fn (CourseContent $c) => $c->fileExists())
            ->count();

        $counts['retryable'] = $rows->filter(fn (CourseContent $c) => $this->isRetryable($c))->count();

        return $counts;
    }

    /** Attach the computed columns the view and export both read. */
    private function decorate(CourseContent $content): CourseContent
    {
        $content->state = $content->flipbookState();
        $content->file_present = $content->fileExists();
        $content->can_retry = $content->file_present && in_array($content->state, self::RETRYABLE, true);

        return $content;
    }

    /**
     * True when re-queueing this row could actually change its outcome: it is in
     * a state a conversion can move, and its source PDF is still on disk.
     *
     * The file check matters more than it looks — a row whose upload has gone
     * missing sits in "failed" forever, and without this the retry buttons would
     * cheerfully queue jobs that cannot succeed.
     */
    private function isRetryable(CourseContent $content): bool
    {
        return in_array($content->flipbookState(), self::RETRYABLE, true)
            && $content->fileExists();
    }

    /** @return array<string, string> */
    private function stateLabels(): array
    {
        return [
            'failed' => __('Failed'),
            'queued' => __('Queued'),
            'incomplete' => __('Incomplete'),
            'none' => __('Not converted'),
            'ready' => __('Ready'),
            'stale' => __('Stale status'),
        ];
    }
}
