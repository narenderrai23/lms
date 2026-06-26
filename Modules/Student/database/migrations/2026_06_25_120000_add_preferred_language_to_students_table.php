<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regional / preferred language of the student. Nullable — supplementary
     * profile info, not required to register. Stores a short language code
     * (e.g. 'hi'); the human label is resolved from Student::LANGUAGES.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('preferred_language', 20)->nullable()->after('mobile');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('preferred_language');
        });
    }
};
