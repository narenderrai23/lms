<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link an enrollment to the batch (cohort) the student is part of. Nullable so
 * existing enrollments and direct/self enrollments without a batch stay valid;
 * nulled if the batch is removed (the enrollment and its progress survive).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('course_id')
                ->constrained('batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
        });
    }
};
