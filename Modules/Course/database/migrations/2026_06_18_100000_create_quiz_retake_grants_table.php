<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A trainer/admin "retake grant": permission for one student to take one
     * more attempt at an Assessment Test. The first attempt is always free; any
     * 2nd+ attempt requires an unconsumed grant, which is consumed when the
     * retake attempt starts.
     */
    public function up(): void
    {
        Schema::create('quiz_retake_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_quiz_id')->constrained('module_quizzes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            // Who granted it — 'admin' (users table) or 'trainer' (trainers table).
            $table->string('granted_by_type', 16);
            $table->unsignedBigInteger('granted_by_id')->nullable();
            $table->string('granted_by_name')->nullable();
            $table->string('note')->nullable();
            // Set when the retake attempt actually starts (grant is spent).
            $table->timestamp('consumed_at')->nullable();
            $table->unsignedBigInteger('quiz_attempt_id')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'module_quiz_id', 'consumed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_retake_grants');
    }
};
