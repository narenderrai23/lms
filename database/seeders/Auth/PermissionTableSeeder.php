<?php

namespace Database\Seeders\Auth;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Class PermissionTableSeeder.
 *
 * Self-contained permissions seeder. The full permission list is defined
 * inline instead of relying on App\Models\Permission::defaultPermissions().
 *
 * Run command:
 * php artisan db:seed --class="Database\\Seeders\\Auth\\PermissionTableSeeder"
 */
class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seed.
     *
     * @return void
     */
    public function run()
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions() as $permission) {
            Permission::query()->firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }

        if (! app()->runningUnitTests()) {
            $this->command->info('All Permissions Created.');
        }
    }

    /**
     * All Permissions of the Application.
     *
     * @return array<int, string>
     */
    public function permissions()
    {
        return [
            'view_backend',
            'edit_settings',
            'view_logs',

            'generate_magic_link',

            'view_users',
            'add_users',
            'edit_users',
            'edit_users_permissions',
            'delete_users',
            'restore_users',
            'block_users',

            'view_roles',
            'add_roles',
            'edit_roles',
            'delete_roles',
            'restore_roles',

            'view_backups',
            'add_backups',
            'create_backups',
            'download_backups',
            'delete_backups',

            'view_students',
            'add_students',
            'edit_students',
            'delete_students',
            'restore_students',

            'view_courses',
            'add_courses',
            'create_courses',
            'edit_courses',
            'delete_courses',
            'restore_courses',

            'view_languages',
            'add_languages',
            'edit_languages',
            'delete_languages',
            'restore_languages',

            'view_enrollments',
            'add_enrollments',
            'edit_enrollments',
            'delete_enrollments',

            'view_email_templates',
            'add_email_templates',
            'edit_email_templates',
            'delete_email_templates',
            'restore_email_templates',

            'view_comments',
            'add_comments',
            'edit_comments',
            'delete_comments',
            'restore_comments',
        ];
    }
}
