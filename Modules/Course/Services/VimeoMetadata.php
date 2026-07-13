<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Course\Models\CourseContent;

/**
 * Fetches public Vimeo video metadata through the oEmbed endpoint
 * (https://vimeo.com/api/oembed.json) — the same credential-free API the reel
 * thumbnail proxy uses. No access token required; only publicly-embeddable
 * fields (duration, title, thumbnail, dimensions) are returned.
 *
 * Used to learn a lesson's runtime so the watch tracker has an authoritative
 * duration up front. Results are cached for a day, and the resolved duration is
 * persisted onto the CourseContent so it is fetched at most once per video.
 */
class VimeoMetadata
{
    /**
     * Runtime (whole seconds) of a Vimeo lesson, or null when unavailable.
     *
     * Resolves in three tiers so it stays cheap after the first hit:
     *   1. the value already persisted on the content
     *   2. the day-cached oEmbed response
     *   3. a live oEmbed call (then persisted for next time)
     */
    public static function durationFor(CourseContent $content): ?int
    {
        if (! $content->isExternal() || ! $content->external_id) {
            return null;
        }

        if ($content->duration_seconds) {
            return (int) $content->duration_seconds;
        }

        $meta = self::fetch((string) $content->external_id);
        $duration = $meta['duration'] ?? null;

        if ($duration && $duration > 0) {
            // Persist without touching timestamps / other attributes.
            $content->forceFill(['duration_seconds' => (int) $duration])->saveQuietly();

            return (int) $duration;
        }

        return null;
    }

    /**
     * Day-cached oEmbed lookup for a Vimeo id. Returns the normalized fields, or
     * an empty array on any failure (network, private video, 404).
     *
     * @return array{duration?: int, title?: string, thumbnail?: string, width?: int, height?: int}
     */
    public static function fetch(string $vimeoId): array
    {
        return Cache::remember("vimeo_meta:{$vimeoId}", now()->addDay(), function () use ($vimeoId) {
            try {
                $res = Http::timeout(6)->get('https://vimeo.com/api/oembed.json', [
                    'url' => "https://vimeo.com/{$vimeoId}",
                ]);

                if (! $res->ok()) {
                    return [];
                }

                return array_filter([
                    'duration'  => (int) $res->json('duration'),
                    'title'     => $res->json('title'),
                    'thumbnail' => $res->json('thumbnail_url'),
                    'width'     => (int) $res->json('width'),
                    'height'    => (int) $res->json('height'),
                ]);
            } catch (\Throwable $e) {
                return [];
            }
        });
    }
}
