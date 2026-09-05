<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the source column that flagged admin overrides. Manual override was
 * removed, so every row is computed from the machine punches and the flag has
 * no meaning. Guarded with hasColumn because the create migration no longer
 * adds it — a fresh install has nothing to drop.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('student_attendances', 'source')) {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('student_attendances', 'source')) {
            Schema::table('student_attendances', function (Blueprint $table) {
                $table->string('source', 10)->default('auto')->after('status');
            });
        }
    }
};
