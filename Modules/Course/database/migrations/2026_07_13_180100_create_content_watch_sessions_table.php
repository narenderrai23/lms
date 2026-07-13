<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per viewing SESSION of a video — a single play→pause span. Records
 * where in the timeline the student started and stopped (seconds + percent) and
 * how long they actually spent playing during that span. The client tags each
 * session with a stable token so its heartbeats upsert the same row.
 *
 * Rolled up onto content_views (play_count, watched %, total watch time); this
 * table is the "each view" detail behind those totals.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_watch_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_view_id')->constrained('content_views')->cascadeOnDelete();
            $table->string('session_token', 40);
            $table->timestamp('started_at')->nullable();
            $table->unsignedInteger('start_seconds')->default(0);
            $table->unsignedInteger('end_seconds')->default(0);
            $table->unsignedTinyInteger('start_percent')->default(0);
            $table->unsignedTinyInteger('end_percent')->default(0);
            $table->unsignedInteger('spent_seconds')->default(0);
            $table->timestamps();
            $table->unique(['content_view_id', 'session_token'], 'cws_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_watch_sessions');
    }
};
