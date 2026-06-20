<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_contents', function (Blueprint $table) {
            // Free-text payload for content that has no uploaded file. Currently
            // holds the indented outline for interactive ("markmap") mind maps,
            // which are rendered client-side rather than streamed from disk.
            $table->text('body')->nullable()->after('external_url');
        });
    }

    public function down(): void
    {
        Schema::table('course_contents', function (Blueprint $table) {
            $table->dropColumn('body');
        });
    }
};
