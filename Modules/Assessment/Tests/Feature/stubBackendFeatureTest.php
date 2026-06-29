<?php

namespace Modules\Assessment\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Builders\UserBuilder;
use Tests\TestCase;

class AssessmentBackendTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = UserBuilder::make()->asAdmin()->create();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_view_assessment_index(): void
    {
        $response = $this->get('/admin/assessments');

        $response->assertStatus(200);
        $response->assertSee('Assessments');
    }

    public function test_admin_can_create_assessment(): void
    {
        $data = [
            'name' => 'Test Assessment',
            'description' => 'Test description',
            'status' => 1,
        ];

        $response = $this->post('/admin/assessments', $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('assessments', ['name' => 'Test Assessment']);
    }

    public function test_admin_can_view_assessment(): void
    {
        $assessment = \Modules\Assessment\Models\Assessment::factory()->create();

        $response = $this->get("/admin/assessments/{$assessment->id}");

        $response->assertStatus(200);
        $response->assertSee($assessment->name);
    }

    public function test_admin_can_edit_assessment(): void
    {
        $assessment = \Modules\Assessment\Models\Assessment::factory()->create();

        $response = $this->get("/admin/assessments/{$assessment->id}/edit");

        $response->assertStatus(200);
        $response->assertSee($assessment->name);
    }

    public function test_admin_can_update_assessment(): void
    {
        $assessment = \Modules\Assessment\Models\Assessment::factory()->create();

        $data = [
            'name' => 'Updated Assessment',
            'description' => 'Updated description',
            'status' => 1,
        ];

        $response = $this->put("/admin/assessments/{$assessment->id}", $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('assessments', ['name' => 'Updated Assessment']);
    }

    public function test_admin_can_delete_assessment(): void
    {
        $assessment = \Modules\Assessment\Models\Assessment::factory()->create();

        $response = $this->delete("/admin/assessments/{$assessment->id}");

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertSoftDeleted('assessments', ['id' => $assessment->id]);
    }

    public function test_admin_can_restore_assessment(): void
    {
        $assessment = \Modules\Assessment\Models\Assessment::factory()->create();
        $assessment->delete();

        $response = $this->patch("/admin/assessments/{$assessment->id}/restore");

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'deleted_at' => null,
        ]);
    }
}
