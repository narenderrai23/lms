<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_attendance_punches', function (Blueprint $table) {
            $table->id();

            $table->string('biometric_id', 50)->comment('enrolment id on the biometric machine');
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('device_id', 100)->nullable();
            $table->string('direction', 10)->nullable()->comment('in|out, when the machine reports it');
            $table->dateTime('punched_at');
            $table->timestamps();
            $table->unique(['biometric_id', 'punched_at']);
            $table->index(['student_id', 'punched_at']);
        });

        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('date');

            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->unsignedSmallInteger('worked_minutes')->default(0);

            $table->tinyInteger('status')->default(0)->unsigned()
                ->comment('1=Present 2=Half Day 0=Absent');
            $table->string('source', 10)->default('auto')
                ->comment('auto=computed from punches, manual=admin override');
            $table->string('remarks')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['student_id', 'date']);
            $table->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_attendances');
        Schema::dropIfExists('student_attendance_punches');
    }
};
