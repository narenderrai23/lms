<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per answered question within an attempt.
     */
    public function up(): void
    {
        Schema::create('assessment_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_attempt_id')->constrained('assessment_attempts')->cascadeOnDelete();
            $table->foreignId('assessment_question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->char('selected_option', 1)->nullable()->comment('A|B|C|D, null if skipped');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            // Explicit short name — the auto-generated one exceeds MySQL's 64-char identifier limit.
            $table->unique(['assessment_attempt_id', 'assessment_question_id'], 'assessment_answers_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_attempt_answers');
    }
};
