<?php

namespace Modules\Course\Services;

/**
 * Merges watched [start, end] time ranges into a canonical, non-overlapping set
 * and reports the total UNIQUE seconds they cover.
 *
 * This is the anti-cheat core of video-watch tracking: because coverage is the
 * union of actually-played ranges (not the furthest scrubber position), a student
 * cannot drag the playhead to the end to fake 100% — only the seconds truly
 * played count. Ranges within {@see GAP} seconds of each other are fused so
 * ordinary player jitter and sub-second heartbeat gaps don't fragment the set.
 */
class WatchIntervals
{
    /** Adjacent/overlapping ranges within this many seconds are merged into one. */
    private const GAP = 1;

    /**
     * Fold new segments into the stored set.
     *
     * @param  array<int, array{0: int|float, 1: int|float}>  $existing  canonical merged ranges
     * @param  array<int, array{0: int|float, 1: int|float}>  $incoming  newly observed [start,end] pairs
     * @param  int  $duration  clamp bound (0 = unknown, no upper clamp)
     * @return array{intervals: array<int, array{0:int,1:int}>, seconds: int}
     */
    public static function merge(array $existing, array $incoming, int $duration = 0): array
    {
        $ranges = [];

        foreach (array_merge($existing, $incoming) as $seg) {
            if (! is_array($seg) || ! array_key_exists(0, $seg) || ! array_key_exists(1, $seg)) {
                continue;
            }

            $start = (int) floor((float) $seg[0]);
            $end   = (int) ceil((float) $seg[1]);

            if ($duration > 0) {
                $start = max(0, min($start, $duration));
                $end   = max(0, min($end, $duration));
            } else {
                $start = max(0, $start);
                $end   = max(0, $end);
            }

            if ($end - $start < 1) {
                continue; // drop zero/sub-second and inverted ranges
            }

            $ranges[] = [$start, $end];
        }

        if (empty($ranges)) {
            return ['intervals' => [], 'seconds' => 0];
        }

        usort($ranges, fn ($a, $b) => $a[0] <=> $b[0]);

        $merged = [];
        $cur = $ranges[0];

        for ($i = 1, $n = count($ranges); $i < $n; $i++) {
            [$s, $e] = $ranges[$i];

            if ($s <= $cur[1] + self::GAP) {
                $cur[1] = max($cur[1], $e); // overlap / adjacent → extend
            } else {
                $merged[] = $cur;
                $cur = [$s, $e];
            }
        }
        $merged[] = $cur;

        $seconds = 0;
        foreach ($merged as [$s, $e]) {
            $seconds += $e - $s;
        }

        return ['intervals' => $merged, 'seconds' => $seconds];
    }
}
