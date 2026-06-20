<?php

namespace Modules\Student\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Student\Models\Student;

class StudentEducationSeeder extends Seeder
{
    /**
     * Backfill the supplementary student data on existing students:
     *   - education columns (schooling + higher qualification) on `students`
     *   - the 1:1 `student_profiles` row (identity, communication, medical)
     *
     * Runs after StudentDatabaseSeeder so the student rows exist. Idempotent:
     * education is only filled where missing and the profile is only created
     * when absent, so re-seeding won't overwrite manually edited records.
     *
     * Note: uploaded documents (student_documents) are real file uploads and
     * are not seeded here — there are no files to point them at.
     *
     * Run command:
     * php artisan db:seed --class="Modules\\Student\\database\\seeders\\StudentEducationSeeder"
     */
    public function run(): void
    {
        $count = 0;

        foreach (Student::query()->orderBy('id')->get() as $i => $student) {
            $bundle = self::BUNDLES[$i % count(self::BUNDLES)];

            // Education columns live on the students table — only fill when the
            // student has no higher qualification yet.
            if (blank($student->qualification)) {
                $student->forceFill($bundle['education'])->save();
            }

            // 1:1 profile — create when absent. Personal email is derived per
            // student so the demo rows don't collide on an obviously-shared value.
            if ($student->profile()->doesntExist()) {
                $student->profile()->create($bundle['profile'] + [
                    'personal_email' => 'personal.'.$student->id.'@example.com',
                ]);
                $count++;
            }
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ Student education & profile details seeded ({$count} profiles).");
        }
    }

    /**
     * Coherent demo bundles (education + matching identity/communication/medical
     * profile), cycled across students.
     */
    private const BUNDLES = [
        [
            'education' => [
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
            'profile' => [
                'aadhaar_number'         => '4321 8765 1098',
                'pan_number'             => 'ABCDE1234F',
                'alternate_mobile'       => '9812345671',
                'permanent_address'      => 'Andheri West, Mumbai, Maharashtra 400053',
                'correspondence_address' => 'Andheri West, Mumbai, Maharashtra 400053',
                'blood_group'            => 'O+',
                'allergies'              => 'None',
                'medical_notes'          => 'No known medical conditions.',
            ],
        ],
        [
            'education' => [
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
            'profile' => [
                'aadhaar_number'         => '5678 1234 9012',
                'pan_number'             => 'PQRSX6789K',
                'alternate_mobile'       => '9898989812',
                'permanent_address'      => 'Kothrud, Pune, Maharashtra 411038',
                'correspondence_address' => 'Shivaji Nagar, Pune, Maharashtra 411005',
                'blood_group'            => 'A+',
                'allergies'              => 'Penicillin',
                'medical_notes'          => 'Allergic to penicillin — avoid related antibiotics.',
            ],
        ],
        [
            'education' => [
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
            'profile' => [
                'aadhaar_number'         => '9012 3456 7890',
                'pan_number'             => 'LMNOP2345Q',
                'alternate_mobile'       => '9776655443',
                'permanent_address'      => 'Salt Lake, Kolkata, West Bengal 700091',
                'correspondence_address' => 'Salt Lake, Kolkata, West Bengal 700091',
                'blood_group'            => 'B+',
                'allergies'              => 'Dust',
                'medical_notes'          => 'Mild seasonal dust allergy.',
            ],
        ],
        [
            'education' => [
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
            'profile' => [
                'aadhaar_number'         => '1098 7654 3210',
                'pan_number'             => 'RSTUV3456W',
                'alternate_mobile'       => '9665544332',
                'permanent_address'      => 'Sector 22, Chandigarh 160022',
                'correspondence_address' => 'Sector 22, Chandigarh 160022',
                'blood_group'            => 'AB+',
                'allergies'              => 'None',
                'medical_notes'          => 'Fit for training. No restrictions.',
            ],
        ],
    ];
}
