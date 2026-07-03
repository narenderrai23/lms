<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add column only if it doesn't exist
        if (!Schema::hasColumn('courses', 'code')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('code', 20)->nullable()->after('id');
            });

            // Populate existing rows
            DB::statement("
                UPDATE courses
                SET code = CONCAT('CRS', LPAD(id, 3, '0'))
                WHERE code IS NULL
            ");

            // Make column NOT NULL
            DB::statement("
                ALTER TABLE courses
                MODIFY COLUMN code VARCHAR(20) NOT NULL
            ");
        }

        // Add unique index only if it doesn't exist
        $indexes = collect(DB::select("SHOW INDEX FROM courses"))
            ->pluck('Key_name');

        if (!$indexes->contains('uq_courses_code')) {
            DB::statement("
                ALTER TABLE courses
                ADD CONSTRAINT uq_courses_code UNIQUE (code)
            ");
        }
    }

    public function down(): void
    {
        $indexes = collect(DB::select("SHOW INDEX FROM courses"))
            ->pluck('Key_name');

        if ($indexes->contains('uq_courses_code')) {
            DB::statement("
                ALTER TABLE courses
                DROP INDEX uq_courses_code
            ");
        }

        if (Schema::hasColumn('courses', 'code')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }
};