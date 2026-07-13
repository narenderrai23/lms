<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enrich `content_views` so a single row per (enrollment, content) can hold the
 * full watch picture for a video lesson — not just "opened / not opened".
 *
 * The columns are written by the portal video-progress heartbeat
 * (Modules\Course\Http\Controllers\Portal\VideoProgressController):
 *   - duration_seconds     the video's runtime, reported by the client player SDK
 *   - watched_seconds      UNIQUE coverage of the timeline (merged intervals) —
 *                          this is what watch_percent is derived from, so dragging
 *                          the scrubber to the end can't fake 100%
 *   - total_watch_seconds  wall-clock time actually spent playing (counts replays)
 *   - position_seconds     last playhead position, for "resume where you left off"
 *   - intervals            the merged [start,end] ranges backing watched_seconds
 *   - completed_at         stamped once watch_percent crosses the completion gate
 *
 * `watch_percent` already exists (unsignedTinyInteger) and is reused as the
 * rounded unique-coverage percentage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_views', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->nullable()->after('watch_percent');
            $table->unsignedInteger('watched_seconds')->default(0)->after('duration_seconds');
            $table->unsignedInteger('total_watch_seconds')->default(0)->after('watched_seconds');
            $table->unsignedInteger('position_seconds')->default(0)->after('total_watch_seconds');
            $table->json('intervals')->nullable()->after('position_seconds');
            $table->timestamp('completed_at')->nullable()->after('intervals');
            $table->decimal('max_playback_rate', 4, 2)->nullable()->after('total_watch_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('content_views', function (Blueprint $table) {
            $table->dropColumn([
                'duration_seconds', 'watched_seconds', 'total_watch_seconds',
                'position_seconds', 'intervals', 'completed_at',
            ]);
        });
    }
};
