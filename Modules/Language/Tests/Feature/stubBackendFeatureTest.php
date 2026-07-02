<?php

namespace Modules\Language\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Builders\UserBuilder;
use Tests\TestCase;

class LanguageBackendTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = UserBuilder::make()->asAdmin()->create();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_view_language_index(): void
    {
        $response = $this->get('/admin/languages');

        $response->assertStatus(200);
        $response->assertSee('Languages');
    }

    public function test_admin_can_create_language(): void
    {
        $data = [
            'name' => 'Test Language',
            'description' => 'Test description',
            'status' => 1,
        ];

        $response = $this->post('/admin/languages', $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('languages', ['name' => 'Test Language']);
    }

    public function test_admin_can_view_language(): void
    {
        $language = \Modules\Language\Models\Language::factory()->create();

        $response = $this->get("/admin/languages/{$language->id}");

        $response->assertStatus(200);
        $response->assertSee($language->name);
    }

    public function test_admin_can_edit_language(): void
    {
        $language = \Modules\Language\Models\Language::factory()->create();

        $response = $this->get("/admin/languages/{$language->id}/edit");

        $response->assertStatus(200);
        $response->assertSee($language->name);
    }

    public function test_admin_can_update_language(): void
    {
        $language = \Modules\Language\Models\Language::factory()->create();

        $data = [
            'name' => 'Updated Language',
            'description' => 'Updated description',
            'status' => 1,
        ];

        $response = $this->put("/admin/languages/{$language->id}", $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('languages', ['name' => 'Updated Language']);
    }

    public function test_admin_can_delete_language(): void
    {
        $language = \Modules\Language\Models\Language::factory()->create();

        $response = $this->delete("/admin/languages/{$language->id}");

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertSoftDeleted('languages', ['id' => $language->id]);
    }

    public function test_admin_can_restore_language(): void
    {
        $language = \Modules\Language\Models\Language::factory()->create();
        $language->delete();

        $response = $this->patch("/admin/languages/{$language->id}/restore");

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('languages', [
            'id' => $language->id,
            'deleted_at' => null,
        ]);
    }
}
