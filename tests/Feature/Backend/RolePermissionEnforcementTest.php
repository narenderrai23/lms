<?php

namespace Tests\Feature\Backend;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end checks that the role/permission layer actually gates access:
 * the view_backend gate on the /admin group, the Authorizable trait's
 * {action}_{module} checks per route, permission flow through roles
 * (including the roles CRUD endpoints), and cache invalidation when a
 * role's permissions change while a member is logged in.
 */
class RolePermissionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /** Seeded user #1 — super admin (Gate::before bypass). */
    protected function superAdmin(): User
    {
        return User::findOrFail(1);
    }

    /** Seeded user #3 — manager role: view_backend only. */
    protected function manager(): User
    {
        return User::findOrFail(3);
    }

    /** Seeded user #5 — user role: no permissions at all. */
    protected function plainUser(): User
    {
        return User::findOrFail(5);
    }

    public function test_user_without_view_backend_is_denied_every_admin_page(): void
    {
        $this->actingAs($this->plainUser());

        // /admin itself is an unconditional redirect to /admin/dashboard, and
        // the dashboard is open to any signed-in web account (auth:web only,
        // routes/web.php). Everything behind it needs view_backend.
        $this->get('/admin/dashboard')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(403);
        $this->get('/admin/roles')->assertStatus(403);
    }

    public function test_view_backend_alone_grants_dashboard_but_no_modules(): void
    {
        $this->actingAs($this->manager());

        $this->get('/admin/dashboard')->assertStatus(200);

        // The Authorizable trait requires view_users / view_roles here.
        $this->get('/admin/users')->assertStatus(403);
        $this->get('/admin/roles')->assertStatus(403);
    }

    public function test_view_permission_allows_index_but_not_create_or_delete(): void
    {
        $manager = $this->manager();
        $manager->givePermissionTo('view_users');
        $manager->clearPermissionCache();

        $this->actingAs($manager);

        $this->get('/admin/users')->assertStatus(200);

        // Still missing add_users / delete_users.
        $this->get('/admin/users/create')->assertStatus(403);
        $this->post('/admin/users', [])->assertStatus(403);
        $this->delete('/admin/users/5')->assertStatus(403);
    }

    public function test_super_admin_bypasses_all_permission_checks(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get('/admin/users')->assertStatus(200);
        $this->get('/admin/users/create')->assertStatus(200);
        $this->get('/admin/roles')->assertStatus(200);
    }

    public function test_role_created_through_backend_grants_access_to_its_members(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/roles', [
            'name'        => 'support',
            'guard_name'  => 'web',
            'permissions' => ['view_backend', 'view_users'],
        ])->assertStatus(302);

        $role = Role::where('name', 'support')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            ['view_backend', 'view_users'],
            $role->permissions->pluck('name')->all()
        );

        $member = User::factory()->create();
        $member->assignRole('support');

        $this->actingAs($member);
        $this->get('/admin/dashboard')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(200);
        $this->get('/admin/roles')->assertStatus(403);
    }

    public function test_updating_a_role_propagates_to_logged_in_members(): void
    {
        // A role with minimal access, and a member whose permission cache is
        // warm (they have already browsed the backend).
        $this->actingAs($this->superAdmin());
        $this->post('/admin/roles', [
            'name'        => 'helpdesk',
            'guard_name'  => 'web',
            'permissions' => ['view_backend'],
        ]);

        $role = Role::where('name', 'helpdesk')->firstOrFail();

        $member = User::factory()->create();
        $member->assignRole('helpdesk');

        $this->actingAs($member);
        $this->get('/admin/dashboard')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(403);

        // Admin widens the role; the controller bumps the permission cache
        // timestamp so members pick the change up on their next request.
        $this->actingAs($this->superAdmin());
        $this->put("/admin/roles/{$role->id}", [
            'name'        => 'helpdesk',
            'guard_name'  => 'web',
            'permissions' => ['view_backend', 'view_users'],
        ])->assertStatus(302);

        $this->actingAs($member->fresh());
        $this->get('/admin/users')->assertStatus(200);
    }

    public function test_revoking_a_permission_denies_access_again(): void
    {
        $manager = $this->manager();
        $manager->givePermissionTo('view_users');
        $manager->clearPermissionCache();

        $this->actingAs($manager);
        $this->get('/admin/users')->assertStatus(200);

        $manager->revokePermissionTo('view_users');
        $manager->clearPermissionCache();

        $this->actingAs($manager->fresh());
        $this->get('/admin/users')->assertStatus(403);
    }
}
