<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\WatchAggregator;
use Modules\Course\Services\WatchRedisStore;
use Modules\Course\Services\WatchSync;

/**
 * Ingests the client-side video-watch heartbeat (every ~3s while playing) and
 * folds it into HOT storage — a Redis hash `watch:{student}:{video}` — flagging
 * the key in the `dirty_watch_keys` set. A queued job (SyncWatchHistoryJob),
 * driven by Horizon on a per-minute schedule, later bulk-UPSERTs the dirty
 * hashes into MySQL (content_views + content_watch_sessions).
 *
 *     player → API (this) → Redis hash + dirty set → Horizon → Sync job → MySQL
 *
 * This keeps the request path free of per-beat MySQL writes, so thousands of
 * concurrent viewers cost O(1) Redis ops each. If Redis is unavailable the beat
 * is persisted straight to MySQL (via WatchSync) so nothing is lost.
 *
 * Authorization (enrolled → module unlocked → content released) is resolved once
 * and cached briefly, so repeated beats for the same lesson don't re-query.
 *
 * CSRF-protected; the JS sends the token as `_token` in the JSON body so
 * navigator.sendBeacon (which cannot set headers) still verifies on unload.
 */
class VideoProgressController extends Controller
{
    /**
     * How long a resolved+authorized (student, content) → enrollment stays cached.
     * Kept short so a mid-viewing gate change (module locked, enrollment expired)
     * stops being honoured within a couple of minutes.
     */
    private const AUTH_TTL_MINUTES = 2;

    public function store(Request $request, int $content): JsonResponse
    {
        $studentId    = (int) Auth::guard('student')->id();
        $enrollmentId = $this->authorizeWatch($content);

        $data = $request->validate([
            'duration'      => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'position'      => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'spent'         => ['nullable', 'numeric', 'min:0'],
            'rate'          => ['nullable', 'numeric', 'min:0', 'max:16'],
            'segments'      => ['nullable', 'array', 'max:500'],
            'segments.*'    => ['array', 'size:2'],
            // One viewing session (play→pause span), tagged with a stable token so
            // its heartbeats fold into the same record.
            'session'       => ['nullable', 'array'],
            'session.token' => ['required_with:session', 'string', 'max:40'],
            'session.start' => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'session.end'   => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'session.spent' => ['nullable', 'numeric', 'min:0', 'max:86400'],
        ]);

        $now = now()->getTimestamp();

        try {
            // Hot path: fold into Redis, flag dirty, return. No MySQL write.
            $state = WatchRedisStore::record($studentId, $enrollmentId, $content, $data, $now);
        } catch (\Throwable $e) {
            // Redis down — don't drop the beat: apply against the durable row and
            // persist immediately.
            report($e);
            $state = WatchAggregator::apply(
                WatchSync::stateFromDb($enrollmentId, $content) + ['enrollment_id' => $enrollmentId, 'content_id' => $content],
                $data,
                $now
            );
            WatchSync::persist([$state], $now);
        }

        return response()->json([
            'ok'         => true,
            'percent'    => (int) $state['watch_percent'],
            'watched'    => (int) $state['watched_seconds'],
            'duration'   => (int) $state['duration_seconds'],
            'play_count' => (int) $state['play_count'],
            'completed'  => ! empty($state['completed_at']),
        ]);
    }

    /**
     * Resolve + authorize the video lesson for the current student and return the
     * enrollment id, cached for a few minutes so repeated 3s beats skip the DB.
     */
    private function authorizeWatch(int $contentId): int
    {
        $student = Auth::guard('student')->user();
        abort_unless($student, 401);

        $cacheKey = "watch_auth:{$student->id}:{$contentId}";
        $cached = Cache::get($cacheKey);
        if ($cached) {
            return (int) $cached;
        }

        $enrollment = $this->resolve($student->id, $contentId);
        Cache::put($cacheKey, $enrollment->id, now()->addMinutes(self::AUTH_TTL_MINUTES));

        return (int) $enrollment->id;
    }

    /**
     * Full gate: content is a video → student is actively enrolled → the module
     * is unlocked → the content is released. Aborts on any failed check.
     */
    private function resolve(int $studentId, int $contentId): CourseEnrollment
    {
        $content = CourseContent::findOrFail($contentId);
        abort_unless($content->type === 'video', 422, 'Not a trackable video lesson.');

        $module = CourseModule::findOrFail($content->course_module_id);

        $enrollment = CourseEnrollment::where('student_id', $studentId)
            ->where('course_id', $module->course_id)
            ->active()
            ->firstOrFail();

        abort_unless($enrollment->isModuleUnlocked($module), 423);
        abort_unless($content->isReleasedFor($enrollment), 425);

        return $enrollment;
    }
}
