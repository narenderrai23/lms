<?php

namespace Modules\Course\Console\Commands;

use Illuminate\Console\Command;
use Modules\Course\Models\CourseContent;
use Modules\Course\Services\PdfPageRasterizer;

/**
 * (Re)generate flipbook page images for PDF content synchronously. Useful for
 * backfilling existing PDFs and for re-running a conversion that failed,
 * without needing a queue worker.
 *
 *   php artisan course:rasterize-pdf 42      # one content row
 *   php artisan course:rasterize-pdf --all   # every PDF upload
 *   php artisan course:rasterize-pdf --all --failed   # only failed/unprocessed
 */
class RasterizePdfContent extends Command
{
    protected $signature = 'course:rasterize-pdf
        {content? : CourseContent id to process}
        {--all : Process all PDF upload content}
        {--failed : With --all, only those not yet ready}';

    protected $description = 'Rasterize PDF course content into protected flipbook page images';

    public function handle(PdfPageRasterizer $rasterizer): int
    {
        $contents = $this->resolveContents();

        if ($contents->isEmpty()) {
            $this->warn('No matching PDF content found.');

            return self::SUCCESS;
        }

        $failures = 0;

        foreach ($contents as $content) {
            $this->line("Processing #{$content->id}: {$content->title}");

            try {
                $rasterizer->rasterize($content);
                $this->info("  ✓ {$content->fresh()->page_count} pages");
            } catch (\Throwable $e) {
                $failures++;
                $this->error("  ✗ {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("Done. {$contents->count()} processed, {$failures} failed.");

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return \Illuminate\Support\Collection<int, CourseContent>
     */
    private function resolveContents()
    {
        if ($id = $this->argument('content')) {
            return CourseContent::whereKey($id)->get();
        }

        if (! $this->option('all')) {
            $this->error('Provide a content id or use --all.');

            return collect();
        }

        $query = CourseContent::query()
            ->where('source', 'upload')
            ->whereIn('type', CourseContent::FLIPBOOK_TYPES);

        if ($this->option('failed')) {
            $query->where(fn ($q) => $q->whereNull('pages_status')->orWhere('pages_status', '!=', 'ready'));
        }

        // A flipbook-capable type (e.g. slides) may hold a video rather than a
        // PDF; only PDFs are rasterizable.
        return $query->get()->filter->isPdfFile()->values();
    }
}
