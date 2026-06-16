<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\Storage;
use Modules\Course\Models\CourseContent;
use RuntimeException;
use Spatie\PdfToImage\Enums\OutputFormat;
use Spatie\PdfToImage\Pdf;

/**
 * Converts an uploaded PDF content's pages into private WebP images for the
 * protected flipbook viewer. The original PDF stays on the private disk and is
 * never delivered to students once the page images are ready.
 *
 * Requires the imagick PHP extension and Ghostscript on the host.
 */
class PdfPageRasterizer
{
    /** Render DPI fallback when config is absent (sharp on HiDPI screens). */
    private const DEFAULT_RESOLUTION = 220;

    /** WebP compression quality fallback (0-100). */
    private const DEFAULT_QUALITY = 92;

    /**
     * (Re)generate the page images for a PDF content row. Marks the row
     * "processing" while it runs, then "ready" with the page count, or
     * "failed" if conversion throws.
     *
     * @throws RuntimeException when the content isn't a rasterizable upload or
     *                          its source file is missing.
     */
    public function rasterize(CourseContent $content): void
    {
        if (! $content->usesFlipbook()) {
            throw new RuntimeException("Content {$content->id} is not a flipbook (pdf upload) type.");
        }

        $sourceDisk = Storage::disk($content->storage_disk);

        if (! $content->storage_path || ! $sourceDisk->exists($content->storage_path)) {
            $content->update(['pages_status' => 'failed']);
            throw new RuntimeException("Source PDF missing for content {$content->id}.");
        }

        $content->update(['pages_status' => 'processing']);

        // Page images live on the private "local" disk under a per-content dir.
        // loadMissing is an explicit eager load, so it's safe even when the app
        // has lazy loading disabled (preventLazyLoading).
        $content->loadMissing('module');
        $courseId  = $content->module->course_id;
        $pagesDir  = "course-content/{$courseId}/pages/{$content->id}";
        $pagesDisk = Storage::disk('local');

        // Start from a clean directory so re-processing never leaves stale pages
        // from a previous (possibly longer) version of the document.
        $pagesDisk->deleteDirectory($pagesDir);
        $pagesDisk->makeDirectory($pagesDir);

        $sourceAbsolute = $sourceDisk->path($content->storage_path);
        $pagesAbsolute  = $pagesDisk->path($pagesDir);

        $resolution = (int) config('course.flipbook.resolution', self::DEFAULT_RESOLUTION);
        $quality    = (int) config('course.flipbook.quality', self::DEFAULT_QUALITY);

        try {
            $paths = (new Pdf($sourceAbsolute))
                ->format(OutputFormat::Webp)
                ->resolution($resolution)
                ->quality($quality)
                ->saveAllPages($pagesAbsolute, 'page-');
        } catch (\Throwable $e) {
            $pagesDisk->deleteDirectory($pagesDir);
            $content->update(['pages_status' => 'failed']);
            throw $e;
        }

        $pageCount = count($paths);

        if ($pageCount === 0) {
            $pagesDisk->deleteDirectory($pagesDir);
            $content->update(['pages_status' => 'failed']);
            throw new RuntimeException("PDF for content {$content->id} produced no pages.");
        }

        $content->update([
            'pages_dir'    => $pagesDir,
            'page_count'   => $pageCount,
            'pages_status' => 'ready',
        ]);
    }
}
