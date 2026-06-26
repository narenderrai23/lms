<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Receives large file uploads in parts from Uppy's S3-multipart uploader, but
 * stores the parts on the private "local" disk instead of S3. Implements just
 * the subset of the S3 multipart contract Uppy calls:
 *
 *   create → signPart → (PUT each part) → complete   (or abort)
 *
 * The assembled file lands at chunk-uploads/{userId}/{uploadId}/assembled.bin
 * and is claimed by CourseContentsController via the returned uploadId
 * ("upload_token"). Everything is scoped to the authenticated admin's id, and
 * the uploadId is a uuid, so one admin can't touch another's in-flight upload.
 */
class ChunkedUploadController extends Controller
{
    /** Hard ceiling on a single assembled upload (matches the 500 MB form rule). */
    private const MAX_TOTAL_BYTES = 512000 * 1024;

    /** Start a multipart upload: returns an uploadId + key for Uppy. */
    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'type'     => ['nullable', 'string', 'max:100'],
        ]);

        $uploadId = (string) Str::uuid();
        $dir = $this->uploadDir($uploadId);

        Storage::disk('local')->makeDirectory($dir);
        Storage::disk('local')->put($dir.'/meta.json', json_encode([
            'filename'     => $validated['filename'],
            'content_type' => $validated['type'] ?? null,
            'created_at'   => now()->toIso8601String(),
        ]));

        $this->pruneStaleUploads();

        // "key" is part of the S3 contract; we just echo the uploadId back.
        return response()->json(['uploadId' => $uploadId, 'key' => $uploadId]);
    }

    /**
     * Tell Uppy where to PUT a given part. Same-origin, so we hand back our own
     * part endpoint rather than a signed S3 URL.
     */
    public function signPart(Request $request, string $uploadId, int $partNumber): JsonResponse
    {
        $this->assertUploadExists($uploadId);

        // The part PUT also goes through the web group's CSRF check, so hand
        // Uppy the token to send as a header on each part request.
        return response()->json([
            'url'     => route('backend.chunk-upload.part', ['uploadId' => $uploadId, 'partNumber' => $partNumber]),
            'method'  => 'PUT',
            'headers' => ['X-CSRF-TOKEN' => csrf_token()],
        ]);
    }

    /** Store one uploaded part (raw request body) and return its ETag. */
    public function putPart(Request $request, string $uploadId, int $partNumber): Response
    {
        $dir = $this->assertUploadExists($uploadId);

        abort_if($partNumber < 1 || $partNumber > 100000, 422, 'Invalid part number.');

        $partPath = Storage::disk('local')->path($dir."/part-{$partNumber}");

        // Stream the raw request body to disk so a large part never sits fully
        // in memory. getContent(true) yields a resource over php://input.
        $in  = $request->getContent(true);
        $out = fopen($partPath, 'wb');
        abort_unless(is_resource($in) && $out, 500, 'Cannot open part streams.');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        // Uppy reads the ETag header from each part response and sends them back
        // at complete. We order parts by number ourselves, so any stable value
        // works; md5 also gives a light integrity signal.
        $etag = '"'.md5_file($partPath).'"';

        // Uppy's S3-multipart uploader reads the ETag response header after each
        // part PUT and won't call /complete until it has them all. Browsers hide
        // ETag from JS unless it's explicitly exposed (the non-S3 equivalent of
        // an S3 bucket's CORS ExposeHeaders), so without this the upload sticks
        // at 100% and never finalises.
        return response('', 200)
            ->header('ETag', $etag)
            ->header('Access-Control-Expose-Headers', 'ETag');
    }

    /** List already-uploaded parts so Uppy can resume an interrupted upload. */
    public function listParts(Request $request, string $uploadId): JsonResponse
    {
        $dir = $this->assertUploadExists($uploadId);

        $parts = [];
        foreach (Storage::disk('local')->files($dir) as $file) {
            if (preg_match('~/part-(\d+)$~', $file, $m)) {
                $parts[] = [
                    'PartNumber' => (int) $m[1],
                    'Size'       => Storage::disk('local')->size($file),
                    'ETag'       => '"'.md5_file(Storage::disk('local')->path($file)).'"',
                ];
            }
        }

        return response()->json($parts);
    }

    /** Concatenate the parts (in order) into the final assembled file. */
    public function complete(Request $request, string $uploadId): JsonResponse
    {
        $dir = $this->assertUploadExists($uploadId);
        $disk = Storage::disk('local');

        // Gather part files ordered by part number.
        $partFiles = [];
        foreach ($disk->files($dir) as $file) {
            if (preg_match('~/part-(\d+)$~', $file, $m)) {
                $partFiles[(int) $m[1]] = $disk->path($file);
            }
        }
        ksort($partFiles);
        abort_if(empty($partFiles), 422, 'No parts were uploaded.');

        $assembled = $disk->path($dir.'/assembled.bin');
        $out = fopen($assembled, 'wb');
        abort_unless($out, 500, 'Cannot open assembled file.');

        $total = 0;
        foreach ($partFiles as $path) {
            $in = fopen($path, 'rb');
            $total += stream_copy_to_stream($in, $out);
            fclose($in);

            if ($total > self::MAX_TOTAL_BYTES) {
                fclose($out);
                $disk->deleteDirectory($dir);
                abort(413, 'Upload exceeds the maximum allowed size.');
            }
        }
        fclose($out);

        // Parts are no longer needed once assembled.
        foreach ($partFiles as $path) {
            @unlink($path);
        }

        // Uppy expects a "location"; the uploadId is the token the form submits.
        return response()->json([
            'location' => route('backend.chunk-upload.create'),
            'token'    => $uploadId,
        ]);
    }

    /** Abort an upload and remove its temp directory. */
    public function abort(Request $request, string $uploadId): JsonResponse
    {
        $dir = $this->uploadDir($uploadId);
        Storage::disk('local')->deleteDirectory($dir);

        return response()->json(['ok' => true]);
    }

    /** Per-user, per-upload private directory. */
    private function uploadDir(string $uploadId): string
    {
        // uploadId is constrained to a uuid by the route, so no traversal risk.
        return 'chunk-uploads/'.Auth::id().'/'.$uploadId;
    }

    /** Ensure the upload dir exists for this user; abort otherwise. */
    private function assertUploadExists(string $uploadId): string
    {
        $dir = $this->uploadDir($uploadId);
        abort_unless(Storage::disk('local')->exists($dir.'/meta.json'), 404, 'Unknown upload.');

        return $dir;
    }

    /**
     * Opportunistically delete this user's upload dirs older than 24h so
     * abandoned uploads don't accumulate. Cheap: runs only at create time.
     */
    private function pruneStaleUploads(): void
    {
        $base = 'chunk-uploads/'.Auth::id();
        $disk = Storage::disk('local');
        $cutoff = now()->subDay()->getTimestamp();

        foreach ($disk->directories($base) as $dir) {
            if ($disk->lastModified($dir.'/meta.json') < $cutoff) {
                $disk->deleteDirectory($dir);
            }
        }
    }
}
