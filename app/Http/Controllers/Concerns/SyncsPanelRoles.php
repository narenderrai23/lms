<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Applies the admin role picker to a portal account (Center / Trainer).
 *
 * Roles are guard-scoped, so the posted names are filtered to the target
 * guard's own roles before syncing — a tampered payload naming a `web` role
 * would otherwise make syncRoles() throw GuardDoesNotMatch.
 */
trait SyncsPanelRoles
{
    /**
     * @param  Model  $model  a model using Spatie's HasRoles
     * @param  string  $guard  the guard whose roles may be assigned
     * @param  string|null  $default  role to fall back to when the account would end up with none
     */
    protected function syncPanelRoles(Request $request, $model, string $guard, ?string $default = null): void
    {
        // The picker is only rendered for admins holding edit_users_permissions,
        // and it posts a hidden marker alongside. Without that marker the form
        // never carried the field, so leave whatever roles the account has —
        // otherwise saving an unrelated edit would silently strip them.
        if ($request->boolean('roles_submitted')) {
            $allowed = Role::query()->where('guard_name', $guard)->pluck('name')->all();

            $model->syncRoles(
                array_values(array_intersect((array) $request->input('roles', []), $allowed))
            );
        }

        // Never leave a portal account role-less: the portal routes are gated by
        // permissions, so an account with no role cannot open its own dashboard.
        if ($default !== null && ! $model->roles()->exists()) {
            $model->assignRole($default);
        }
    }
}
