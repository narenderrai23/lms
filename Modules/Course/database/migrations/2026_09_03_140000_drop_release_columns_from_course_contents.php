<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the per-lesson drip schedule. Lesson availability is now decided solely
 * by the sequential module unlock (CourseEnrollment::isModuleUnlocked), so
 * neither the day offset nor the absolute release timestamp is read any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['release_day', 'release_at'],
            fn (string $c) => Schema::hasColumn('course_contents', $c)
        ));

        if ($columns === []) {
            return;
        }

        Schema::table('course_contents', function (Blueprint $table) use ($columns): void {
            $table->dropColumn($columns);
        });
    }

    public function down(): void
    {
        Schema::table('course_contents', function (Blueprint $table): void {
            if (! Schema::hasColumn('course_contents', 'release_day')) {
                $table->unsignedSmallInteger('release_day')->default(1);
            }
            if (! Schema::hasColumn('course_contents', 'release_at')) {
                $table->timestamp('release_at')->nullable();
            }
        });
    }
};
