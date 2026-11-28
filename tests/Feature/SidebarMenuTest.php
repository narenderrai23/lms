<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SidebarMenu;
use Database\Seeders\Auth\PermissionRoleTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Student\Models\Student;
use Tests\TestCase;

class SidebarMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionRoleTableSeeder::class);
    }

    public function test_backup_and_logs_section_is_visible_for_authenticated_admin(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['view_backend', 'view_backups', 'view_logs']);

        $this->actingAs($user, 'web');

        $menu = SidebarMenu::for('web');

        $this->assertNotEmpty($menu);

        $backupAndLogs = collect($menu)->first(fn ($item) => $item['title'] === 'Backup & Logs');

        $this->assertNotNull($backupAndLogs, 'Backup & Logs section should exist');
        $this->assertArrayHasKey('submenu', $backupAndLogs);

        $titles = collect($backupAndLogs['submenu'])->pluck('title')->all();

        $this->assertContains('Backups', $titles);
        $this->assertContains('Log Viewer', $titles);
        $this->assertContains('Redis', $titles);
        $this->assertNotContains('Queue Manager', $titles, 'Queue Manager should be removed');
    }

    public function test_assessment_tests_menu_item_is_visible_for_student(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student, 'student');

        $menu = \Modules\Student\Support\SidebarMenu::for();

        $this->assertNotEmpty($menu);

        $titles = collect($menu)->pluck('title')->all();

        $this->assertContains('Assessment Tests', $titles);
    }
}
