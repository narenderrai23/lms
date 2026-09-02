<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Socialite login has been removed. The migrations that created
     * `user_providers` are gone and `users.social_profiles` is no longer part
     * of the profile-columns migration, so a fresh install never creates
     * either. This cleans up databases that were already migrated and drops
     * the now-fileless migration rows so `migrate:rollback` does not choke on
     * them.
     */
    public function up(): void
    {
        Schema::dropIfExists('user_providers');

        if (Schema::hasColumn('users', 'social_profiles')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('social_profiles');
            });
        }

        DB::table('migrations')
            ->whereIn('migration', [
                '2024_03_24_195455_create_user_providers_table',
                '2026_02_25_225040_add_indexes_to_user_providers_table',
            ])
            ->delete();
    }

    /**
     * Irreversible — social login no longer exists in the codebase, so there
     * is nothing to restore it to.
     */
    public function down(): void
    {
        //
    }
};
