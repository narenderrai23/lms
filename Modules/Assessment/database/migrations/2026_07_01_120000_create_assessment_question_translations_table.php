<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-locale translation of a question's text, four options and explanation.
     * The English source stays on assessment_questions; each target locale gets
     * one row here. `correct_option` is never stored (the A..D letter never
     * changes), so grading is unaffected by translation.
     *
     * `source_hash` records the English content a translation was made from so a
     * later English edit can flag it as stale and refresh only what changed.
     * `edited_by_admin` protects a hand-corrected translation from being
     * overwritten by re-translation.
     */
    public function up(): void
    {
        Schema::create('assessment_question_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->text('question');
            $table->text('option_a');
            $table->text('option_b');
            $table->text('option_c');
            $table->text('option_d');
            $table->text('explanation')->nullable();
            $table->string('source_hash', 64)->nullable()->comment('sha1 of the English fields this was translated from');
            $table->boolean('edited_by_admin')->default(false);
            $table->string('status', 16)->default('pending')->comment('pending|done|failed');
            $table->timestamps();

            // Explicit short names — the auto-generated ones exceed MySQL's 64-char limit.
            $table->unique(['assessment_question_id', 'locale'], 'aqt_question_locale_unique');
            $table->index('locale', 'aqt_locale_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_question_translations');
    }
};
