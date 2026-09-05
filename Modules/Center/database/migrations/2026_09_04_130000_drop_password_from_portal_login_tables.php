<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the password column from the three portal login tables.
 *
 * Centers, students and trainers sign in with a one-time code only — password
 * login is not merely disabled for them, it is unavailable
 * (App\Support\LoginMethods::GUARD_METHODS), and none of their login
 * controllers ever check a password. The column was vestigial: all 38 centers
 * had it NULL. Only the `web` (admin) guard keeps a password.
 *
 * Each change is guarded with hasColumn so the migration is safe to re-run and
 * safe on a database where an earlier create migration has already been edited.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['centers', 'students', 'trainers'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'password')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('password');
                });
            }
        }
    }

    /**
     * Recreates the column as nullable. The hashes themselves are gone — this
     * only restores the shape, it cannot restore credentials.
     */
    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'password')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->string('password')->nullable()->after('email');
                });
            }
        }
    }
};
