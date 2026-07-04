<?php

namespace Modules\Course\Services;

use Modules\Course\Models\Course;

/**
 * Builds a markmap node tree for an entire course — the full course chain:
 *
 *   Course (root) → Modules → Content items
 *
 * Emits the same {content, children, payload} shape {@see MindmapOutline}
 * produces, so the existing markmap-view client renders it unchanged. markmap
 * renders `content` as HTML, so every dynamic value is escaped here.
 */
class CourseMindmap
{
    /**
     * @return array{content: string, children: array, payload: array}
     */
    public static function tree(Course $course): array
    {
        // Explicit eager load (safe under preventLazyLoading), in display order.
        $course->loadMissing([
            'modules'          => fn ($q) => $q->orderBy('position'),
            'modules.contents' => fn ($q) => $q->orderBy('position'),
        ]);

        $modules = $course->modules->map(function ($module) {
            // FAQ rows are aggregated Q&A, not part of the content chain — the
            // admin content list hides them too, so keep the map consistent.
            $contents = $module->contents
                ->where('type', '!=', 'faq')
                ->map(fn ($content) => self::node(self::label($content->title, $content->type)))
                ->values()
                ->all();

            return self::node(self::label($module->title, $module->kind), $contents);
        })->values()->all();

        return self::node('<strong>'.e($course->title).'</strong>', $modules);
    }

    /**
     * @param  array<int, array>  $children
     * @return array{content: string, children: array, payload: array}
     */
    private static function node(string $content, array $children = []): array
    {
        return ['content' => $content, 'children' => $children, 'payload' => ['fold' => 0]];
    }

    /** Escaped title with a muted type/kind tag appended (rendered as HTML). */
    private static function label(string $title, ?string $tag): string
    {
        $label = e($title);

        if ($tag !== null && $tag !== '') {
            $label .= ' <span style="opacity:.55;font-size:.82em">'.e(ucfirst($tag)).'</span>';
        }

        return $label;
    }
}
