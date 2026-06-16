<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Education background fields collected on the student create/edit form.
     * All nullable — education details are supplementary, not required to
     * register a student. Placed after address for a logical column order.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('qualification')->nullable()->after('address');
            $table->string('specialization')->nullable()->after('qualification');
            $table->string('institution')->nullable()->after('specialization');
            $table->string('board_university')->nullable()->after('institution');
            $table->unsignedSmallInteger('year_of_passing')->nullable()->after('board_university');
            $table->string('grade', 50)->nullable()->after('year_of_passing');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'qualification',
                'specialization',
                'institution',
                'board_university',
                'year_of_passing',
                'grade',
            ]);
        });
    }
};
