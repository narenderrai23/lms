<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Regional feature has been removed. The original
     * 2026_05_18_130000_create_regionals_table migration is gone and
     * centers.regional_id is no longer part of the centers migration, so a
     * fresh install never creates either. This migration cleans up databases
     * that were already migrated: it drops the FK + column on centers, drops
     * the regionals table, and removes the now-fileless migration row so
     * `migrate:rollback` does not choke on it.
     */
    public function up(): void
    {
        if (Schema::hasColumn('centers', 'regional_id')) {
            Schema::table('centers', function (Blueprint $table) {
                if ($this->hasForeignKey('centers', 'regional_id')) {
                    $table->dropForeign(['regional_id']);
                }
                $table->dropColumn('regional_id');
            });
        }

        Schema::dropIfExists('regionals');

        DB::table('migrations')
            ->where('migration', '2026_05_18_130000_create_regionals_table')
            ->delete();
    }

    /**
     * Irreversible — the Regional feature no longer exists in the codebase,
     * so there is nothing to restore it to.
     */
    public function down(): void
    {
        //
    }

    /** Does $table have a foreign key on $column? */
    private function hasForeignKey(string $table, string $column): bool
    {
        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->exists();
    }
};
