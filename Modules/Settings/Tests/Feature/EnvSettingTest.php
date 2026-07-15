<?php

namespace Modules\Settings\Tests\Feature;

use App\Models\User;
use App\Support\DebugMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Settings\Models\Setting;
use Tests\TestCase;

class EnvSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function superAdmin(): User
    {
        return User::whereId(1)->first();
    }

    /**
     * A non-super-admin with edit_settings can reach the rest of Settings but
     * must not reach the debug switch — that is the whole point of the gate.
     */
    protected function settingsAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('administrator');

        return $user;
    }

    public function test_super_admin_can_view_env_settings(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/admin/settings/env');

        $response->assertStatus(200);
        $response->assertSee('Debug Mode');
    }

    public function test_admin_with_edit_settings_cannot_view_env_settings(): void
    {
        $admin = $this->settingsAdmin();

        // Sanity: this role *can* reach the general settings page...
        $this->actingAs($admin)->get('/admin/settings')->assertStatus(200);

        // ...but not the debug switch.
        $this->actingAs($admin)->get('/admin/settings/env')->assertForbidden();
    }

    public function test_admin_with_edit_settings_cannot_update_env_settings(): void
    {
        $this->actingAs($this->settingsAdmin())
            ->put(route('backend.settings.env.update'), ['app_debug' => '1'])
            ->assertForbidden();

        $this->assertFalse(Setting::has(DebugMode::KEY));
    }

    public function test_guest_cannot_view_env_settings(): void
    {
        $this->get('/admin/settings/env')->assertRedirect();
    }

    public function test_super_admin_can_disable_debug_mode(): void
    {
        config(['app.debug' => true]);

        $response = $this->actingAs($this->superAdmin())
            ->put(route('backend.settings.env.update'), ['app_debug' => '0']);

        $response->assertRedirect();

        $this->assertFalse(DebugMode::override());
        $this->assertFalse(DebugMode::enabled());
    }

    public function test_super_admin_can_enable_debug_mode(): void
    {
        config(['app.debug' => false]);

        $response = $this->actingAs($this->superAdmin())
            ->put(route('backend.settings.env.update'), ['app_debug' => '1']);

        $response->assertRedirect();

        $this->assertTrue(DebugMode::override());
        $this->assertTrue(DebugMode::enabled());
    }

    public function test_override_wins_over_env_default(): void
    {
        // .env says debug is on; the admin turns it off.
        config(['app.debug' => true]);
        DebugMode::set(false);

        // A fresh boot re-reads config from .env, then applies the override.
        config(['app.debug' => true]);
        DebugMode::apply();

        $this->assertFalse(config('app.debug'));
    }

    public function test_apply_is_a_noop_without_an_override(): void
    {
        config(['app.debug' => true]);
        DebugMode::apply();

        $this->assertTrue(config('app.debug'));
    }

    public function test_reset_to_env_default_clears_the_override(): void
    {
        DebugMode::set(false);
        $this->assertFalse(DebugMode::override());

        $response = $this->actingAs($this->superAdmin())
            ->put(route('backend.settings.env.update'), [
                'app_debug' => '0',
                'use_env_default' => '1',
            ]);

        $response->assertRedirect();

        $this->assertNull(DebugMode::override());
        $this->assertFalse(Setting::has(DebugMode::KEY));
    }

    /**
     * Regression: Setting::remove() deletes via the query builder, which skips
     * model events — so the settings cache has to be flushed explicitly or a
     * cleared override keeps reading back from cache.
     */
    public function test_clearing_an_override_is_not_served_from_stale_cache(): void
    {
        DebugMode::set(true);
        $this->assertTrue(DebugMode::override());

        DebugMode::clearOverride();

        $this->assertNull(DebugMode::override());
    }

    public function test_debug_override_survives_a_reset_and_reset_again(): void
    {
        DebugMode::set(true);
        DebugMode::clearOverride();
        DebugMode::set(false);

        $this->assertFalse(DebugMode::override());
        $this->assertSame(1, Setting::where('name', DebugMode::KEY)->count());
    }
}
