<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Allow students to be created without an email (e.g. via the billing API, which
 * identifies a student by mobile). The UNIQUE index is kept — MySQL treats each
 * NULL as distinct, so multiple email-less students are allowed while real emails
 * stay unique.
 *
 * Idempotent: skips when the column is already nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Portable nullability probe (works on MySQL + sqlite for the test suite).
        $col = collect(Schema::getColumns('students'))->firstWhere('name', 'email');

        if ($col && ($col['nullable'] ?? false)) {
            return; // already nullable
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Reverting requires every student to already have a non-null email.
        Schema::table('students', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
