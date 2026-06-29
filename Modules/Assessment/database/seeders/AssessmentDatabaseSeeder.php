<?php

namespace Modules\Assessment\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Assessment\Models\Assessment;

class AssessmentDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Disable foreign key checks!
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        /*
         * Assessments Seed
         * ------------------
         */

        // Clean slate: wipe all assessment data so re-seeding never accumulates.
        foreach ([
            'assessment_attempt_answers',
            'assessment_attempts',
            'assessment_retake_grants',
            'assessment_questions',
            'module_assessments',
            'assessments',
        ] as $table) {
            DB::table($table)->truncate();
        }
        echo " Truncate: assessment tables \n";

        Assessment::factory()->count(20)->create();
        echo " Insert: assessments \n\n";

        // Enable foreign key checks!
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // Build the real Assessment Tests: one per course module, then top each
        // up to a 50-question bank. Order matters — the top-up needs the module
        // assessments to exist first.
        $this->call([
            ModuleAssessmentsSeeder::class,
            FiftyQuestionsPerModuleSeeder::class,
        ]);
    }
}
