<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records the fastest playback speed the student ever used on a video lesson,
 * reported by the player's playbackratechange event. An integrity signal: a
 * lesson "watched" entirely at 2× took half the wall-clock time, which the
 * completion report can surface alongside coverage.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Guarded: an earlier migration in this batch was later amended to add
        // this column too, so on a fresh install it may already exist.
        if (Schema::hasColumn('content_views', 'max_playback_rate')) {
            return;
        }

        Schema::table('content_views', function (Blueprint $table) {
            $table->decimal('max_playback_rate', 4, 2)->nullable()->after('total_watch_seconds');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('content_views', 'max_playback_rate')) {
            Schema::table('content_views', function (Blueprint $table) {
                $table->dropColumn('max_playback_rate');
            });
        }
    }
};
