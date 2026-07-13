<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caches a video lesson's runtime (seconds) on the content itself. For Vimeo
 * lessons it is fetched once from Vimeo's public oEmbed API (no credentials) and
 * persisted here, so the watch tracker has an authoritative duration from the
 * first heartbeat — % watched is correct immediately and resume works before the
 * client player has reported its own duration. Null until known.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_contents', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->nullable()->after('size_bytes');
        });
    }

    public function down(): void
    {
        Schema::table('course_contents', function (Blueprint $table) {
            $table->dropColumn('duration_seconds');
        });
    }
};
