<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persist the exact set of question ids presented to the student when an
 * attempt starts. Grading and the result review run against this stored set
 * instead of trusting the client to echo back every presented question — so a
 * partial/stale client submission can no longer silently shrink an attempt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->json('presented_question_ids')->nullable()->after('total_questions');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropColumn('presented_question_ids');
        });
    }
};
