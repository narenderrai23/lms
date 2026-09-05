<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class CourseContent extends Model
{
    use HasFactory, SoftDeletes;

    // protected $table = 'course_contents';

    protected $fillable = [
        'course_module_id', 'title', 'summary', 'type',
        'source', 'external_id', 'external_url', 'body',
        'storage_disk', 'storage_path', 'mime', 'size_bytes',
        'duration_seconds',
        'page_count', 'pages_status', 'pages_dir',
        'position', 'language',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'page_count' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    /**
     * True when this is an uploaded content type that should be shown as a
     * page-image flipbook rather than streamed as its original file — i.e. an
     * uploaded PDF.
     */
    public function usesFlipbook(): bool
    {
        return $this->source === 'upload'
            && $this->type === 'pdf'
            && $this->isPdfFile();
    }

    /**
     * True when the uploaded file is a PDF (by mime or extension).
     */
    public function isPdfFile(): bool
    {
        return str_contains((string) $this->mime, 'pdf')
            || strtolower(pathinfo((string) $this->storage_path, PATHINFO_EXTENSION)) === 'pdf';
    }

    /**
     * True when this is a data-driven mind map authored as an outline (stored in
     * `body`) and rendered client-side with markmap, rather than an uploaded
     * image/PDF.
     */
    public function isInteractiveMindmap(): bool
    {
        return $this->type === 'mindmap' && $this->source === 'markmap';
    }

    /**
     * True when this is a FAQ item authored as typed text (stored in `body`)
     * rather than an uploaded PDF/image.
     */
    public function isTextFaq(): bool
    {
        return $this->type === 'faq' && $this->source === 'text';
    }

    /**
     * True when the flipbook page images have been generated and are ready to
     * display.
     */
    public function flipbookReady(): bool
    {
        return $this->usesFlipbook()
            && $this->pages_status === 'ready'
            && $this->page_count > 0
            && $this->pages_dir;
    }

    /**
     * Private-disk path of a single rasterized page image (1-based).
     */
    public function pageImagePath(int $page): string
    {
        return rtrim((string) $this->pages_dir, '/')."/page-{$page}.webp";
    }

    /**
     * True when this row's uploaded source file is actually present on its disk.
     *
     * The upload reports and `course:pdf-status` both need to tell a lost file
     * from a mislinked disk/path, and a row can outlive its file (a restored
     * database against an empty storage volume, a botched disk migration). Rows
     * that were never uploads — Vimeo videos, typed FAQs, markmap mindmaps —
     * have no file to find and answer false.
     *
     * Costs one filesystem stat per call, so callers should page or chunk.
     */
    public function fileExists(): bool
    {
        if ($this->source !== 'upload' || ! $this->storage_disk || ! $this->storage_path) {
            return false;
        }

        try {
            return Storage::disk($this->storage_disk)->exists($this->storage_path);
        } catch (\Throwable) {
            // An unconfigured or unreachable disk is reported as "not found"
            // rather than blowing up a whole report page.
            return false;
        }
    }

    /**
     * Upload size as a short human string ("4.2 MB"), or an em dash when the
     * row carries no size — nothing here is precise enough to warrant more than
     * one decimal place.
     */
    public function sizeForHumans(): string
    {
        $bytes = (int) $this->size_bytes;

        if ($bytes <= 0) {
            return '—';
        }

        foreach (['B', 'KB', 'MB', 'GB'] as $i => $unit) {
            $scaled = $bytes / (1024 ** $i);

            if ($scaled < 1024 || $unit === 'GB') {
                return round($scaled, $i === 0 ? 0 : 1).' '.$unit;
            }
        }

        return $bytes.' B';
    }

    /**
     * Where this row sits in the PDF flipbook pipeline, as one of:
     *
     *   ready      page images generated and complete
     *   failed     conversion errored (see the ConvertPdfToImages job)
     *   queued     pending or processing — waiting on a queue worker
     *   incomplete marked ready but missing its page count or directory
     *   none       an eligible PDF that has never been converted
     *   stale      a non-flipbook row still carrying a pages_status from an
     *              earlier life (legacy ppt uploads); conversion cannot apply
     *   n/a        not a PDF upload and carrying no status
     *
     * Kept here rather than in the report controller so the console commands and
     * the viewer agree with the report on what each row's state means.
     */
    public function flipbookState(): string
    {
        if (! $this->usesFlipbook()) {
            return $this->pages_status ? 'stale' : 'n/a';
        }

        if ($this->flipbookReady()) {
            return 'ready';
        }

        return match ($this->pages_status) {
            'failed' => 'failed',
            'pending', 'processing' => 'queued',
            // Marked ready but flipbookReady() disagrees — the page count or
            // directory is missing, so the viewer would show nothing. Calling
            // this "never converted" would hide a half-written conversion.
            'ready' => 'incomplete',
            default => 'none',
        };
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    /**
     * The lesson title prefixed with its module number — e.g.
     * "Module 1: Trainer Video" — for the student content outline. Requires the
     * `module` relation to be loaded (callers set it); falls back to the plain
     * title when it isn't, so this never triggers a lazy load.
     */
    protected function moduleTitle(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->relationLoaded('module') && $this->module
                ? 'Module '.$this->module->position.': '.$this->title
                : $this->title,
        );
    }

    /**
     * True when this content streams from an external provider (Vimeo) rather
     * than an uploaded file on a private disk.
     */
    public function isExternal(): bool
    {
        return $this->source === 'vimeo';
    }

    /**
     * Extract the numeric Vimeo id from any common Vimeo link or a bare id.
     * Supports vimeo.com/123, player.vimeo.com/video/123, and private links
     * such as vimeo.com/123/abcdef (the hash is preserved in external_url).
     */
    public static function parseVimeoId(string $input): ?string
    {
        $input = trim($input);

        if (ctype_digit($input)) {
            return $input;
        }

        if (preg_match('~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)~i', $input, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Player embed URL for a Vimeo video. Returns null for non-Vimeo content.
     * Disables the download button and hides extra player chrome.
     */
    public function vimeoEmbedUrl(): ?string
    {
        if (! $this->isExternal() || ! $this->external_id) {
            return null;
        }

        $params = http_build_query([
            'badge' => 0,
            'autopause' => 0,
            'byline' => 0,
            'portrait' => 0,
            'title' => 0,
            'dnt' => 1,
        ]);

        return "https://player.vimeo.com/video/{$this->external_id}?{$params}";
    }
}
