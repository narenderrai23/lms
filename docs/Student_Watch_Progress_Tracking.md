# How to Work With / Track Student Watch Progress

This document explains how the Course module records, computes, stores, and
displays a student's **watch progress** for course content (primarily video).

It covers the full lifecycle: how a video becomes trackable (HLS transcoding),
how each fetched segment is logged against an enrollment, how the watch
percentage is computed, where it is persisted, and where you read it back for
the student, admin, and trainer views.

---

## 1. The Big Idea

Watch progress is **derived from chunked (HLS) video streaming**, not from a
JavaScript "video timeupdate" event.

When an uploaded video is transcoded, it is split into an `.m3u8` playlist plus
many short `.ts` segments (e.g. `seg00000.ts`, `seg00001.ts`, …). The player
fetches one segment at a time through an **authorized, signed route**. Every
segment request is logged server-side, and the watch percentage is simply:

```
watch_percent = round( distinct segments fetched ÷ total segments × 100 )
```

Because we count **distinct** segment indices, re-watching or seeking backward
never pushes the percentage past 100%, and skipping ahead does not falsely
inflate it (a skipped segment is simply never counted).

> **Key consequence:** progress tracking only works for videos that have a
> **ready HLS rendition**. Single-file streams (audio, PDFs, legacy videos with
> no HLS) only record *that* the content was opened (`first_viewed_at` /
> `last_viewed_at`) — they do **not** produce a watch percentage.

---

## 2. Data Model

### `content_views` table

One row per `(enrollment, content)` pair. Created in
[2026_05_28_100300_create_course_enrollments_table.php](../Modules/Course/database/migrations/2026_05_28_100300_create_course_enrollments_table.php),
extended with `segments_seen` in
[2026_06_02_120000_add_hls_to_course_contents_table.php](../Modules/Course/database/migrations/2026_06_02_120000_add_hls_to_course_contents_table.php).

| Column                  | Type            | Meaning |
|-------------------------|-----------------|---------|
| `id`                    | bigint          | PK |
| `course_enrollment_id`  | FK → `course_enrollments` | Which enrollment (student + course) |
| `course_content_id`     | FK → `course_contents`    | Which piece of content |
| `watch_percent`         | tinyint (0–100) | Computed progress; `0` until segments arrive |
| `segments_seen`         | json (nullable) | Array of distinct segment indices fetched, e.g. `[0,1,2,5]` |
| `first_viewed_at`       | timestamp       | First time content was opened |
| `last_viewed_at`        | timestamp       | Most recent fetch (segment or single-file) |
| `timestamps`            | —               | created/updated |
| **Unique**              | `(course_enrollment_id, course_content_id)` | One row per enrollment+content |

### `course_contents` HLS columns

These live on the content row and drive transcoding + the denominator:

| Column              | Meaning |
|---------------------|---------|
| `hls_status`        | `null` = legacy single-file; otherwise `pending` → `processing` → `ready` \| `failed` |
| `hls_path`          | Path to the generated `.m3u8` on the private `storage_disk` |
| `hls_segment_count` | **Total segments** — the denominator for `watch_percent` |

### Models

- [ContentView.php](../Modules/Course/Models/ContentView.php) — the view row, holds the `recordSegment()` logic.
- [CourseEnrollment.php](../Modules/Course/Models/CourseEnrollment.php) — `contentViews()` hasMany; also `progressPercent()` (module-level progress, separate concept — see §7).
- `CourseContent` — exposes `hasHls()`, `hlsDirectory()`, `hls_segment_count`.

---

## 3. The Tracking Flow (end to end)

```
Student opens content page
        │
        ▼
content.blade.php decides player:
  • Vimeo embed   → no tracking
  • HLS (ready)   → <video> + hls.js, points at signed playlist URL
  • single-file   → <video src=signedUrl>  (logView only)
        │ (HLS path)
        ▼
GET content/{id}/hls.m3u8   → playlist()
  • verifies signature + enrollment + module unlock + release window
  • rewrites every "segNNNNN.ts" line into a SIGNED segment URL
        │
        ▼
Player fetches segments one by one as it plays/buffers
GET content/{id}/seg/{segment}   → segment()
  • verifies signature + authorization again
  • streams the .ts chunk
  • logSegment(): records the segment index, recomputes watch_percent
        │
        ▼
content_views row updated (segments_seen grows, watch_percent recomputed)
```

