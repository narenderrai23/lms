<?php

namespace Tests\Feature\Backend;

use App\Models\User;
use Database\Seeders\Auth\PermissionRoleTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Settings\Models\Setting;
use Tests\TestCase;

class SmsSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionRoleTableSeeder::class);
    }

    private function admin(array $permissions = ['view_backend', 'edit_settings']): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_admin_without_edit_settings_permission_is_forbidden(): void
    {
        $user = $this->admin(['view_backend']);

        $this->actingAs($user)
            ->get(route('backend.sms-settings.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_sms_settings_page(): void
    {
        $user = $this->admin();

        $this->actingAs($user)
            ->get(route('backend.sms-settings.index'))
            ->assertOk()
            ->assertSee('SMS API Manager');
    }

    public function test_admin_can_save_sms_settings(): void
    {
        $user = $this->admin();

        $this->actingAs($user)
            ->post(route('backend.sms-settings.store'), [
                'sms_url'      => 'https://gateway.example.com/api/sendsms',
                'sms_username' => 'demo-user',
                'sms_password' => 'secret',
                'sms_sender'   => 'VIBES',
                'sms_accusage' => '1',

                'interakt_api_key'              => 'interakt-key',
                'interakt_login_otp_template'   => 'login_otp',
                'interakt_default_country_code' => '91',
            ])
            ->assertRedirect(route('backend.sms-settings.index'));

        $this->assertSame('https://gateway.example.com/api/sendsms', Setting::get('sms.url'));
        $this->assertSame('VIBES', Setting::get('sms.sender'));
        $this->assertSame('interakt-key', Setting::get('interakt.api_key'));
        $this->assertSame('login_otp', Setting::get('interakt.login_otp_template'));
    }

    public function test_admin_can_send_test_sms(): void
    {
        Http::fake([
            '*' => Http::response('OK', 200),
        ]);

        Setting::set('sms.url', 'https://gateway.example.com/api/sendsms');

        $user = $this->admin();

        $this->actingAs($user)
            ->post(route('backend.sms-settings.test-sms'), [
                'test_mobile' => '9000000001',
            ])
            ->assertRedirect();

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'gateway.example.com')
                && $request['mobile'] === '9000000001';
        });
    }

    public function test_admin_can_send_test_whatsapp_with_single_body_value(): void
    {
        Http::fake([
            'api.interakt.ai/*' => Http::response(['result' => true], 200),
        ]);

        Setting::set('interakt.api_key', 'interakt-key');
        Setting::set('interakt.login_otp_template', 'login_otp');
        Setting::set('interakt.default_country_code', '91');

        $user = $this->admin();

        $this->actingAs($user)
            ->post(route('backend.sms-settings.test-whatsapp'), [
                'test_mobile' => '9000000001',
            ])
            ->assertRedirect();

        // Interakt rejects a body-values count that doesn't match the template's
        // approved params — the login OTP template takes exactly one ([code]).
        Http::assertSent(function ($request) {
            return $request['template']['bodyValues'] === ['1234'];
        });
    }
}
