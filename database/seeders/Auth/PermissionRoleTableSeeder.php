<?php

namespace Database\Seeders\Auth;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\PermissionRegistrar;

/**
 * Class PermissionRoleTableSeeder.
 *
 * Seeds the roles of all three staff panels — admin (`web`), center (`center`)
 * and trainer (`trainer`) — and the permission set each one holds. The matrices
 * below are the ones in docs/ROLES_AND_PERMISSIONS.md §4; keep the two in step.
 *
 * Idempotent: it runs on every db:seed, so roles are updateOrCreate'd and the
 * portal sets are sync'd rather than only ever added to.
 *
 * Run command:
 * php artisan db:seed --class="Database\\Seeders\\Auth\\PermissionRoleTableSeeder"
 */
class PermissionRoleTableSeeder extends Seeder
{
    /**
     * Run the database seed.
     *
     * @return void
     */
    public function run()
    {
        $this->CreateDefaultPermissions();

        $this->createAdminRoles();
        $this->createPortalRoles('center', $this->centerRoles());
        $this->createPortalRoles('trainer', $this->trainerRoles());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Admin panel roles (guard `web`).
     *
     * Left on givePermissionTo rather than syncPermissions: these roles predate
     * this seeder's portal sets and an operator may have granted extra
     * permissions through the admin UI, which a sync would silently revoke.
     */
    private function createAdminRoles(): void
    {
        Role::query()->updateOrCreate(
            ['name' => 'super admin', 'guard_name' => 'web']
        );

        $admin = Role::query()->updateOrCreate(
            ['name' => 'administrator', 'guard_name' => 'web']
        );
        $admin->givePermissionTo(['view_backend', 'edit_settings']);

        $manager = Role::query()->updateOrCreate(
            ['name' => 'manager', 'guard_name' => 'web']
        );
        $manager->givePermissionTo('view_backend');

        $executive = Role::query()->updateOrCreate(
            ['name' => 'executive', 'guard_name' => 'web']
        );
        $executive->givePermissionTo('view_backend');

        Role::query()->updateOrCreate(
            ['name' => 'user', 'guard_name' => 'web']
        );
    }

    /**
     * Create one guard's roles and sync each to its exact permission set.
     *
     * @param  array<string, array<int, string>>  $roles  role name => permission names
     */
    private function createPortalRoles(string $guard, array $roles): void
    {
        foreach ($roles as $name => $permissions) {
            $role = Role::query()->updateOrCreate(
                ['name' => $name, 'guard_name' => $guard]
            );

            $role->syncPermissions($permissions);
        }
    }

    /**
     * Center portal role (guard `center`) — docs/ROLES_AND_PERMISSIONS.md §4.1.
     *
     * One role for the whole panel, same as `trainer`: every center login holds
     * every center permission. Read from the catalogue rather than hand-listed so
     * a permission added there is granted automatically instead of going missing
     * from the only role that exists.
     *
     * @return array<string, array<int, string>>
     */
    private function centerRoles(): array
    {
        return [
            'center' => (new PermissionTableSeeder)->permissions()['center'],
        ];
    }

    /**
     * Trainer portal role (guard `trainer`) — docs/ROLES_AND_PERMISSIONS.md §4.2.
     *
     * One role for the whole panel: every trainer holds every trainer
     * permission. The set is read from the catalogue rather than hand-listed, so
     * a permission added there is granted automatically instead of going missing
     * from the only role that exists.
     *
     * @return array<string, array<int, string>>
     */
    private function trainerRoles(): array
    {
        return [
            'trainer' => (new PermissionTableSeeder)->permissions()['trainer'],
        ];
    }

    /**
     * Ensure every permission exists before any role tries to hold it.
     *
     * Delegates to PermissionTableSeeder, which owns the guard-keyed catalogue
     * for all three panels — App\Models\Permission::defaultPermissions() only
     * ever covered the `web` guard.
     */
    public function CreateDefaultPermissions()
    {
        $this->call(PermissionTableSeeder::class);

        Artisan::call('auth:permissions', [
            'name' => 'comments',
        ]);
        if (! app()->runningUnitTests()) {
            $this->command->info('_Comments_ Permissions Created.');
        }
    }
}
