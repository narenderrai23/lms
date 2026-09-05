<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Students may be created without a password.
     *
     * Superseded: the password column was dropped entirely (students sign in
     * with a one-time code) and the create migration no longer adds it, so on
     * a fresh install there is nothing to alter. Kept as a guarded no-op so
     * databases migrated before that change still replay in order.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'password')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('students', 'password')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
        });
    }
};
