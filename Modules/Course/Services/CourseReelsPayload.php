<?php

namespace Modules\Course\Services;

use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Builds the plain-array state the "Reels" Vue island renders from — the Vue
 * counterpart of the old Livewire ReelsManager render(). Reels are course
 * content of type=reel; the payload carries the flat reel list (each with its
 * module label + action URLs) plus the module list for the add-reel dropdown.
 *
 * Used by the reels host tab (for($course)) and by CourseReelsController, which
 * returns reels($course) as the refreshed list after every mutation.
 */
class CourseReelsPayload
{
    /**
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
                'reelStore' => route('backend.courses.reels.store', $course->id),
                'chunkCreate' => route('backend.chunk-upload.create'),
                'chunkBase' => url('admin/chunk-upload/multipart'),
            ],
            'modules' => $course->modules->map(fn (CourseModule $m) => [
                'id' => $m->id,
                'position' => $m->position,
                'title' => $m->title,
            ])->values()->all(),
            'reels' => self::reelList($course),
        ];
    }

    /**
     * Just the flat reel list — returned after a mutation so the island can swap
     * its `reels` state without a page reload.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function reels(Course $course): array
    {
        return self::reelList(self::load($course));
    }

    private static function load(Course $course): Course
    {
        return Course::with([
            'modules' => fn ($q) => $q->orderBy('position'),
            'modules.contents' => fn ($q) => $q->where('type', 'reel')->orderBy('position'),
        ])->findOrFail($course->id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function reelList(Course $course): array
    {
        $out = [];
        foreach ($course->modules as $module) {
            foreach ($module->contents as $reel) {
                $out[] = self::reel($course, $module, $reel);
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private static function reel(Course $course, CourseModule $module, CourseContent $reel): array
    {
        $hasFile = $reel->source === 'upload' && $reel->storage_path;

        return [
            'id' => $reel->id,
            'title' => $reel->title,
            'moduleId' => $reel->course_module_id,
            'moduleTitle' => $module->title,
            'source' => $reel->source,
            'releaseDay' => (int) ($reel->release_day ?: 1),
            'vimeoUrl' => $reel->external_url,
            'externalUrl' => $reel->external_url,
            'sizeHuman' => self::humanSize($reel->size_bytes),
            'hasFile' => (bool) $hasFile,
            'previewUrl' => $hasFile
                ? route('backend.courses.modules.contents.preview', [$course->id, $module->id, $reel->id])
                : null,
            'updateUrl' => route('backend.courses.reels.update', [$course->id, $reel->id]),
            'deleteUrl' => route('backend.courses.reels.destroy', [$course->id, $reel->id]),
        ];
    }

    /** Human-readable byte size (mirrors the old reels-manager closure). */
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