### Routes
Defined in [Modules/Course/Routes/web.php](../Modules/Course/Routes/web.php) (student portal group):

| Method | URI | Name | Controller method |
|--------|-----|------|--------------------|
| GET | `content/{content}/stream`        | `student.portal.content.stream`  | `stream()`   |
| GET | `content/{content}/hls.m3u8`      | `student.portal.content.hls`     | `playlist()` |
| GET | `content/{content}/seg/{segment}` | `student.portal.content.segment` | `segment()`  |

All three live in
[ContentStreamController.php](../Modules/Course/Http/Controllers/Portal/ContentStreamController.php).

---

## 4. How a Segment Is Recorded

When the player requests a segment, `segment()` calls `logSegment()`, which
finds-or-creates the `content_views` row and then calls
[`ContentView::recordSegment()`](../Modules/Course/Models/ContentView.php):

```php
public function recordSegment(int $segmentIndex, int $totalSegments): int
{
    $seen = $this->segments_seen ?? [];

    if (! in_array($segmentIndex, $seen, true)) {
        $seen[] = $segmentIndex;            // only DISTINCT indices count
    }

    $this->segments_seen = array_values($seen);

    $this->watch_percent = $totalSegments > 0
        ? (int) min(100, round(count($seen) / $totalSegments * 100))
        : 0;

    return $this->watch_percent;
}
```

`logSegment()` also stamps `first_viewed_at` (on first creation) and
`last_viewed_at` (every time), then `save()`s.

For non-HLS content, `logView()` does the same timestamp bookkeeping but never
touches `watch_percent` / `segments_seen`.

### Authorization on every request
Both `playlist()` and `segment()` re-run `resolveContent()`, which enforces:
1. A signed URL (`hasValidSignature()`), otherwise `403`.
2. Authenticated `student` guard, otherwise `401`.
3. An **active** enrollment for the content's course, otherwise `404`.
4. The module is unlocked (`isModuleUnlocked`), otherwise `423 Locked`.
5. The content is released for this enrollment (`isReleasedFor`), otherwise `425 Too Early`.

This means progress can only be recorded for content the student is actually
entitled to watch — there is no unauthenticated/unauthorized write path.

---

## 5. Why Segments Are Signed (Security Notes)

- The stored `.m3u8` only lists **relative** segment names. The real file paths
  never leave the server — `playlist()` rewrites each line into a
  `temporarySignedRoute`, so the player can only reach segments through the
  authorized `segment()` route.
- The playlist URL gets a generous TTL (default **7200s**) so a long viewing
  session doesn't expire mid-playback; each segment URL gets its own expiry
  from `HlsSettings::timeoutSeconds()`.
- All responses are `no-store` / `nosniff` / `Accept-Ranges: none` to discourage
  caching and whole-file grabbing.
- The player UI adds a per-student watermark and disables download/right-click
  (see [content.blade.php](../Modules/Course/Resources/views/portal/courses/content.blade.php)) — defense-in-depth, not the tracking mechanism itself.

---

## 6. Where Progress Is Displayed (Reading It Back)

### a) Admin / Trainer — per-enrollment detail
[enrollments/show.blade.php](../Modules/Course/Resources/views/backend/enrollments/show.blade.php)
shows each module and, under it, each content item with its watch bar:

```php
$views = $enrollment->contentViews->keyBy('course_content_id');
// ...
$view  = $views->get($content->id);
$watch = $view->watch_percent ?? 0;   // 0 if never opened / no HLS
```

The bar turns green at `>= 100%`, otherwise blue.

### b) Admin — aggregate watch analytics
[VideoStreamingController::watchAnalytics()](../Modules/Course/Http/Controllers/Backend/VideoStreamingController.php)
rolls the `content_views` rows up into three numbers shown on the Video
Streaming admin page:

