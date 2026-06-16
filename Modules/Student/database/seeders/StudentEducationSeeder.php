<?php

namespace Modules\Student\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Student\Models\Student;

class StudentEducationSeeder extends Seeder
{
    /**
     * Backfill education details (schooling + higher qualification) on existing
     * students. Runs after StudentDatabaseSeeder so the student rows exist.
     *
     * Idempotent: only fills students that don't already have a higher
     * qualification, so re-seeding won't overwrite manually edited records.
     *
     * Run command:
     * php artisan db:seed --class="Modules\\Student\\database\\seeders\\StudentEducationSeeder"
     */
    public function run(): void
    {
        // A small pool of realistic education profiles, cycled across students.
        $profiles = [
            [
                'school_qualification'   => '12th',
                'school_board'           => 'CBSE',
                'school_year_of_passing' => 2017,
                'school_grade'           => '82%',
                'qualification'          => 'Graduate',
                'specialization'         => 'B.Sc. Biotechnology',
                'institution'            => 'St. Xavier\'s College',
                'board_university'       => 'University of Mumbai',
                'year_of_passing'        => 2020,
                'grade'                  => '7.8 CGPA',
            ],
            [
                'school_qualification'   => '12th',
                'school_board'           => 'Maharashtra State Board',
                'school_year_of_passing' => 2016,
                'school_grade'           => '76%',
                'qualification'          => 'Post Graduate',
                'specialization'         => 'M.Sc. Microbiology',
                'institution'            => 'Fergusson College',
                'board_university'       => 'Savitribai Phule Pune University',
                'year_of_passing'        => 2021,
                'grade'                  => 'First Class',
            ],
            [
                'school_qualification'   => '12th',
                'school_board'           => 'ICSE',
                'school_year_of_passing' => 2018,
                'school_grade'           => '88%',
                'qualification'          => 'Diploma',
                'specialization'         => 'Diploma in Cosmetology',
                'institution'            => 'VLCC Institute',
                'board_university'       => 'NSDC',
                'year_of_passing'        => 2020,
                'grade'                  => 'A Grade',
            ],
            [
                'school_qualification'   => '10th',
                'school_board'           => 'CBSE',
                'school_year_of_passing' => 2015,
                'school_grade'           => '79%',
                'qualification'          => 'ITI',
                'specialization'         => 'Electrician',
                'institution'            => 'Government ITI',
                'board_university'       => 'NCVT',
                'year_of_passing'        => 2018,
                'grade'                  => '72%',
            ],
        ];

        $students = Student::query()
            ->whereNull('qualification')
            ->orderBy('id')
            ->get();

        if ($students->isEmpty()) {
            if (! app()->runningUnitTests()) {
                $this->command?->info('  ✓ Student education: nothing to backfill.');
            }

            return;
        }

        $count = 0;

        foreach ($students as $i => $student) {
            $student->forceFill($profiles[$i % count($profiles)])->save();
            $count++;
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ Student education details seeded ({$count} records).");
        }
    }
}
