<?php

namespace Modules\Course\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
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
 *   php artisan course:rasterize-pdf --all --force    # redo even ready ones
 *
 * Content whose page images are already generated (flipbookReady) is skipped so
 * the command is safe to re-run; pass --force to re-rasterize it anyway.
 */
class RasterizePdfContent extends Command
{
    protected $signature = 'course:rasterize-pdf
        {content? : CourseContent id to process}
        {--all : Process all PDF upload content}
        {--failed : With --all, only those not yet ready}
        {--force : Re-rasterize even if page images already exist}';

    protected $description = 'Rasterize PDF course content into protected flipbook page images';

    public function handle(PdfPageRasterizer $rasterizer): int
    {
        $contents = $this->resolveContents();

        if ($contents->isEmpty()) {
            $this->warn('No matching PDF content found.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $failures = 0;
        $skipped = 0;

        foreach ($contents as $content) {
            // Already rasterized into page images — skip so re-runs don't redo
            // work (and don't churn the images), unless --force is given.
            if (! $force && $content->flipbookReady()) {
                $skipped++;
                $this->line("Skipping #{$content->id}: {$content->title} (already {$content->page_count} pages)");

                continue;
            }

            $this->line("Processing #{$content->id}: {$content->title}");

            try {
                $rasterizer->rasterize($content);
                $this->info("  ✓ {$content->fresh()->page_count} pages");
            } catch (\Throwable $e) {
                $failures++;
                $this->error("  ✗ {$e->getMessage()}");
            }
        }

        $processed = $contents->count() - $skipped;

        $this->newLine();
        $this->info("Done. {$processed} processed, {$skipped} skipped, {$failures} failed.");

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return Collection<int, CourseContent>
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
            ->where('type', 'pdf');

        if ($this->option('failed')) {
            $query->where(fn ($q) => $q->whereNull('pages_status')->orWhere('pages_status', '!=', 'ready'));
        }

        return $query->get()->values();
    }
}
