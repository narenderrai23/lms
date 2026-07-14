<?php

namespace Modules\Course\Services;

use Modules\Course\Enums\ContentType;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Builds the plain-array state the "Modules & Content" Vue island renders from —
 * the Vue counterpart of what the old Livewire ModulesManager derived in its
 * render(). Shaped as plain arrays (module tree + per-entity action URLs) so the
 * client can drive create / edit / delete / reorder entirely over JSON.
 *
 * Used in two places:
 *   - the course editor host page seeds the island with for($course);
 *   - the module / content mutation controllers return modules($course) as the
 *     refreshed tree after a change, so the island replaces its state in place
 *     (mirrors how the student content viewer re-fetches its payload).
 */
class CourseModulesPayload
{
    /**
     * Full island payload: course meta, the shared action URLs and the module tree.
     *
     * @return array<string, mixed>
     */
    public static function for(Course $course): array
    {
        $course = self::load($course);

        return [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
            ],
            'urls' => [
                'moduleStore' => route('backend.courses.modules.store', $course->id),
                'moduleReorder' => route('backend.courses.modules.reorder', $course->id),
                'faqImport' => route('backend.courses.faq.import', $course->id),
                'faqExport' => route('backend.courses.faq.export', $course->id),
                'faqTemplate' => route('backend.courses.faq.import-template', $course->id),
                'mindmapPreview' => route('backend.courses.mindmap-preview'),
                'mindmapPage' => route('backend.courses.mindmap', $course->id),
                'chunkCreate' => route('backend.chunk-upload.create'),
                'chunkBase' => url('admin/chunk-upload/multipart'),
            ],
            'modules' => self::modules($course),
        ];
    }

    /**
     * Just the module tree (each module + its non-FAQ content rows, FAQ summary,
     * quiz summary and per-entity action URLs). Returned after a mutation so the
     * island can swap its `modules` state without a page reload.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function modules(Course $course): array
    {
        $course = self::load($course);

        return $course->modules->map(fn (CourseModule $module) => self::module($course, $module))->values()->all();
    }

    /**
     * Re-query the course with the relations the tree needs, so callers can pass
     * any course instance (fresh or already-loaded) and get a consistent shape.
     */
    private static function load(Course $course): Course
    {
        return Course::with([
            'modules' => fn ($q) => $q->orderBy('position'),
            'modules.contents' => fn ($q) => $q->orderBy('position'),
            'modules.quiz' => fn ($q) => $q->withCount('questions'),
        ])->findOrFail($course->id);
    }

    /**
     * @return array<string, mixed>
     */
    private static function module(Course $course, CourseModule $module): array
    {
        // FAQ items live in their own "Course FAQ" summary bar with a dedicated
        // manage page, so they're kept out of the regular content list + count.
        $faqContents = $module->contents->where('type', 'faq');
        $displayContents = $module->contents->where('type', '!=', 'faq');

        $quiz = null;
        if ($module->quiz) {
            $q = $module->quiz;
            $quiz = [
                'title' => $q->title,
                'questionsCount' => $q->questions_count,
                'perAttempt' => $q->question_count
                    ? min($q->question_count, $q->questions_count)
                    : $q->questions_count,
                'passPercentage' => $q->pass_percentage,
                'isPublished' => (bool) $q->is_published,
                'questionsUrl' => route('backend.courses.quizzes.questions.index', [$course->id, $q->id]),
            ];
        }

        return [
            'id' => $module->id,
            'position' => $module->position,
            'title' => $module->title,
            'summary' => $module->summary,
            'kind' => $module->kind,
            'requiresApproval' => (bool) $module->requires_trainer_approval,
            'contentCount' => $displayContents->count(),
            'faqCount' => $faqContents->count(),
            'faqIndexUrl' => route('backend.courses.modules.faq.index', [$course->id, $module->id]),
            'viewUrl' => route('backend.courses.modules.show', [$course->id, $module->id]),
            'updateUrl' => route('backend.courses.modules.update', [$course->id, $module->id]),
            'deleteUrl' => route('backend.courses.modules.destroy', [$course->id, $module->id]),
            'contentStoreUrl' => route('backend.courses.modules.contents.store', [$course->id, $module->id]),
            'contentReorderUrl' => route('backend.courses.modules.contents.reorder', [$course->id, $module->id]),
            'quiz' => $quiz,
            'contents' => $displayContents
                ->map(fn (CourseContent $content) => self::content($course, $module, $content))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function content(Course $course, CourseModule $module, CourseContent $content): array
    {
        $hasFile = $content->source === 'upload' && $content->storage_path;

        $flipbook = null;
        if ($content->usesFlipbook()) {
            $status = $content->pages_status ?: 'none';
            $flipbook = [
                'status' => $status,
                'statusLabel' => __('course::text.flipbook_status_'.$status),
                'ready' => $content->flipbookReady(),
                'pageCount' => (int) $content->page_count,
                'regenerateUrl' => route('backend.courses.modules.contents.regenerate-flipbook', [
                    $course->id, $module->id, $content->id,
                ]),
            ];
        }

        return [
            'id' => $content->id,
            'title' => $content->title,
            'type' => $content->type,
            'source' => $content->source,
            'summary' => $content->summary,
            'releaseDay' => (int) ($content->release_day ?: 1),
            'body' => $content->body,
            'vimeoUrl' => $content->external_url,
            'externalUrl' => $content->external_url,
            'sizeHuman' => self::humanSize($content->size_bytes),
            'icon' => ContentType::iconFor($content->type),
            'color' => ContentType::colorFor($content->type),
            'hasFile' => (bool) $hasFile,
            'previewUrl' => $hasFile
                ? route('backend.courses.modules.contents.preview', [$course->id, $module->id, $content->id])
                : null,
            'updateUrl' => route('backend.courses.modules.contents.update', [$course->id, $module->id, $content->id]),
            'deleteUrl' => route('backend.courses.modules.contents.destroy', [$course->id, $module->id, $content->id]),
            'flipbook' => $flipbook,
        ];
    }

    /** Human-readable byte size (mirrors the old show.blade closure). */
    private static function humanSize(?int $bytes): string
    {
        if (! $bytes) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / 1024 ** $i, 1).' '.$units[$i];
    }
}
