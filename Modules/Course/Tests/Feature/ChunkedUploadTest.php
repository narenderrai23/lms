<?php

namespace Modules\Course\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Exercises the Uppy S3-multipart chunk receiver end to end through the real
 * HTTP kernel (routing + middleware + controller). The uploads themselves only
 * touch the filesystem; the database is the test one, seeded for its users
 * (#1 is the super admin), like the other backend tests.
 */
class ChunkedUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_create_put_parts_and_complete_assembles_the_file(): void
    {
        $admin = User::findOrFail(1);
        $this->actingAs($admin);

        // 1. Create the multipart upload.
        $create = $this->postJson(route('backend.chunk-upload.create'), [
            'filename' => 'lecture.pdf',
            'type'     => 'application/pdf',
        ]);
        $create->assertOk()->assertJsonStructure(['uploadId', 'key']);
        $uploadId = $create->json('uploadId');

        $part1 = str_repeat('A', 1024);
        $part2 = str_repeat('B', 512);

        // 2. signPart returns where to PUT each part (our own endpoint + CSRF).
        $sign = $this->getJson(route('backend.chunk-upload.sign', [$uploadId, 1]));
        $sign->assertOk()->assertJsonPath('method', 'PUT');

        // 3. PUT the two parts as raw bodies.
        $put1 = $this->call('PUT', route('backend.chunk-upload.part', [$uploadId, 1]), [], [], [], [], $part1);
        $this->assertSame(200, $put1->getStatusCode());
        $this->assertNotEmpty($put1->headers->get('ETag'));

        $this->call('PUT', route('backend.chunk-upload.part', [$uploadId, 2]), [], [], [], [], $part2);

        // 4. listParts should report both parts (for resume).
        $list = $this->getJson(route('backend.chunk-upload.list', $uploadId));
        $list->assertOk();
        $this->assertCount(2, $list->json());

        // 5. Complete assembles the parts in order.
        $complete = $this->postJson(route('backend.chunk-upload.complete', $uploadId), [
            'parts' => [
                ['PartNumber' => 1, 'ETag' => 'x'],
                ['PartNumber' => 2, 'ETag' => 'y'],
            ],
        ]);
        $complete->assertOk()->assertJsonPath('token', $uploadId);

        $dir = 'chunk-uploads/'.$admin->id.'/'.$uploadId;
        $this->assertTrue(Storage::disk('local')->exists($dir.'/assembled.bin'));
        $this->assertSame($part1.$part2, Storage::disk('local')->get($dir.'/assembled.bin'));

        // Parts removed after assembly.
        $this->assertFalse(Storage::disk('local')->exists($dir.'/part-1'));

        // Cleanup.
        Storage::disk('local')->deleteDirectory($dir);
    }

    public function test_uploads_are_scoped_to_the_owner(): void
    {
        $admin = User::findOrFail(1);
        $this->actingAs($admin);

        $uploadId = $this->postJson(route('backend.chunk-upload.create'), [
            'filename' => 'a.pdf',
        ])->json('uploadId');

        // A different user id cannot see this upload (404 — dir is per-user).
        // #2 is the seeded administrator: allowed into the backend, but not
        // the owner of this upload.
        $this->actingAs(User::findOrFail(2));
        $this->getJson(route('backend.chunk-upload.list', $uploadId))->assertNotFound();

        Storage::disk('local')->deleteDirectory('chunk-uploads/'.$admin->id.'/'.$uploadId);
    }
}
