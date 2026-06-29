<?php

namespace Modules\Assessment\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\CourseModule;

class ModuleAssessmentsSeeder extends Seeder
{
    /**
     * Run command:
     * php artisan db:seed --class="Modules\\Assessment\\database\\seeders\\ModuleAssessmentsSeeder"
     *
     * Creates one Assessment Test per course module (course_module_id is unique,
     * so a module has at most one). Idempotent — an existing assessment for a
     * module is left untouched. Pair with FiftyQuestionsPerModuleSeeder to
     * populate each with a 50-question bank.
     */
    public function run(): void
    {
        $modules = CourseModule::get(['id', 'course_id', 'title']);
        $created = 0;

        foreach ($modules as $module) {
            $assessment = ModuleAssessment::firstOrCreate(
                ['course_module_id' => $module->id],
                [
                    'course_id'          => $module->course_id,
                    'title'              => 'Assessment Test — '.$module->title,
                    'instructions'       => 'Answer all questions. One mark each; no negative marking.',
                    'pass_percentage'    => 70,
                    'time_limit_minutes' => 30,
                    'question_count'     => 20,
                    'shuffle_questions'  => true,
                    'shuffle_options'    => true,
                    'is_published'       => true,
                ]
            );

            if ($assessment->wasRecentlyCreated) {
                $created++;
            }
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info(sprintf(
                '  ✓ Module assessments ready: %d created, %d already existed (%d modules total).',
                $created,
                $modules->count() - $created,
                $modules->count()
            ));
        }
    }
}
