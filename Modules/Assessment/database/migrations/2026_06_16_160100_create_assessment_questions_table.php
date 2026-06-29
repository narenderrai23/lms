<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Four-option MCQ, modelled inline to mirror the source quiz bank
     * (option_a..option_d + correct_option letter). difficulty E/M/H and
     * bloom R/U/A/N are kept for filtering/weighting.
     */
    public function up(): void
    {
        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_assessment_id')->constrained('module_assessments')->cascadeOnDelete();
            $table->string('external_id', 20)->nullable()->comment('Source ID, e.g. M3-15 / FE-01');
            $table->string('module_no', 10)->nullable()->comment('Source module label, e.g. M3');
            $table->string('topic')->nullable();
            $table->char('difficulty', 1)->nullable()->comment('E|M|H');
            $table->char('bloom', 1)->nullable()->comment('R|U|A|N');
            $table->text('question');
            $table->text('option_a');
            $table->text('option_b');
            $table->text('option_c');
            $table->text('option_d');
            $table->char('correct_option', 1)->comment('A|B|C|D');
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();

            $table->unique(['module_assessment_id', 'external_id']);
            $table->index(['module_assessment_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_questions');
    }
};
