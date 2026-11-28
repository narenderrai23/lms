<?php

namespace Database\Seeders\Auth;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Modules\Center\Models\Center;
use Modules\Trainer\Models\Trainer;
use Spatie\Permission\PermissionRegistrar;

/**
 * Give every Center and Trainer their panel's role if they hold none.
 *
 * The portal routes are gated by permissions, so an account with no role cannot
 * open its own dashboard. Two things make this necessary rather than incidental:
 *
 *  - the role seeders run before the Center / Trainer seeders, so accounts
 *    created there would otherwise finish a fresh install with no role at all;
 *  - accounts imported or created outside the admin form never pass through
 *    SyncsPanelRoles, which is the only other place a default is applied.
 *
 * Idempotent, and only ever *adds* — an account that already holds a role keeps
 * whatever an operator chose. Runs last in DatabaseSeeder for that reason.
 */
class PortalRoleAssignmentSeeder extends Seeder
{
    /** Guard => the role an account on it gets when it has none. */
    private const DEFAULTS = [
        'center'  => ['model' => Center::class,  'role' => 'center'],
        'trainer' => ['model' => Trainer::class, 'role' => 'trainer'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::DEFAULTS as $guard => $panel) {
            $assigned = $this->assign($panel['model'], $panel['role'], $guard);

            if (! app()->runningUnitTests()) {
                $this->command->info("{$assigned} {$guard} account(s) given the '{$panel['role']}' role.");
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  class-string  $model
     */
    private function assign(string $model, string $role, string $guard): int
    {
        // Nothing to assign if the seeder that creates the role has not run, or
        // the module is disabled — say so rather than throwing RoleDoesNotExist.
        if (! class_exists($model) || ! Role::query()->where(['name' => $role, 'guard_name' => $guard])->exists()) {
            return 0;
        }

        $assigned = 0;

        // Iterate every record and test inside the loop: filtering on
        // doesntHave('roles') while assigning changes the result set mid-chunk,
        // which makes chunkById skip rows.
        //
        // roles is eager loaded: assignRole() reads $record->roles, and outside
        // production lazy loading throws (Model::shouldBeStrict).
        $model::query()->withoutGlobalScopes()->with('roles')->chunkById(200, function ($records) use ($role, &$assigned) {
            foreach ($records as $record) {
                if ($record->roles->isNotEmpty()) {
                    continue;
                }

                $record->assignRole($role);
                $assigned++;
            }
        });

        return $assigned;
    }
}
