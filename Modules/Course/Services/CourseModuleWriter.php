<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\DB;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;

/**
 * Domain logic for creating / updating / deleting course modules, shared by the
 * backend CourseModulesController and the Livewire modules manager.
 *
 * Expected $data keys: title, summary, kind, requires_trainer_approval (bool).
 */
class CourseModuleWriter
{
    /**
     * Create a module under the given course (appended to the end).
     */
    public function create(Course $course, array $data): CourseModule
    {
        return DB::transaction(function () use ($course, $data) {
            $nextPosition = (int) $course->modules()->max('position') + 1;

            return $course->modules()->create([
                'title'                     => $data['title'],
                'summary'                   => $data['summary'] ?? null,
                'position'                  => $nextPosition,
                'kind'                      => $data['kind'],
                'requires_trainer_approval' => (bool) ($data['requires_trainer_approval'] ?? false),
            ]);
        });
    }

    /**
     * Update an existing module's editable fields.
     */
    public function update(CourseModule $module, array $data): CourseModule
    {
        $module->update([
            'title'                     => $data['title'],
            'summary'                   => $data['summary'] ?? null,
            'kind'                      => $data['kind'],
            'requires_trainer_approval' => (bool) ($data['requires_trainer_approval'] ?? false),
        ]);

        return $module;
    }

    /**
     * Soft-delete a module and its contents (cascade via soft deletes).
     */
    public function delete(CourseModule $module): void
    {
        DB::transaction(function () use ($module) {
            $module->contents()->delete();
            $module->delete();
        });
    }
}
