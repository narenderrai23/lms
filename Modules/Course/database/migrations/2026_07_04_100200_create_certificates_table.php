<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A course-completion certificate issued to a student by a trainer. Eligibility
 * is gated in the app (all modules complete + final exam passed); this table is
 * the issued register. One certificate per (student, course).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('batches')->nullOnDelete();

            $table->string('certificate_no')->unique();
            $table->unsignedBigInteger('issued_by')->nullable()->comment('trainer id');
            $table->string('issued_by_name')->nullable();
            $table->dateTime('issued_at');
            $table->decimal('final_percentage', 5, 2)->nullable();

            $table->string('remarks')->nullable();
            $table->tinyInteger('status')->default(1)->unsigned()->comment('1=Issued 0=Revoked');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['student_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