```php
'views'       => ContentView::count(),                                  // total view rows
'completed'   => ContentView::where('watch_percent', '>=', 100)->count(),
'avg_percent' => round(ContentView::avg('watch_percent') ?? 0),
```

### Querying progress yourself
```php
// One student's progress on one content item:
$pct = ContentView::where('course_enrollment_id', $enrollmentId)
    ->where('course_content_id', $contentId)
    ->value('watch_percent') ?? 0;

// Everything a student has watched in a course:
$enrollment->contentViews()->where('watch_percent', '>', 0)->get();

// Course-wide completion rate for one content item:
$rows  = ContentView::where('course_content_id', $contentId)->get();
$rate  = $rows->avg('watch_percent');
```

---

## 7. Watch Progress vs. Module Progress — Don't Confuse Them

There are **two independent progress concepts**:

| | Watch progress | Module / course progress |
|--|----------------|--------------------------|
| Stored in | `content_views.watch_percent` | `module_completions` rows |
| Source | distinct HLS segments fetched | a module marked complete (+ trainer approval if required) |
| Computed by | `ContentView::recordSegment()` | `CourseEnrollment::progressPercent()` |
| Automatic? | Yes, as the video plays | No — a trainer/admin (or completion rule) marks the module |

`progressPercent()` is the green bar at the **top** of the enrollment show page
(modules completed ÷ total modules). The small per-content bars **inside** each
module come from `watch_percent`. Watching a video does **not** automatically
complete its module.

---

## 8. Prerequisites & Gotchas

- **HLS must be enabled and ffmpeg available.** Transcoding runs in
  [TranscodeContentToHls](../Modules/Course/Jobs/TranscodeContentToHls.php) and
  needs `COURSE_FFMPEG_PATH` plus a **real queue worker**
  (`QUEUE_CONNECTION` ≠ `sync`). Without a ready HLS rendition, a video falls
  back to the single-file stream and produces **no watch percentage**.
- **`hls_segment_count` is the denominator.** If it is `null`/`0`,
  `recordSegment()` returns `0%` — progress can't be computed.
- **Vimeo-sourced videos are embedded via iframe** and are **not tracked** at
  all (the segments never pass through our server).
- **`segments_seen` is JSON.** For a long video it can hold hundreds of integer
  indices per row; that's expected.
- **Progress accuracy depends on the player buffering.** hls.js may pre-buffer a
  few segments ahead; those count as "seen" once fetched even if the student
  closes the tab before they're rendered. This slightly over-reports on early
  exits and is an accepted trade-off.
- **Re-watching is idempotent** — fetching an already-seen segment does not
  change `watch_percent`.

---

## 9. Quick Reference — Key Files

| Concern | File |
|---------|------|
| Record segment / compute % | [Models/ContentView.php](../Modules/Course/Models/ContentView.php) |
| Serve playlist + segments, log views | [Http/Controllers/Portal/ContentStreamController.php](../Modules/Course/Http/Controllers/Portal/ContentStreamController.php) |
| Player + hls.js front-end | [Resources/views/portal/courses/content.blade.php](../Modules/Course/Resources/views/portal/courses/content.blade.php) |
| Admin analytics + transcode requeue | [Http/Controllers/Backend/VideoStreamingController.php](../Modules/Course/Http/Controllers/Backend/VideoStreamingController.php) |
| Per-enrollment progress UI | [Resources/views/backend/enrollments/show.blade.php](../Modules/Course/Resources/views/backend/enrollments/show.blade.php) |
| Routes | [Routes/web.php](../Modules/Course/Routes/web.php) |
| Schema (content_views) | [migrations/...create_course_enrollments_table.php](../Modules/Course/database/migrations/2026_05_28_100300_create_course_enrollments_table.php) |
| Schema (segments_seen + HLS cols) | [migrations/...add_hls_to_course_contents_table.php](../Modules/Course/database/migrations/2026_06_02_120000_add_hls_to_course_contents_table.php) |
| Transcode job | [Jobs/TranscodeContentToHls.php](../Modules/Course/Jobs/TranscodeContentToHls.php) |
