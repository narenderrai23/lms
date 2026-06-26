<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Modules\Course\Http\Requests\ReorderRequest;
use Modules\Course\Http\Requests\StoreCourseContentRequest;
use Modules\Course\Http\Requests\UpdateCourseContentRequest;
use Modules\Course\Jobs\ConvertPdfToImages;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\MindmapOutline;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CourseContentsController extends Controller
{
    /**
     * Allowed content types and the upload validation rule applied to the file
     * for each. Files are kept on the private "local" disk and served only via
     * the signed-URL streamer (ContentStreamController).
     */
    private const TYPE_FILE_RULES = [
        'video'   => 'mimetypes:video/mp4,video/webm,video/quicktime',
        'reel'    => 'mimetypes:video/mp4,video/webm,video/quicktime',
        'audio'   => 'mimetypes:audio/mpeg,audio/mp4,audio/wav,audio/x-wav',
        'pdf'     => 'mimes:pdf',
        'mindmap' => 'mimes:pdf,png,jpg,jpeg',
        'notes'   => 'mimes:pdf,png,jpg,jpeg',
    ];

    /**
     * Upload a piece of content (video, audio, pdf, ...) into a course module.
     */
    public function store(StoreCourseContentRequest $request, int $course, int $module): RedirectResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        // Base-field validation (title/type/source/...) is handled by the
        // StoreCourseContentRequest. The conditional vimeo_url / file rules below
        // stay inline because they run only after the control-flow guards (the
        // vimeo-on-non-video redirect and the Vimeo id parse).

        $source = $request->input('source');
        $isVimeo = $source === 'vimeo';
        $isMarkmap = $source === 'markmap';
        $isText = $source === 'text';
        $vimeoId = null;

        // Vimeo is only meaningful for playable video content.
        if ($isVimeo && ! in_array($request->input('type'), ['video', 'reel'], true)) {
            return back()
                ->withErrors(['source' => 'Vimeo links are only available for video or reel content.'])
                ->withInput();
        }

        // An interactive (markmap) outline is only meaningful for a mind map.
        if ($isMarkmap && $request->input('type') !== 'mindmap') {
            return back()
                ->withErrors(['source' => 'Interactive outlines are only available for mind map content.'])
                ->withInput();
        }

        // Typed text is only meaningful for notes content.
        if ($isText && $request->input('type') !== 'notes') {
            return back()
                ->withErrors(['source' => 'Typed text is only available for notes content.'])
                ->withInput();
        }

        if ($isMarkmap) {
            $request->validate([
                'body' => ['required', 'string', 'max:20000'],
            ], [
                'body.required' => 'Please enter the mind map outline.',
            ]);
        }

        if ($isText) {
            $request->validate([
                'body' => ['required', 'string', 'max:20000'],
            ], [
                'body.required' => 'Please enter the notes text.',
            ]);
        }

        if ($isVimeo) {
            $request->validate([
                'vimeo_url' => ['required', 'string', 'max:500'],
            ], [
                'vimeo_url.required' => 'Please paste a Vimeo video link.',
            ]);

            $vimeoId = CourseContent::parseVimeoId($request->input('vimeo_url'));

            if (! $vimeoId) {
                return back()
                    ->withErrors(['vimeo_url' => 'That does not look like a valid Vimeo link or id.'])
                    ->withInput();
            }
        }

        $uploaded = null;
        if (! $isVimeo && ! $isMarkmap && ! $isText) {
            // Large files arrive chunked via Uppy; the form carries an
            // upload_token (uploadId) naming the assembled file on the private
            // disk rather than a direct multipart "file" field.
            $uploaded = $this->claimUpload($request->input('upload_token'));

            if (! $uploaded) {
                return back()
                    ->withErrors(['file' => 'Please choose a file to upload.'])
                    ->withInput();
            }

            if ($error = $this->validateUploadedFile($uploaded, $request->input('type'))) {
                $this->discardUpload($request->input('upload_token'));

                return back()->withErrors(['file' => $error])->withInput();
            }
        }

        $content = DB::transaction(function () use ($request, $courseModel, $courseModule, $isVimeo, $isMarkmap, $isText, $vimeoId, $uploaded) {
            $nextPosition = (int) $courseModule->contents()->max('position') + 1;

            $attributes = [
                'title'        => $request->input('title'),
                'summary'      => $request->input('summary'),
                'type'         => $request->input('type'),
                'source'       => $isVimeo ? 'vimeo' : ($isMarkmap ? 'markmap' : ($isText ? 'text' : 'upload')),
                'position'     => $nextPosition,
                'release_day'  => (int) ($request->input('release_day') ?: 1),
                'language'     => $request->input('language') ?: ($courseModel->language_default ?? 'en'),
            ];

            if ($isMarkmap || $isText) {
                $attributes += [
                    'body'         => $request->input('body'),
                    'storage_disk' => 'local',
                    'storage_path' => null,
                ];
            } elseif ($isVimeo) {
                $attributes += [
                    'external_id'  => $vimeoId,
                    'external_url' => trim($request->input('vimeo_url')),
                    'storage_disk' => 'local',
                    'storage_path' => null,
                ];
            } else {
                // Stored on the private "local" disk (storage/app/...), never web-served.
                $path = $uploaded->store("course-content/{$courseModel->id}", 'local');

                $attributes += [
                    'storage_disk' => 'local',
                    'storage_path' => $path,
                    'mime'         => $uploaded->getMimeType(),
                    'size_bytes'   => $uploaded->getSize(),
                ];

                // PDFs are shown as a protected page-image flipbook; mark them
                // pending so the viewer shows a "preparing" state until the
                // rasterization job (dispatched below) finishes.
                if ($request->input('type') === 'pdf') {
                    $attributes['pages_status'] = 'pending';
                }
            }

            return $courseModule->contents()->create($attributes);
        });

        // The assembled chunk file has been copied into place; drop the temp dir.
        if (! $isVimeo && ! $isMarkmap && ! $isText) {
            $this->discardUpload($request->input('upload_token'));
        }

        // Kick off PDF → page-image conversion off the request.
        if (! $isVimeo && $content->usesFlipbook()) {
            ConvertPdfToImages::dispatch($content->id);
        }

        flash('Content uploaded.')->success()->important();

        logUserAccess("Course Content Store | Course: {$courseModel->id} | Module: {$courseModule->id} | Content: {$content->id}");

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * Update an existing content row. Supports changing metadata, swapping the
     * source (upload ⇄ Vimeo), replacing the uploaded file, and changing the
     * Vimeo link. The file field is optional on edit: when no new file is sent
     * for upload-source content, the existing file is kept.
     */
    public function update(UpdateCourseContentRequest $request, int $course, int $module, int $content): RedirectResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $courseContent = CourseContent::where('course_module_id', $courseModule->id)
            ->findOrFail($content);

        // Base-field validation is handled by the UpdateCourseContentRequest. The
        // conditional vimeo_url / file rules below stay inline because they depend
        // on control-flow guards and on the existing content's stored-file state.

        $type    = $request->input('type');
        $isVimeo = $request->input('source') === 'vimeo';
        $isMarkmap = $request->input('source') === 'markmap';
        $isText = $request->input('source') === 'text';
        $vimeoId = null;

        // Vimeo is only meaningful for playable video content.
        if ($isVimeo && ! in_array($type, ['video', 'reel'], true)) {
            return back()
                ->withErrors(['source' => 'Vimeo links are only available for video or reel content.'])
                ->withInput();
        }

        // An interactive (markmap) outline is only meaningful for a mind map.
        if ($isMarkmap && $type !== 'mindmap') {
            return back()
                ->withErrors(['source' => 'Interactive outlines are only available for mind map content.'])
                ->withInput();
        }

        // Typed text is only meaningful for notes content.
        if ($isText && $type !== 'notes') {
            return back()
                ->withErrors(['source' => 'Typed text is only available for notes content.'])
                ->withInput();
        }

        if ($isMarkmap) {
            $request->validate([
                'body' => ['required', 'string', 'max:20000'],
            ], [
                'body.required' => 'Please enter the mind map outline.',
            ]);
        }

        if ($isText) {
            $request->validate([
                'body' => ['required', 'string', 'max:20000'],
            ], [
                'body.required' => 'Please enter the notes text.',
            ]);
        }

        if ($isVimeo) {
            $request->validate([
                'vimeo_url' => ['required', 'string', 'max:500'],
            ], [
                'vimeo_url.required' => 'Please paste a Vimeo video link.',
            ]);

            $vimeoId = CourseContent::parseVimeoId($request->input('vimeo_url'));

            if (! $vimeoId) {
                return back()
                    ->withErrors(['vimeo_url' => 'That does not look like a valid Vimeo link or id.'])
                    ->withInput();
            }
        }

        $uploaded = null;
        if (! $isVimeo && ! $isMarkmap && ! $isText) {
            // For upload source, a new chunked file is required only when
            // switching away from Vimeo (no existing file to keep). Otherwise
            // it's optional and the existing file is kept.
            $needsFile = $courseContent->source !== 'upload' || ! $courseContent->storage_path;

            $uploaded = $this->claimUpload($request->input('upload_token'));

            if ($needsFile && ! $uploaded) {
                return back()
                    ->withErrors(['file' => 'Please choose a file to upload.'])
                    ->withInput();
            }

            if ($uploaded && ($error = $this->validateUploadedFile($uploaded, $type))) {
                $this->discardUpload($request->input('upload_token'));

                return back()->withErrors(['file' => $error])->withInput();
            }
        }

        // Path of any old upload that becomes obsolete; deleted only after commit.
        $obsoletePath = null;

        DB::transaction(function () use (
            $request, $courseModel, $courseContent, $type, $isVimeo, $isMarkmap, $isText, $vimeoId, $uploaded, &$obsoletePath
        ) {
            $attributes = [
                'title'        => $request->input('title'),
                'summary'      => $request->input('summary'),
                'type'         => $type,
                'source'       => $isVimeo ? 'vimeo' : ($isMarkmap ? 'markmap' : ($isText ? 'text' : 'upload')),
                'release_day'  => (int) ($request->input('release_day') ?: 1),
                'language'     => $request->input('language') ?: ($courseModel->language_default ?? 'en'),
            ];

            if ($isMarkmap || $isText) {
                // Switching to / staying on a body-text source (interactive
                // outline or typed notes): drop any stored file, keep the text
                // in `body`.
                if ($courseContent->source === 'upload' && $courseContent->storage_path) {
                    $obsoletePath = ['disk' => $courseContent->storage_disk, 'path' => $courseContent->storage_path];
                }

                $attributes += [
                    'body'         => $request->input('body'),
                    'external_id'  => null,
                    'external_url' => null,
                    'storage_disk' => 'local',
                    'storage_path' => null,
                    'mime'         => null,
                    'size_bytes'   => null,
                ];
            } elseif ($isVimeo) {
                // Switching to / staying on Vimeo: drop any stored file.
                if ($courseContent->source === 'upload' && $courseContent->storage_path) {
                    $obsoletePath = ['disk' => $courseContent->storage_disk, 'path' => $courseContent->storage_path];
                }

                $attributes += [
                    'external_id'  => $vimeoId,
                    'external_url' => trim($request->input('vimeo_url')),
                    'body'         => null,
                    'storage_disk' => 'local',
                    'storage_path' => null,
                    'mime'         => null,
                    'size_bytes'   => null,
                ];
            } else {
                // Upload source. Replace the file only when a new one is provided.
                $attributes += [
                    'external_id'  => null,
                    'external_url' => null,
                    'body'         => null,
                ];

                if ($uploaded) {
                    if ($courseContent->source === 'upload' && $courseContent->storage_path) {
                        $obsoletePath = ['disk' => $courseContent->storage_disk, 'path' => $courseContent->storage_path];
                    }

                    $path = $uploaded->store("course-content/{$courseModel->id}", 'local');

                    $attributes += [
                        'storage_disk' => 'local',
                        'storage_path' => $path,
                        'mime'         => $uploaded->getMimeType(),
                        'size_bytes'   => $uploaded->getSize(),
                    ];
                }
            }

            $courseContent->update($attributes);
        });

        // Remove the superseded file outside the transaction so a storage error
        // can't roll back a committed DB change (worst case: a harmless orphan).
        if ($obsoletePath) {
            Storage::disk($obsoletePath['disk'])->delete($obsoletePath['path']);
        }

        // The assembled chunk file (if any) has been copied into place.
        if ($uploaded) {
            $this->discardUpload($request->input('upload_token'));
        }

        // Reconcile the flipbook page images with the content's new state.
        $courseContent->refresh();

        if ($courseContent->usesFlipbook()) {
            // (Re)generate when a new PDF was uploaded or pages aren't ready yet
            // (e.g. switched to PDF, or a previous conversion failed).
            if ($uploaded || ! $courseContent->flipbookReady()) {
                $courseContent->update(['pages_status' => 'pending']);
                ConvertPdfToImages::dispatch($courseContent->id);
            }
        } elseif ($courseContent->pages_dir || $courseContent->pages_status) {
            // No longer a flipbook (switched to Vimeo or a non-PDF type): drop
            // any previously generated page images.
            Storage::disk('local')->deleteDirectory($courseContent->pages_dir);
            $courseContent->update([
                'pages_dir'    => null,
                'page_count'   => null,
                'pages_status' => null,
            ]);
        }

        flash('Content updated.')->success()->important();

        logUserAccess("Course Content Update | Course: {$courseModel->id} | Module: {$courseModule->id} | Content: {$courseContent->id}");

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * Persist a new drag-and-drop order for a module's content rows.
     *
     * Expects {"order": [contentId, contentId, ...]}. Only ids belonging to
     * this module are renumbered (1-based); foreign ids are ignored so a
     * tampered payload cannot reorder another module's content.
     */
    public function reorder(ReorderRequest $request, int $course, int $module): JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $validated = $request->validated();

        $ownedIds = $courseModule->contents()->pluck('id')->all();

        DB::transaction(function () use ($validated, $ownedIds) {
            $position = 1;
            foreach ($validated['order'] as $contentId) {
                if (! in_array($contentId, $ownedIds, true)) {
                    continue;
                }
                CourseContent::where('id', $contentId)->update(['position' => $position]);
                $position++;
            }
        });

        logUserAccess("Course Content Reorder | Course: {$courseModel->id} | Module: {$courseModule->id}");

        return response()->json(['status' => 'ok']);
    }

    /**
     * Admin preview page for an uploaded content file. PDFs are shown in a DFlip
     * flipbook (the same viewer the student portal uses, but pointed straight at
     * the raw PDF via DFlip's bundled pdf.js — no rasterisation needed, since a
     * course editor is allowed to see the original). Video/audio/image fall back
     * to a plain inline player. The bytes are streamed by previewFile(). Gated by
     * can:edit_courses on the route.
     */
    public function preview(int $course, int $module, int $content)
    {
        [$courseModel, $courseModule, $courseContent] = $this->resolvePreviewContent($course, $module, $content);

        abort_unless(
            $courseContent->source === 'upload' && $courseContent->storage_path,
            404,
            'This content has no uploaded file to preview.'
        );

        $disk = Storage::disk($courseContent->storage_disk ?: 'local');
        $exists = $disk->exists($courseContent->storage_path);

        $mime = $courseContent->mime
            ?: ($exists ? ($disk->mimeType($courseContent->storage_path) ?: '') : '');
        $ext = strtolower(pathinfo($courseContent->storage_path, PATHINFO_EXTENSION));

        $kind = 'other';
        if (str_contains($mime, 'pdf') || $ext === 'pdf') {
            $kind = 'pdf';
        } elseif (str_starts_with($mime, 'video') || in_array($ext, ['mp4', 'webm', 'mov'], true)) {
            $kind = 'video';
        } elseif (str_starts_with($mime, 'audio') || in_array($ext, ['mp3', 'wav', 'm4a', 'aac'], true)) {
            $kind = 'audio';
        } elseif (str_starts_with($mime, 'image') || in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            $kind = 'image';
        }

        return view('course::backend.courses.content-preview', [
            'course'       => $courseModel,
            'courseModule' => $courseModule,
            'content'      => $courseContent,
            'fileUrl'      => route('backend.courses.modules.contents.preview-file', [$courseModel->id, $courseModule->id, $courseContent->id]),
            'kind'         => $kind,
            'exists'       => $exists,
        ]);
    }

    /**
     * Stream the raw bytes of an uploaded content file inline. Used as the source
     * for the preview() viewer (DFlip / native players). Gated by can:edit_courses.
     */
    public function previewFile(Request $request, int $course, int $module, int $content): BinaryFileResponse
    {
        // Only allow this raw-bytes endpoint to be loaded as a sub-resource of the
        // preview page (pdf.js fetch, <video>, <img>) — never opened directly. The
        // browser-set Sec-Fetch metadata (which JS cannot forge) marks a top-level
        // navigation as document/navigate, so we reject those.
        $dest = $request->header('Sec-Fetch-Dest');
        $mode = $request->header('Sec-Fetch-Mode');
        abort_if(
            $dest === 'document' || $mode === 'navigate',
            403,
            'This file can only be viewed inside the content preview.'
        );

        [$courseModel, , $courseContent] = $this->resolvePreviewContent($course, $module, $content);

        abort_unless(
            $courseContent->source === 'upload' && $courseContent->storage_path,
            404,
            'This content has no uploaded file to preview.'
        );

        $disk = Storage::disk($courseContent->storage_disk ?: 'local');
        abort_unless($disk->exists($courseContent->storage_path), 404, 'File not found.');

        $mime = $courseContent->mime
            ?: ($disk->mimeType($courseContent->storage_path) ?: 'application/octet-stream');

        logUserAccess("Course Content Preview | Course: {$courseModel->id} | Content: {$courseContent->id}");

        // Serve from the local filesystem path via BinaryFileResponse, which
        // answers HTTP Range requests with 206 Partial Content (and sets
        // Accept-Ranges: bytes). That lets pdf.js (DFlip) fetch the PDF
        // progressively in chunks instead of downloading the whole file up front.
        return response()->file($disk->path($courseContent->storage_path), [
            'Content-Type'           => $mime,
            'Content-Disposition'    => 'inline; filename="'.addslashes(basename($courseContent->storage_path)).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Resolve and scope course → module → content for the preview routes, so a
     * tampered id can't reach another module's file. Returns [course, module, content].
     */
    private function resolvePreviewContent(int $course, int $module, int $content): array
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $courseContent = CourseContent::where('course_module_id', $courseModule->id)
            ->findOrFail($content);

        return [$courseModel, $courseModule, $courseContent];
    }

    /**
     * Render a mind-map outline to the markmap node tree for the live preview
     * shown beside the outline editor. Uses the same MindmapOutline service the
     * portal renders with, so the admin preview is faithful to what students
     * see. Stateless: it transforms posted text and touches no records.
     */
    public function mindmapPreview(Request $request): JsonResponse
    {
        $body = (string) $request->input('body', '');
        $title = trim((string) $request->input('title', '')) ?: 'Mind Map';

        return response()->json([
            'tree' => MindmapOutline::toTree($body, $title),
        ]);
    }

    /**
     * Soft-delete a content row. The stored file is intentionally kept so the
     * record can be restored; file cleanup happens only on force-delete (not here).
     */
    public function destroy(int $course, int $module, int $content): RedirectResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $courseContent = CourseContent::where('course_module_id', $courseModule->id)
            ->findOrFail($content);

        $courseContent->delete();

        flash('Content removed.')->success()->important();

        logUserAccess("Course Content Destroy | Course: {$courseModel->id} | Content: {$courseContent->id}");

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * Resolve a completed chunked (Uppy) upload into an UploadedFile from the
     * assembled file on the private disk. The token (uploadId) is scoped to the
     * authenticated admin, so one admin can never claim another's upload.
     * Returns null when no/invalid token or the assembled file is missing.
     */
    private function claimUpload(?string $token): ?UploadedFile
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
    private function validateUploadedFile(UploadedFile $file, string $type): ?string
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
    private function discardUpload(?string $token): void
    {
        if (! $token || ! preg_match('/^[0-9a-f-]{36}$/i', $token)) {
            return;
        }

        Storage::disk('local')->deleteDirectory('chunk-uploads/'.Auth::id().'/'.$token);
    }
}
