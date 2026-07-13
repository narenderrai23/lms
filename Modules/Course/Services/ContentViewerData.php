<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Course\Http\Controllers\Portal\ContentStreamController;
use Modules\Course\Models\CourseContent;

/**
 * Builds the per-lesson media-viewer payload consumed by the Vue content page
 * (CourseContentVueController). It mirrors the computations in
 * CourseContentViewer::render() — signed stream URL, watermark, flipbook page
 * images, mind-map tree, FAQ HTML and the type/variant flags — but shaped as a
 * normalized array the client can render from, instead of Blade locals.
 *
 * Signed URLs come from ContentStreamController (the single source of truth), so
 * this never widens the surface for minting them: it only decides which fields a
 * given lesson needs. Callers must have already gated the lesson (released).
 */
class ContentViewerData
{
    /**
     * @return array<string, mixed> the viewer descriptor for one lesson
     */
    public static function for(CourseContent $content, bool $released): array
    {
        $student = Auth::guard('student')->user();
        $watermark = ($student->name ?? 'Student').' · '.($student->enrollment_number ?? $student->email);

        $viewer = [
            'type' => $content->type,
            'released' => $released,
            'watermark' => $watermark,
            'title' => $content->title,
        ];

        if (! $released) {
            return $viewer;
        }

        $streamUrl = ContentStreamController::signedUrl($content, 600);
        $ext = strtolower(pathinfo((string) $content->storage_path, PATHINFO_EXTENSION));
        $isImageExt = fn () => str_starts_with((string) $content->mime, 'image/')
            || in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true);

        switch ($content->type) {
            case 'video':
            case 'reel':
                $viewer['video'] = ($content->source === 'vimeo' && $content->external_id)
                    ? ['mode' => 'vimeo', 'vimeoId' => (string) $content->external_id]
                    : ['mode' => 'file', 'src' => $streamUrl];
                break;

            case 'audio':
                $viewer['audio'] = ['src' => $streamUrl];
                break;

            case 'pdf':
                if ($content->flipbookReady()) {
                    $pages = $content->page_count
                        ? collect(range(1, $content->page_count))
                            ->map(fn ($p) => ContentStreamController::pageImageSignedUrl($content, $p))
                            ->values()->all()
                        : [];
                    $viewer['pdf'] = ['state' => 'ready', 'pages' => $pages];
                } elseif ($content->pages_status === 'failed') {
                    $viewer['pdf'] = ['state' => 'failed', 'src' => $streamUrl];
                } else {
                    $viewer['pdf'] = ['state' => 'preparing'];
                }
                break;

            case 'mindmap':
                if ($content->isInteractiveMindmap()) {
                    $viewer['mindmap'] = [
                        'variant' => 'interactive',
                        'tree' => MindmapOutline::toTree((string) $content->body, $content->title),
                    ];
                } elseif ($isImageExt()) {
                    $viewer['mindmap'] = ['variant' => 'image', 'src' => $streamUrl];
                } else {
                    $viewer['mindmap'] = ['variant' => 'pdf', 'src' => $streamUrl];
                }
                break;

            case 'faq':
                if ($content->isTextFaq()) {
                    $viewer['faq'] = [
                        'variant' => 'text',
                        'html' => preg_replace(
                            '~(https?://[^\s<]+)~',
                            '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>',
                            nl2br(e(trim((string) $content->body)))
                        ),
                    ];
                } elseif ($content->source === 'upload' && $isImageExt()) {
                    $viewer['faq'] = ['variant' => 'image', 'src' => $streamUrl];
                } else {
                    $viewer['faq'] = ['variant' => 'pdf', 'src' => $streamUrl];
                }
                break;
        }

        return $viewer;
    }
}
