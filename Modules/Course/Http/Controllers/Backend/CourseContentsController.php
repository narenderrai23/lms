<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Course\Http\Requests\ReorderRequest;
use Modules\Course\Http\Requests\StoreCourseContentRequest;
use Modules\Course\Http\Requests\UpdateCourseContentRequest;
use Modules\Course\Jobs\ConvertPdfToImages;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseContentWriter;
use Modules\Course\Services\CourseModulesPayload;
use Modules\Course\Services\MindmapOutline;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CourseContentsController extends Controller
{
    public function __construct(private CourseContentWriter $contentWriter)
    {
    }

    /**
     * Upload a piece of content (video, audio, pdf, ...) into a course module.
     * Base-field validation runs via StoreCourseContentRequest; the conditional
     * body / vimeo_url / file rules and persistence live in CourseContentWriter
     * (shared with the Livewire managers).
     */
    public function store(StoreCourseContentRequest $request, int $course, int $module): RedirectResponse|JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $content = $this->contentWriter->create($courseModel, $courseModule, $request->all());

        logUserAccess("Course Content Store | Course: {$courseModel->id} | Module: {$courseModule->id} | Content: {$content->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'notice'  => 'Content uploaded.',
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        flash('Content uploaded.')->success()->important();

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * Update an existing content row. Supports changing metadata, swapping the
     * source (upload ⇄ Vimeo/markmap/text), replacing the uploaded file, and
     * changing the Vimeo link. Delegates to CourseContentWriter.
     */
    public function update(UpdateCourseContentRequest $request, int $course, int $module, int $content): RedirectResponse|JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $courseContent = CourseContent::where('course_module_id', $courseModule->id)
            ->findOrFail($content);

        $courseContent = $this->contentWriter->update($courseModel, $courseContent, $request->all());

        logUserAccess("Course Content Update | Course: {$courseModel->id} | Module: {$courseModule->id} | Content: {$courseContent->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'notice'  => 'Content updated.',
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        flash('Content updated.')->success()->important();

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
    public function destroy(Request $request, int $course, int $module, int $content): RedirectResponse|JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $courseContent = CourseContent::where('course_module_id', $courseModule->id)
            ->findOrFail($content);

        $this->contentWriter->delete($courseContent);

        logUserAccess("Course Content Destroy | Course: {$courseModel->id} | Content: {$courseContent->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'notice'  => 'Content removed.',
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        flash('Content removed.')->success()->important();

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * (Re)generate the flipbook page images for an uploaded PDF content.
     *
     * Queues the conversion off the request (large documents can take a while)
     * and marks the row "pending" so the status badge reflects that work is in
     * flight. Mirrors the old Livewire ModulesManager::regenerateFlipbook, so the
     * admin can backfill an old PDF or re-run a conversion that failed. JSON-only
     * (called from the Vue modules island).
     */
    public function regenerateFlipbook(Request $request, int $course, int $module, int $content): JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $courseContent = CourseContent::where('course_module_id', $courseModule->id)
            ->findOrFail($content);

        if (! $courseContent->usesFlipbook()) {
            return response()->json([
                'notice'  => __('course::text.flipbook_not_pdf'),
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        $courseContent->update(['pages_status' => 'pending']);
        ConvertPdfToImages::dispatch($courseContent->id);

        logUserAccess("Course Content Flipbook Regenerate | Course: {$courseModel->id} | Content: {$courseContent->id}");

        return response()->json([
            'notice'  => __('course::text.flipbook_queued'),
            'modules' => CourseModulesPayload::modules($courseModel),
        ]);
    }
}
