<?php

namespace Modules\Course\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Course\Models\CourseContent;
use Modules\Course\Services\PdfPageRasterizer;

/**
 * Rasterizes an uploaded PDF content into per-page WebP images for the
 * protected flipbook viewer. Dispatched after a PDF is uploaded/replaced.
 *
 * Large documents can take a while, so this runs off the request on the queue.
 */
class ConvertPdfToImages implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Allow a couple of retries for transient host issues. */
    public int $tries = 3;

    /** Generous ceiling for big multi-hundred-page documents. */
    public int $timeout = 1800;

    public function __construct(public int $contentId)
    {
    }

    public function handle(PdfPageRasterizer $rasterizer): void
    {
        $content = CourseContent::find($this->contentId);

        if (! $content || ! $content->usesFlipbook()) {
            // Content was deleted or its type changed away from PDF before the
            // job ran — nothing to do.
            return;
        }

        $rasterizer->rasterize($content);
    }

    /**
     * Mark the row failed so the viewer can fall back gracefully and an admin
     * can re-trigger conversion.
     */
    public function failed(\Throwable $e): void
    {
        Log::error("PDF rasterization failed for content {$this->contentId}: {$e->getMessage()}");

        CourseContent::whereKey($this->contentId)->update(['pages_status' => 'failed']);
    }
}
