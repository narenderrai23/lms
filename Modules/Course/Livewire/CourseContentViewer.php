<?php

namespace Modules\Course\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Modules\Course\Http\Controllers\Portal\ContentStreamController;
use Modules\Course\Livewire\Concerns\ResolvesCourseAccess;
use Modules\Course\Services\MindmapOutline;

/**
 * The keyed media viewer (video / audio / pdf flipbook / mind-map / notes) for a
 * single lesson. Split out of CourseContentPage so the heavy per-lesson media
 * region is its own component.
 *
 * moduleId/contentId are #[Reactive] props fed by the page: when the student
 * picks another lesson the page updates them and this component re-renders in
 * the same round-trip with fresh signed URLs / page-image list / mind-map tree.
 * The browser-side viewer libraries are (re)mounted by the orchestrator in the
 * page view, keyed off the page's content-selected event — that script reads
 * this component's `.protected-viewer` DOM, so component boundaries don't matter
 * to it.
 *
 * PDF readiness is still polled via wire:poll in the view, which re-renders only
 * this component while pages are being generated.
 */
class CourseContentViewer extends Component
{
    use ResolvesCourseAccess;

    /** Owning course (set once; needed by the access trait). */
    public int $courseId;

    /** The open module — kept in sync with the page. */
    #[Reactive]
    public int $moduleId;

    /** The open lesson — kept in sync with the page; drives the viewer @switch. */
    #[Reactive]
    public int $contentId;

    public function render()
    {
        $module = $this->resolveModule($this->moduleId);
        $content = $this->resolveContent($module, $this->contentId);

        // Defence in depth: the page already gates navigation, but re-check here
        // so a signed stream URL is never minted for a locked/unreleased lesson.
        $released = $this->enrollment->isModuleUnlocked($module)
            && $content->isReleasedFor($this->enrollment);

        $student = Auth::guard('student')->user();
        $watermark = ($student->name ?? 'Student').' · '.($student->enrollment_number ?? $student->email);

        $streamUrl = $released ? ContentStreamController::signedUrl($content, 600) : null;

        $pdfPages = $released && $content->page_count
            ? collect(range(1, $content->page_count))
                ->map(fn ($p) => ContentStreamController::pageImageSignedUrl($content, $p))
                ->values()
            : collect();

        // A mind map may be uploaded as an image (png/jpg) or a PDF.
        $ext = strtolower(pathinfo((string) $content->storage_path, PATHINFO_EXTENSION));
        $isInteractiveMindmap = $content->isInteractiveMindmap();
        $isImageMindmap = ! $isInteractiveMindmap && $content->type === 'mindmap'
            && (str_starts_with((string) $content->mime, 'image/') || in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true));

        // Notes can be authored as typed text (stored in `body`) or uploaded as a PDF / image.
        $isTextNotes = $content->isTextNotes();
        $isImageNotes = $content->type === 'notes' && $content->source === 'upload'
            && (str_starts_with((string) $content->mime, 'image/') || in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true));
        $textNotesHtml = $isTextNotes ? preg_replace(
            '~(https?://[^\s<]+)~',
            '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>',
            nl2br(e(trim((string) $content->body)))
        ) : '';

        // Interactive mind maps are authored as an outline and rendered client-side by markmap.
        $mindmapTree = $isInteractiveMindmap
            ? MindmapOutline::toTree((string) $content->body, $content->title)
            : null;

        return view('course::livewire.course-content-viewer', [
            'content' => $content,
            'released' => $released,
            'streamUrl' => $streamUrl,
            'watermark' => $watermark,
            'pdfPages' => $pdfPages,
            'isInteractiveMindmap' => $isInteractiveMindmap,
            'isImageMindmap' => $isImageMindmap,
            'isTextNotes' => $isTextNotes,
            'isImageNotes' => $isImageNotes,
            'textNotesHtml' => $textNotesHtml,
            'mindmapTree' => $mindmapTree,
        ]);
    }
}
