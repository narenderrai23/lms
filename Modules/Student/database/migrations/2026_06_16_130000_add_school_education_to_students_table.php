<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Before higher qualification" (schooling: 10th / 12th) fields. The
     * existing qualification/specialization/… columns capture the student's
     * higher qualification; these capture the schooling that precedes it.
     * All nullable — education details are supplementary.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('school_qualification')->nullable()->after('address');
            $table->string('school_board')->nullable()->after('school_qualification');
            $table->unsignedSmallInteger('school_year_of_passing')->nullable()->after('school_board');
            $table->string('school_grade', 50)->nullable()->after('school_year_of_passing');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'school_qualification',
                'school_board',
                'school_year_of_passing',
                'school_grade',
            ]);
        });
    }
};
