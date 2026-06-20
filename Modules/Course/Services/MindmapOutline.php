<?php

namespace Modules\Course\Services;

/**
 * Turns a Markdown mind-map outline into the node tree that markmap-view
 * renders on the client.
 *
 * The format is standard Markdown, the same syntax markmap / Markdown Preview
 * Enhanced use:
 *   - Headings (`#`, `##`, `###`, …) set depth by their level: `#` is depth 0,
 *     `##` is one level deeper, and so on.
 *   - List items (`-`, `*`, `+`, or `1.`) and plain lines hang under the most
 *     recent heading; their own indentation nests them further.
 *   - Inline `**bold**` and `[label](url)` are converted; everything else is
 *     HTML-escaped (node content is rendered as HTML by markmap).
 *
 * Example:
 *   # Pico Laser
 *   ## Primary Uses
 *   - Pigmentation
 *   - Tattoo Removal
 *     - Black Tattoos
 *
 * A heading-free, purely indented outline still works: with no heading to
 * anchor them, lines nest by indentation alone (each step deeper is one level).
 *
 * The first top-level line normally becomes the centre node; when the outline
 * has several top-level lines they are hung under a synthesized root using the
 * content title.
 */
class MindmapOutline
{
    /**
     * @return array{content: string, children: array, payload: array}
     */
    public static function toTree(string $outline, string $rootTitle = 'Mind Map'): array
    {
        $rows = self::rows($outline);

        $root = ['content' => e($rootTitle), 'children' => [], 'payload' => ['fold' => 0]];

        // Stack of [depth => node reference] so each row attaches to the nearest
        // shallower ancestor. We thread by index into a flat node list to keep
        // PHP's by-value array copies from detaching the references.
        $nodes = [$root];
        $stack = [-1 => 0]; // depth => node index; root sits at depth -1

        foreach ($rows as [$depth, $text]) {
            $node = ['content' => self::inline($text), 'children' => [], 'payload' => ['fold' => 0]];
            $nodes[] = $node;
            $childIndex = array_key_last($nodes);

            // Nearest ancestor is the deepest entry on the stack with depth < this.
            $parentDepth = -1;
            foreach ($stack as $d => $_) {
                if ($d < $depth && $d > $parentDepth) {
                    $parentDepth = $d;
                }
            }
            $parentIndex = $stack[$parentDepth];
            $nodes[$parentIndex]['children'][] = $childIndex;

            // This node becomes the anchor for its own depth; drop deeper entries.
            foreach (array_keys($stack) as $d) {
                if ($d >= $depth) {
                    unset($stack[$d]);
                }
            }
            $stack[$depth] = $childIndex;
        }

        // When the outline already has a single centre node, use it directly
        // instead of nesting it under a duplicate title root.
        $topLevel = $nodes[0]['children'];
        $rootIndex = count($topLevel) === 1 ? $topLevel[0] : 0;

        return self::materialize($nodes, $rootIndex);
    }

    /**
     * Parse Markdown into [depth, text] pairs.
     *
     * Headings set depth directly from their level (`#` → 0, `##` → 1, …). List
     * items and plain lines belong to the current heading section: they sit one
     * level below it, and their own indentation nests them deeper still. With no
     * heading yet, they nest by indentation alone — so a heading-free indented
     * outline keeps working.
     *
     * @return array<int, array{0:int,1:string}>
     */
    private static function rows(string $outline): array
    {
        $rows = [];
        $listStack = [];     // indent widths of the currently open list/text nodes
        $sectionDepth = -1;  // depth of the active heading (-1 = none seen yet)

        foreach (preg_split('/\r\n|\r|\n/', $outline) as $line) {
            if (trim($line) === '') {
                continue;
            }

            // Heading: its level is the depth, and it resets list nesting so the
            // items that follow hang under it.
            if (preg_match('/^\s*(#{1,6})\s+(.+)$/', $line, $m)) {
                $text = rtrim($m[2]);
                if ($text === '') {
                    continue;
                }
                $sectionDepth = strlen($m[1]) - 1;
                $listStack = [];
                $rows[] = [$sectionDepth, $text];

                continue;
            }

            // List item or plain line: indentation (tabs count as 2 columns)
            // sets how deeply it nests within the current heading section.
            preg_match('/^[\t ]*/', $line, $m);
            $indent = 0;
            foreach (str_split($m[0]) as $ch) {
                $indent += $ch === "\t" ? 2 : 1;
            }
            $text = preg_replace('/^[\t ]*(?:[-*+]\s+|\d+[.)]\s+)?/', '', $line);
            $text = rtrim($text);
            if ($text === '') {
                continue;
            }

            // Drop siblings and deeper items; what remains is the nesting level.
            while (! empty($listStack) && end($listStack) >= $indent) {
                array_pop($listStack);
            }
            $rows[] = [$sectionDepth + 1 + count($listStack), $text];
            $listStack[] = $indent;
        }

        return $rows;
    }

    /**
     * Resolve the flat index-based node list back into a nested tree.
     */
    private static function materialize(array $nodes, int $index): array
    {
        $node = $nodes[$index];
        $children = array_map(fn ($i) => self::materialize($nodes, $i), $node['children']);

        return [
            'content'  => $node['content'],
            'children' => $children,
            'payload'  => $node['payload'],
        ];
    }

    /**
     * Escape a node label, then re-enable a tiny, safe markdown subset:
     * **bold** and [label](http-url).
     */
    private static function inline(string $text): string
    {
        $html = e($text);
        $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
        $html = preg_replace_callback(
            '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/',
            fn ($m) => '<a href="'.$m[2].'" target="_blank" rel="noopener">'.$m[1].'</a>',
            $html,
        );

        return $html;
    }
}
