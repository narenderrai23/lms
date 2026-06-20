<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseContent extends Model
{
    use HasFactory, SoftDeletes;

    // protected $table = 'course_contents';

    protected $fillable = [
        'course_module_id', 'title', 'summary', 'type',
        'source', 'external_id', 'external_url', 'body',
        'storage_disk', 'storage_path', 'mime', 'size_bytes',
        'page_count', 'pages_status', 'pages_dir',
        'position', 'release_day', 'release_at', 'language',
    ];

    /**
     * Content types whose uploaded file is rasterized into per-page images and
     * presented as a protected flipbook (the original file is never served to
     * students) — but only when the uploaded file is actually a PDF. "Course
     * Slides" (ppt) accepts either a PDF (flipbook) or a video (player), so the
     * type alone isn't enough; see usesFlipbook()/isPdfFile().
     */
    public const FLIPBOOK_TYPES = ['pdf', 'ppt'];

    protected function casts(): array
    {
        return [
            'release_at' => 'datetime',
            'release_day' => 'integer',
            'position' => 'integer',
            'page_count' => 'integer',
        ];
    }

    /**
     * True when this is an uploaded content type that should be shown as a
     * page-image flipbook rather than streamed as its original file. A
     * flipbook-capable type only flipbooks when its file is actually a PDF, so
     * a "slides" (ppt) item uploaded as a video falls through to the player.
     */
    public function usesFlipbook(): bool
    {
        return $this->source === 'upload'
            && in_array($this->type, self::FLIPBOOK_TYPES, true)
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
     * True when this is an uploaded video file (by mime or extension). Used for
     * "slides" (ppt) content that was uploaded as a video rather than a PDF.
     */
    public function isVideoFile(): bool
    {
        return $this->source === 'upload'
            && (str_starts_with((string) $this->mime, 'video/')
                || in_array(
                    strtolower(pathinfo((string) $this->storage_path, PATHINFO_EXTENSION)),
                    ['mp4', 'webm', 'mov', 'm4v'],
                    true
                ));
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

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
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
            'badge'    => 0,
            'autopause' => 0,
            'byline'   => 0,
            'portrait' => 0,
            'title'    => 0,
            'dnt'      => 1,
        ]);

        return "https://player.vimeo.com/video/{$this->external_id}?{$params}";
    }

    public function isReleasedFor(CourseEnrollment $enrollment, ?\DateTimeInterface $now = null): bool
    {
        $now ??= now();

        if ($this->release_at && $this->release_at->isFuture()) {
            return false;
        }

        if (! $enrollment->started_at) {
            return $this->release_day <= 1;
        }

        $daysSinceStart = $enrollment->started_at->diffInDays($now) + 1;

        return $daysSinceStart >= $this->release_day;
    }
}
