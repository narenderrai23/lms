<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-student attendance for a class session. One row per (session, student);
 * the trainer marks these after (or during) the class.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_attendances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('class_session_id')->constrained('class_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            $table->tinyInteger('status')->default(1)->unsigned()
                ->comment('1=Present 0=Absent 2=Late');
            $table->string('remarks')->nullable();
            $table->unsignedBigInteger('marked_by')->nullable()->comment('trainer id');

            $table->timestamps();

            $table->unique(['class_session_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_attendances');
    }
};
