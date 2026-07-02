<?php

namespace Modules\Language\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Language\Models\Language;

class LanguageModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_has_correct_table_name(): void
    {
        $language = new Language();

        $this->assertEquals('languages', $language->getTable());
    }

    public function test_language_has_correct_casts(): void
    {
        $language = new Language();
        $casts = $language->getCasts();

        $this->assertArrayHasKey('created_at', $casts);
        $this->assertArrayHasKey('updated_at', $casts);
        $this->assertArrayHasKey('deleted_at', $casts);
    }

    public function test_language_uses_soft_deletes(): void
    {
        $language = Language::factory()->create();
        $language->delete();

        $this->assertSoftDeleted('languages', ['id' => $language->id]);
    }

    public function test_language_factory_creates_valid_data(): void
    {
        $language = Language::factory()->create();

        $this->assertNotEmpty($language->name);
        $this->assertDatabaseHas('languages', [
            'id' => $language->id,
            'name' => $language->name,
        ]);
    }
}
