<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Register the `generate_magic_link` permission on existing installs so it can
 * be granted to roles without re-running the permission seeder. Super admin
 * already bypasses the gate (see AppServiceProvider), so no role grant here.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['name' => 'generate_magic_link', 'guard_name' => 'web'],
            ['created_at' => now(), 'updated_at' => now()],
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')
            ->where('name', 'generate_magic_link')
            ->where('guard_name', 'web')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
