<?php

namespace Tests\Feature\Backend;

use App\Models\User;
use Database\Seeders\Auth\PermissionRoleTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Modules\Course\Models\ModuleCompletion;
use Modules\Student\Models\Student;
use Tests\TestCase;

/**
 * Admin backend "Module Unlocks" screen — the all-centers counterpart of the
 * trainer portal's per-student module unlock feature.
 */
class ModuleUnlocksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionRoleTableSeeder::class);
    }

    /** An admin web user granted the given permissions. */
    private function admin(array $permissions = ['view_backend', 'view_courses', 'edit_courses']): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    /** A student enrolled in a 2-module course. Module 1 is first (unlocked); module 2 is gated behind it. */
    private function scenario(): array
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $m1 = CourseModule::create(['course_id' => $course->id, 'title' => 'Module 1', 'position' => 1]);
        $m2 = CourseModule::create(['course_id' => $course->id, 'title' => 'Module 2', 'position' => 2]);

        $enrollment = CourseEnrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'started_at' => now(),
            'status' => 1,
        ]);

        return compact('student', 'course', 'm1', 'm2', 'enrollment');
    }

    public function test_index_lists_the_enrollment(): void
    {
        ['enrollment' => $e, 'student' => $s] = $this->scenario();

        $this->actingAs($this->admin(), 'web')
            ->get(route('backend.module-unlocks.index'))
            ->assertOk()
            ->assertSee($s->name)
            ->assertSee(route('backend.module-unlocks.show', $e->id));
    }

    public function test_show_page_loads(): void
    {
        ['enrollment' => $e, 'student' => $s] = $this->scenario();

        // The module list itself is fetched client-side from index_data(), so
        // the initial page only needs the scaffold + enrollment header.
        $this->actingAs($this->admin(), 'web')
            ->get(route('backend.module-unlocks.show', $e->id))
            ->assertOk()
            ->assertSee($s->name)
            ->assertSee(route('backend.module-unlocks.index_data', $e->id));
    }

    public function test_index_data_reflects_sequential_lock_state(): void
    {
        ['enrollment' => $e] = $this->scenario();

        // Module 1 (first) is unlocked; module 2 is locked until module 1 completes.
        $this->actingAs($this->admin(), 'web')
            ->get(route('backend.module-unlocks.index_data', $e->id))
            ->assertOk()
            ->assertSee('Module 1')
            ->assertSee('Module 2')
            ->assertSee('Unlocked')
            ->assertSee('Locked');
    }

    public function test_toggle_unlock_persists_the_manual_override(): void
    {
        ['enrollment' => $e, 'm2' => $m2] = $this->scenario();

        $this->assertFalse($e->isModuleUnlocked($m2), 'Module 2 should start locked');

        $this->actingAs($this->admin(), 'web')
            ->post(route('backend.module-unlocks.toggle', $e->id), [
                'course_module_id' => $m2->id,
                'unlock' => '1',
            ])
            ->assertOk()
            ->assertJson(['manually_unlocked' => true, 'unlocked' => true]);

        $this->assertDatabaseHas('module_completions', [
            'course_enrollment_id' => $e->id,
            'course_module_id' => $m2->id,
            'manually_unlocked' => 1,
            'unlocked_by' => null, // admin-initiated (trainers FK stays null)
        ]);

        $completion = ModuleCompletion::where('course_enrollment_id', $e->id)
            ->where('course_module_id', $m2->id)->first();
        $this->assertNotNull($completion->unlocked_at);

        // The gate should now let the student reach module 2 out of sequence.
        $this->assertTrue($e->fresh()->isModuleUnlocked($m2));
    }

    public function test_toggle_lock_clears_the_manual_override(): void
    {
        ['enrollment' => $e, 'm2' => $m2] = $this->scenario();

        ModuleCompletion::create([
            'course_enrollment_id' => $e->id,
            'course_module_id' => $m2->id,
            'manually_unlocked' => true,
            'unlocked_at' => now(),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->post(route('backend.module-unlocks.toggle', $e->id), [
                'course_module_id' => $m2->id,
                'unlock' => '0',
            ])
            ->assertOk()
            ->assertJson(['manually_unlocked' => false, 'unlocked' => false]);

        $this->assertDatabaseHas('module_completions', [
            'course_enrollment_id' => $e->id,
            'course_module_id' => $m2->id,
            'manually_unlocked' => 0,
        ]);
        $this->assertFalse($e->fresh()->isModuleUnlocked($m2));
    }

    public function test_toggle_requires_edit_courses_permission(): void
    {
        ['enrollment' => $e, 'm2' => $m2] = $this->scenario();

        // A view-only admin (no edit_courses) may not mutate unlock state.
        $viewer = $this->admin(['view_backend', 'view_courses']);

        $this->actingAs($viewer, 'web')
            ->post(route('backend.module-unlocks.toggle', $e->id), [
                'course_module_id' => $m2->id,
                'unlock' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('module_completions', [
            'course_enrollment_id' => $e->id,
            'course_module_id' => $m2->id,
        ]);
    }
}
