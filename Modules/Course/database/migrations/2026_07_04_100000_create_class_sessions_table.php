<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A theory class session scheduled by a trainer for a batch. Optionally tied to
 * a course module (the topic being taught). Attendance is recorded per student
 * in class_attendances.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('batch_id')->constrained('batches')->cascadeOnDelete();
            // The topic/module being covered (optional — a session may be generic).
            $table->foreignId('course_module_id')->nullable()->constrained('course_modules')->nullOnDelete();
            // Who is conducting it; nulled if the trainer is removed.
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();

            $table->string('topic');
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_min')->default(60);

            $table->string('mode', 20)->default('offline')->comment('online|offline');
            $table->string('meeting_link')->nullable();
            $table->string('room')->nullable();

            $table->text('notes')->nullable();
            $table->tinyInteger('status')->default(1)->unsigned()
                ->comment('1=Scheduled 2=Completed 0=Cancelled');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['batch_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
    }
};
