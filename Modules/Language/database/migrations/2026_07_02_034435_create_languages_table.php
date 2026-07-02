<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();

            // Locale code (e.g. 'en', 'hi') — the value stored on students.preferred_language
            // and used as the assessment translation locale.
            $table->string('code', 10)->unique();

            $table->string('name');                     // English display name, e.g. "Hindi"
            $table->string('native_name')->nullable();  // e.g. "हिन्दी"

            // Auto-translate assessment questions into this language.
            $table->boolean('is_translation_target')->default(false);
            // The source language questions are authored in (only one expected).
            $table->boolean('is_source')->default(false);

            $table->integer('sort_order')->default(0);

            // 1 = active (selectable), 0 = inactive. Matches the app-wide status convention.
            $table->tinyInteger('status')->default(1);

            $table->integer('created_by')->unsigned()->nullable();
            $table->integer('updated_by')->unsigned()->nullable();
            $table->integer('deleted_by')->unsigned()->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
