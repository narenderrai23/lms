<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_contents', function (Blueprint $table) {
            // PDF content is rasterized to per-page images and shown as a
            // flipbook; the original PDF is never delivered to students. These
            // columns track that derived state. Only used for type = pdf.
            $table->unsignedSmallInteger('page_count')->nullable()->after('size_bytes')
                ->comment('Number of rasterized page images (pdf flipbook)');

            $table->string('pages_status', 20)->nullable()->after('page_count')
                ->comment('pending|processing|ready|failed (pdf rasterization)');

            $table->string('pages_dir')->nullable()->after('pages_status')
                ->comment('Private-disk directory holding page-{n}.webp images');
        });
    }

    public function down(): void
    {
        Schema::table('course_contents', function (Blueprint $table) {
            $table->dropColumn(['page_count', 'pages_status', 'pages_dir']);
        });
    }
};
