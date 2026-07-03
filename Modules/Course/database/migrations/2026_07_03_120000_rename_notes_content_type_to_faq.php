<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "notes" content type was renamed to "faq" (Course Notes → Course FAQ).
 * Re-key any existing rows so they keep rendering under the new type.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('course_contents')->where('type', 'notes')->update(['type' => 'faq']);
    }

    public function down(): void
    {
        DB::table('course_contents')->where('type', 'faq')->update(['type' => 'notes']);
    }
};
