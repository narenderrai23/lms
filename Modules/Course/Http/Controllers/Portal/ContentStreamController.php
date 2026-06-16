<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentStreamController extends Controller
{
    /**
     * Single-file streamer for self-hosted content (uploaded audio, documents,
     * and any uploaded video). Video served from Vimeo is embedded directly and
     * never passes through this route.
     */
    public function stream(Request $request, int $contentId): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403, 'Invalid or expired stream link.');

        [$content, $enrollment] = $this->resolveContent($contentId);

        // Once a PDF has been rasterized into the flipbook, the original file is
        // protected: students view page images via page(), never the raw PDF.
        // Downloadable PDFs are the deliberate exception (download is allowed).
        abort_if($content->flipbookReady() && ! $content->downloadable, 403, 'This document is viewable in the flipbook only.');

        $disk = Storage::disk($content->storage_disk);
        abort_unless($disk->exists($content->storage_path), 404);

        $this->logView($enrollment, $content);

        $mime = $content->mime ?: $disk->mimeType($content->storage_path) ?: 'application/octet-stream';
        $size = $content->size_bytes ?: $disk->size($content->storage_path);

        $stream = $disk->readStream($content->storage_path);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => $size,
            'Content-Disposition' => 'inline; filename="protected"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Accept-Ranges' => 'none',
        ]);
    }

    /**
     * Single rasterized page image of a flipbook (PDF) content. Each page is a
     * private WebP served with the same enrollment/release checks and
     * anti-download headers as the file streamer. The original PDF is never
     * exposed here.
     */
    public function page(Request $request, int $contentId, int $page): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403, 'Invalid or expired page link.');

        // A page image is only ever requested as a sub-resource (<img>) from
        // inside the flipbook. A top-level navigation — pasting the signed URL
        // into the address bar or "open image in new tab" — would hand over the
        // clean, watermark-free page, bypassing every on-page protection. The
        // browser-controlled Sec-Fetch metadata (which JS cannot forge) lets us
        // refuse those. Requests without the header (very old browsers) fall
        // through and are still gated by signature + enrollment.
        $dest = $request->header('Sec-Fetch-Dest');
        $mode = $request->header('Sec-Fetch-Mode');
        abort_if($dest === 'document' || $mode === 'navigate', 403, 'This page can only be viewed inside the document reader.');

        // Pages are fetched over AJAX by the reader, which sets the
        // X-Requested-With marker. A plain <img>, navigation, or third-party
        // embed can't set that header same-origin without a CORS preflight we
        // never answer — so the page bytes are reachable only through the
        // reader's own fetch() calls, not by replaying the signed URL elsewhere.
        abort_unless($request->ajax(), 403, 'This page can only be viewed inside the document reader.');

        // Bind the link to the session that minted it. The signature guarantees
        // the token wasn't tampered with; this guarantees the request comes from
        // the same browser session. A URL copied to another device/session has a
        // token that no longer matches and is rejected.
        abort_unless(hash_equals(self::sessionToken(), (string) $request->query('s')), 403, 'This link is not valid for your session.');

        return $this->streamPageImage($contentId, $page);
    }

    /**
     * Image-loadable variant of page() for the DFlip flipbook viewer.
     *
     * DFlip lazy-loads each page by assigning its URL straight to an <img>
     * (`new Image().src = url`), which cannot carry the X-Requested-With header
     * that page() insists on — so that strict endpoint would 403 every page and
     * make on-demand loading impossible. This endpoint keeps every other guard
     * (valid signature, session-bound token, and a hard block on top-level
     * navigation via Sec-Fetch) but permits the <img> sub-resource load, so the
     * reader can fetch pages one at a time as the student turns them.
     *
     * The relaxation versus page() is narrow: the signed URL is visible in the
     * DOM, but replaying it as a navigation (address bar / "open image in new
     * tab") is refused, and a URL copied to another session fails the token
     * check. The original PDF is still never served.
     */
    public function pageImage(Request $request, int $contentId, int $page): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403, 'Invalid or expired page link.');

        $dest = $request->header('Sec-Fetch-Dest');
        $mode = $request->header('Sec-Fetch-Mode');
        abort_if($dest === 'document' || $mode === 'navigate', 403, 'This page can only be viewed inside the document reader.');

        abort_unless(hash_equals(self::sessionToken(), (string) $request->query('s')), 403, 'This link is not valid for your session.');

        return $this->streamPageImage($contentId, $page);
    }

    /**
     * Shared tail for page()/pageImage(): authorize the content, resolve the
     * private page image, record the view, and stream it with anti-download
     * headers. Assumes the request-level guards have already passed.
     */
    private function streamPageImage(int $contentId, int $page): StreamedResponse
    {
        [$content, $enrollment] = $this->resolveContent($contentId);

        abort_unless($content->flipbookReady(), 404);
        abort_unless($page >= 1 && $page <= $content->page_count, 404);

        // Page images always live on the private "local" disk.
        $disk = Storage::disk('local');
        $path = $content->pageImagePath($page);
        abort_unless($disk->exists($path), 404);

        // Record a view once, on the first page, so opening a document counts.
        if ($page === 1) {
            $this->logView($enrollment, $content);
        }

        $stream = $disk->readStream($path);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'image/webp',
            'Content-Length' => $disk->size($path),
            'Content-Disposition' => 'inline; filename="page-'.$page.'.webp"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Accept-Ranges' => 'none',
        ]);
    }

    /**
     * Signed URL for the single-file stream.
     */
    public static function signedUrl(CourseContent $content, int $ttlSeconds = 300): string
    {
        return URL::temporarySignedRoute(
            'student.portal.content.stream',
            Carbon::now()->addSeconds($ttlSeconds),
            ['content' => $content->id]
        );
    }

    /**
     * Signed URL for one flipbook page image. The default TTL is long enough
     * that all of a document's pages stay loadable while the viewer is open.
     */
    public static function pageSignedUrl(CourseContent $content, int $page, int $ttlSeconds = 7200): string
    {
        return URL::temporarySignedRoute(
            'student.portal.content.page',
            Carbon::now()->addSeconds($ttlSeconds),
            ['content' => $content->id, 'page' => $page, 's' => self::sessionToken()]
        );
    }

    /**
     * Signed URL for the image-loadable page endpoint used by the DFlip viewer
     * (see pageImage()). Same session-bound token and long TTL as pageSignedUrl
     * so every page stays loadable while the reader is open.
     */
    public static function pageImageSignedUrl(CourseContent $content, int $page, int $ttlSeconds = 7200): string
    {
        return URL::temporarySignedRoute(
            'student.portal.content.page-img',
            Carbon::now()->addSeconds($ttlSeconds),
            ['content' => $content->id, 'page' => $page, 's' => self::sessionToken()]
        );
    }

    /**
     * Proxy + cache a Vimeo reel's poster image so the browser loads it from our
     * own domain (no dependency on the client reaching Vimeo's CDN, and no
     * mixed-content / hotlink surprises). Resolves the real thumbnail via Vimeo
     * oEmbed, falling back to the vumbnail mirror, and caches the bytes for a day.
     */
    public function reelThumb(string $vimeoId)
    {
        $cached = Cache::remember("reel_thumb:{$vimeoId}", now()->addDay(), function () use ($vimeoId) {
            $url = null;

            try {
                $res = Http::timeout(8)->get('https://vimeo.com/api/oembed.json', [
                    'url' => "https://vimeo.com/{$vimeoId}",
                    'width' => 600,
                ]);
                if ($res->ok()) {
                    $url = $res->json('thumbnail_url');
                }
            } catch (\Throwable $e) {
                // fall through to the mirror
            }

            $url = $url ?: "https://vumbnail.com/{$vimeoId}.jpg";

            try {
                $img = Http::timeout(8)->get($url);
                if ($img->ok()) {
                    return [
                        'body' => $img->body(),
                        'type' => $img->header('Content-Type') ?: 'image/jpeg',
                    ];
                }
            } catch (\Throwable $e) {
                // fall through to 404
            }

            return null;
        });

        abort_if($cached === null, 404);

        return response($cached['body'], 200, [
            'Content-Type' => $cached['type'],
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * A short, session-bound nonce mixed into page links and re-checked on
     * every request. Derived from the session id via HMAC with the app key, so
     * the raw session id never travels in a URL and the token can't be forged
     * without the key. Returns '' when there is no session (e.g. CLI), which
     * simply never matches a real request token.
     */
    private static function sessionToken(): string
    {
        $id = session()->getId();

        return $id ? substr(hash_hmac('sha256', $id, config('app.key')), 0, 24) : '';
    }

    /**
     * Resolve and authorize the content for the current student. Returns
     * [CourseContent, CourseEnrollment]. Aborts on any failed check.
     *
     * @return array{0: CourseContent, 1: CourseEnrollment}
     */
    private function resolveContent(int $contentId): array
    {
        $student = Auth::guard('student')->user();
        abort_unless($student, 401);

        $content = CourseContent::findOrFail($contentId);
        $module = CourseModule::findOrFail($content->course_module_id);

        $enrollment = CourseEnrollment::where('student_id', $student->id)
            ->where('course_id', $module->course_id)
            ->active()
            ->firstOrFail();

        abort_unless($enrollment->isModuleUnlocked($module), 423);
        abort_unless($content->isReleasedFor($enrollment), 425);

        return [$content, $enrollment];
    }

    /**
     * Touch the content_views row for a single-file view, recording the first and
     * most recent view timestamps.
     */
    private function logView(CourseEnrollment $enrollment, CourseContent $content): void
    {
        $view = ContentView::firstOrNew([
            'course_enrollment_id' => $enrollment->id,
            'course_content_id' => $content->id,
        ]);

        $now = now();
        if (! $view->exists) {
            $view->first_viewed_at = $now;
        }
        $view->last_viewed_at = $now;
        $view->save();
    }
}
