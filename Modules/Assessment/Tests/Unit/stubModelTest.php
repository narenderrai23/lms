<?php

namespace Modules\Assessment\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Assessment\Models\Assessment;

class AssessmentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_assessment_has_correct_table_name(): void
    {
        $assessment = new Assessment();

        $this->assertEquals('assessments', $assessment->getTable());
    }

    public function test_assessment_has_correct_casts(): void
    {
        $assessment = new Assessment();
        $casts = $assessment->getCasts();

        $this->assertArrayHasKey('created_at', $casts);
        $this->assertArrayHasKey('updated_at', $casts);
        $this->assertArrayHasKey('deleted_at', $casts);
    }

    public function test_assessment_uses_soft_deletes(): void
    {
        $assessment = Assessment::factory()->create();
        $assessment->delete();

        $this->assertSoftDeleted('assessments', ['id' => $assessment->id]);
    }

    public function test_assessment_factory_creates_valid_data(): void
    {
        $assessment = Assessment::factory()->create();

        $this->assertNotEmpty($assessment->name);
        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'name' => $assessment->name,
        ]);
    }
}
