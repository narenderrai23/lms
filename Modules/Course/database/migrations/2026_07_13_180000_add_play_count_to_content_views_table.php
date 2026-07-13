<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-video play aggregates on the watch row:
 *   - first_played_at  when the student first pressed play on this video
 *   - play_count       how many separate times the video was played (one per
 *                      play→pause span, counted when a new watch session opens)
 *
 * The per-view breakdown (each play's start%→end% and time spent) lives in the
 * companion content_watch_sessions table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_views', function (Blueprint $table) {
            $table->timestamp('first_played_at')->nullable()->after('first_viewed_at');
            $table->unsignedInteger('play_count')->default(0)->after('first_played_at');
        });
    }

    public function down(): void
    {
        Schema::table('content_views', function (Blueprint $table) {
            $table->dropColumn(['first_played_at', 'play_count']);
        });
    }
};
