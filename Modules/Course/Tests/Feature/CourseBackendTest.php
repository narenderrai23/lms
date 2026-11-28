<?php

namespace Modules\Course\Tests\Feature;

use App\Models\User;
use Database\Seeders\AuthTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Course\Models\Course;
use Tests\TestCase;

class CourseBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed only roles/permissions and the super-admin user (id = 1).
        // The full DatabaseSeeder pulls in module seeders that run MySQL-only
        // raw SQL (SET FOREIGN_KEY_CHECKS), which breaks the in-memory SQLite
        // test database — AuthTableSeeder is all the controller needs.
        $this->seed(AuthTableSeeder::class);

        $this->actingAs(User::whereId(1)->first());
    }

    public function test_admin_can_update_course(): void
    {
        $course = Course::factory()->create([
            'title' => 'Original Title',
            'slug' => 'original-title',
        ]);

        $response = $this->put("/admin/courses/{$course->id}", [
            'title' => 'Updated Course',
            'description' => 'Updated description',
            'status' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect("/admin/courses/{$course->id}");

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => 'Updated Course',
            'description' => 'Updated description',
        ]);
    }

    public function test_update_auto_generates_slug_from_title_when_blank(): void
    {
        $course = Course::factory()->create(['slug' => 'old-slug']);

        $this->put("/admin/courses/{$course->id}", [
            'title' => 'My Brand New Title',
            'status' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'slug' => 'my-brand-new-title',
        ]);
    }

    public function test_update_requires_a_title(): void
    {
        $course = Course::factory()->create(['title' => 'Keep Me']);

        $response = $this->put("/admin/courses/{$course->id}", [
            'title' => '',
            'status' => 1,
        ]);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => 'Keep Me',
        ]);
    }

    public function test_update_can_remove_the_cover_image(): void
    {
        $course = Course::factory()->create([
            'cover_image' => 'http://localhost/some/cover.jpg',
        ]);

        $this->put("/admin/courses/{$course->id}", [
            'title' => $course->title,
            'status' => 1,
            'image_remove' => 'image_remove',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'cover_image' => null,
        ]);
    }

    public function test_update_replaces_the_cover_image_with_a_fresh_upload(): void
    {
        Storage::fake('media');

        // Start with a course that already has a cover image attached.
        $course = Course::factory()->create();
        $original = $course->addMedia(UploadedFile::fake()->image('old.jpg'))
            ->toMediaCollection('courses');

        $newFile = UploadedFile::fake()->image('new.jpg');

        $this->put("/admin/courses/{$course->id}", [
            'title' => $course->title,
            'status' => 1,
            'cover_image' => $newFile,
        ])->assertSessionHasNoErrors();

        $course->refresh();

        // The old media record is gone and exactly one new one remains.
        $this->assertDatabaseMissing('media', ['id' => $original->id]);
        $this->assertCount(1, $course->getMedia('courses'));

        // The cover_image column mirrors the freshly stored media URL, and the
        // file physically lives on the (faked) media disk. The stored filename
        // is hashed by HasHashedMediaTrait, so we don't assert on its name.
        $media = $course->getMedia('courses')->first();
        $this->assertSame($media->getUrl(), $course->cover_image);
        Storage::disk('media')->assertExists($media->id.'/'.$media->file_name);
    }

    public function test_update_adds_a_cover_image_when_none_exists(): void
    {
        Storage::fake('media');

        $course = Course::factory()->create(['cover_image' => null]);

        $this->put("/admin/courses/{$course->id}", [
            'title' => $course->title,
            'status' => 1,
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertSessionHasNoErrors();

        $course->refresh();

        $this->assertCount(1, $course->getMedia('courses'));
        $this->assertNotNull($course->cover_image);
    }
}
