<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An Assessment Test. One per course_module (course_module_id set), plus
     * optional course-level quizzes such as the Final Exam (course_module_id
     * null). course_module_id is uniquely indexed so a module has at most one
     * quiz; MySQL permits many NULLs, so multiple course-level quizzes are fine.
     */
    public function up(): void
    {
        Schema::create('module_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('course_module_id')->nullable()->unique()
                ->constrained('course_modules')->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->unsignedTinyInteger('pass_percentage')->default(70);
            $table->unsignedSmallInteger('time_limit_minutes')->nullable();
            // How many questions to present (null = all). Lets a 55-question bank
            // ask a random subset per attempt.
            $table->unsignedSmallInteger('question_count')->nullable();
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_assessments');
    }
};
