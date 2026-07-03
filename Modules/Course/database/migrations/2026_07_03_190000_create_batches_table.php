<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A batch (cohort) is one Course running at one Center, taught by one Trainer,
 * over a date range. It is the join entity that ties Center, Course and Trainer
 * together; students join a batch via their course_enrollments.batch_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();

            $table->string('code')->nullable()->unique()->comment('Batch code e.g. B-2026-01');
            $table->string('name')->comment('Batch name / label');

            $table->foreignId('center_id')->constrained('centers')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            // A batch may not have a trainer assigned yet; nulled if the trainer is removed.
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable()->comment('Max students, null = unlimited');

            $table->tinyInteger('status')->default(1)->unsigned()
                ->comment('1=Active 0=Inactive 2=Upcoming 3=Completed');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['center_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
