<?php

namespace Modules\Course\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Resolves completed chunked (Uppy) uploads into UploadedFile instances and
 * validates them per content type.
 *
 * Large course-content files are uploaded in chunks by Uppy to the
 * chunk-upload endpoints, which assemble them at
 * `chunk-uploads/{userId}/{token}/assembled.bin` on the private "local" disk.
 * The form (or Livewire component) then submits only an `upload_token` (uuid);
 * this service turns that token back into a usable UploadedFile.
 *
 * Extracted from CourseContentsController so the controller and the Livewire
 * managers (modules / reels) share one implementation.
 */
class ChunkedUploadClaimer
{
    /**
     * Allowed content types and the upload validation rule applied to the file
     * for each. Files are kept on the private "local" disk and served only via
     * the signed-URL streamer (ContentStreamController).
     */
    public const TYPE_FILE_RULES = [
        'video'   => 'mimetypes:video/mp4,video/webm,video/quicktime',
        'reel'    => 'mimetypes:video/mp4,video/webm,video/quicktime',
        'audio'   => 'mimetypes:audio/mpeg,audio/mp4,audio/wav,audio/x-wav',
        'pdf'     => 'mimes:pdf',
        'mindmap' => 'mimes:pdf,png,jpg,jpeg',
        'faq'     => 'mimes:pdf,png,jpg,jpeg',
    ];

    /**
     * Resolve a completed chunked upload into an UploadedFile from the assembled
     * file on the private disk. The token (uploadId) is scoped to the
     * authenticated user, so one user can never claim another's upload.
     * Returns null when no/invalid token or the assembled file is missing.
     */
    public function claim(?string $token): ?UploadedFile
    {
        if (! $token || ! preg_match('/^[0-9a-f-]{36}$/i', $token)) {
            return null;
        }

        $dir  = 'chunk-uploads/'.Auth::id().'/'.$token;
        $disk = Storage::disk('local');

        if (! $disk->exists($dir.'/assembled.bin')) {
            return null;
        }

        $meta     = json_decode((string) $disk->get($dir.'/meta.json'), true) ?: [];
        $original = $meta['filename'] ?? 'upload.bin';

        // test mode (last arg true): skip is_uploaded_file()/move() checks — the
        // bytes are a real, server-assembled file rather than a PHP upload.
        return new UploadedFile($disk->path($dir.'/assembled.bin'), $original, null, null, true);
    }

    /**
     * Validate an assembled upload against the per-type rule (size + mime).
     * Returns an error message string, or null when valid.
     */
    public function validateFor(UploadedFile $file, string $type): ?string
    {
        $validator = Validator::make(
            ['file' => $file],
            ['file' => ['required', 'file', 'max:512000', self::TYPE_FILE_RULES[$type]]],
            [
                'file.max'       => 'The file may not be larger than 500 MB.',
                'file.mimetypes' => 'The uploaded file type does not match the selected content type.',
                'file.mimes'     => 'The uploaded file type does not match the selected content type.',
            ]
        );

        return $validator->fails() ? $validator->errors()->first('file') : null;
    }

    /**
     * Remove a chunked upload's temp directory once it's been consumed (or on a
     * validation failure). Safe no-op for a missing/blank token.
     */
    public function discard(?string $token): void
    {
        if (! $token || ! preg_match('/^[0-9a-f-]{36}$/i', $token)) {
            return;
        }

        Storage::disk('local')->deleteDirectory('chunk-uploads/'.Auth::id().'/'.$token);
    }
}
