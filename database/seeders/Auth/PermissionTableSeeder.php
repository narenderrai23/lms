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

        foreach ($this->permissions() as $guard => $names) {
            foreach ($names as $name) {
                Permission::query()->firstOrCreate([
                    'name'       => $name,
                    'guard_name' => $guard,
                ]);
            }
        }

        if (! app()->runningUnitTests()) {
            $this->command->info('All Permissions Created.');
        }
    }

    /**
     * All permissions of the application, keyed by the guard they belong to.
     *
     * Spatie keys permissions on (name, guard_name), so the same plain name may
     * appear under more than one guard and the three sets stay independent —
     * `view_students` on `center` grants nothing on `web`. See
     * docs/ROLES_AND_PERMISSIONS.md §2.3 for why plain names were chosen over
     * per-panel prefixes.
     *
     * @return array<string, array<int, string>>
     */
    public function permissions(): array
    {
        return [
            // ── Admin panel ────────────────────────────────────────────────
            'web' => [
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
            ],

            // ── Center portal ──────────────────────────────────────────────
            'center' => [
                'view_dashboard',
                'view_students',
                'add_students',
                'edit_students',
                'delete_students',
                'view_enrollments',
                'add_enrollments',
                'edit_enrollments',
                'delete_enrollments',
                'view_batches',
                'add_batches',
                'edit_batches',
                'view_trainers',
                'assign_trainers',
                'view_reports',
                'view_devices',
                'manage_devices',
                'edit_center_profile',
                'manage_center_staff',
            ],

            // ── Trainer portal ─────────────────────────────────────────────
            'trainer' => [
                'view_dashboard',
                'view_centers',
                'view_students',
                'login_as_students',
                'view_journey',
                'view_classes',
                'add_classes',
                'edit_classes',
                'delete_classes',
                'mark_attendance',
                'view_student_attendance',
                'view_certificates',
                'issue_certificates',
                'revoke_certificates',
                'view_retakes',
                'grant_retakes',
                'revoke_retakes',
                'view_module_unlocks',
                'toggle_module_unlocks',
                'view_devices',
                'manage_devices',
            ],
        ];
    }
}
