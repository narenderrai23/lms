<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1:1 extension of students holding the supplementary identity,
     * communication and medical details. Kept out of the (already wide)
     * students table; one row per student, created on demand.
     */
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();

            // Identity & verification.
            $table->string('aadhaar_number', 20)->nullable();
            $table->string('pan_number', 20)->nullable();

            // Communication details.
            $table->string('alternate_mobile', 20)->nullable();
            $table->string('personal_email')->nullable();
            $table->text('permanent_address')->nullable();
            $table->text('correspondence_address')->nullable();

            // Medical information.
            $table->string('blood_group', 5)->nullable();
            $table->string('allergies')->nullable();
            $table->text('medical_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
