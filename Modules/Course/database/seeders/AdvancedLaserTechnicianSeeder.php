<?php

namespace Modules\Course\database\seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

class AdvancedLaserTechnicianSeeder extends Seeder
{
    /**
     * Run command:
     * php artisan db:seed --class="Modules\\Course\\database\\seeders\\AdvancedLaserTechnicianSeeder"
     *
     * Seeds the "Advanced Laser (Hair Removal) Technician" course, its 19
     * modules, and detailed content for every module. The course is keyed on
     * slug, each module on (course_id, position), and each content row on
     * (course_module_id, position), so the whole seeder is safe to re-run.
     *
     * Module kinds map directly to the schema's allowed values:
     *   theory | practical | live | assessment
     *
     * All video content references public Vimeo sample videos (source = vimeo)
     * so records play through the portal's Vimeo embed without any backing file
     * on disk. Documents (pdf/faq) reference a stub path on the private
     * "course" disk; admins replace these via the upload form when real files
     * are ready. Modules unlock day-wise: module N becomes visible on day N.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $course = $this->seedCourse($now);
        $this->seedModulesAndContent($course);

        if (! app()->runningUnitTests()) {
            $this->command?->info('  ✓ Advanced Laser (Hair Removal) Technician course + 19 modules with content seeded.');
        }

        // Import the quiz bank into per-module Assessment Tests + Final Exam, but
        // only when the source workbook is present (it lives in the project root
        // and may be absent on a fresh clone). Safe to re-run — the importer is
        // idempotent.
        $workbook = base_path('VIBES_Course1 (Laser)_Quiz_Bank.xlsx');
        if (is_file($workbook)) {
            Artisan::call('course:import-laser-quizzes', [], $this->command?->getOutput());
        } elseif (! app()->runningUnitTests()) {
            $this->command?->warn('  • Quiz bank workbook not found — skipped Assessment Test import.');
        }
    }

    /**
     * Create/update the course and return the persisted model.
     */
    private function seedCourse(Carbon $now): Course
    {
        $data = [
            'title'               => 'Advanced Laser (Hair Removal) Technician',
            'code'                => 'ALHT',
            'summary'             => 'Hands-on training to become a certified laser hair removal technician.',
            'description'         => 'A focused programme covering laser physics, skin typing, safety protocols, and practical hair-removal procedures. Learners gain the confidence to operate laser equipment and manage client consultations.',
            'cover_image'         => null,
            'duration_weeks'      => 4,
            'fee_min'             => 40000.00,
            'fee_max'             => 60000.00,
            'language_default'    => 'en',
            'languages_supported' => ['en', 'hi'],
            'status'              => 1,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $data['slug'] = Str::slug($data['title']);

        return Course::query()->updateOrCreate(
            ['slug' => $data['slug']],
            $data
        );
    }

    /**
     * Seed the 19 modules and their content, both keyed on position so the
     * seeder is idempotent.
     */
    private function seedModulesAndContent(Course $course): void
    {
        foreach ($this->blueprint() as $index => $moduleData) {
            $position = $index + 1;

            $module = CourseModule::query()->updateOrCreate(
                [
                    'course_id' => $course->id,
                    'position'  => $position,
                ],
                [
                    'title'                     => $moduleData['title'],
                    'summary'                   => $moduleData['summary'],
                    'kind'                      => $moduleData['kind'],
                    'requires_trainer_approval' => $moduleData['kind'] === 'assessment',
                ]
            );

            foreach ($moduleData['contents'] as $contentIndex => $content) {
                CourseContent::query()->updateOrCreate(
                    [
                        'course_module_id' => $module->id,
                        'position'         => $contentIndex + 1,
                    ],
                    array_merge($this->contentDefaults($course), $content, [
                        // Module N unlocks on day N; its content follows that day.
                        'release_day' => $content['release_day'] ?? $position,
                    ])
                );
            }
        }
    }

    /**
     * Sensible defaults shared by every content row; individual items override
     * what they need (type/source/file fields) on top of these.
     *
     * @return array<string, mixed>
     */
    private function contentDefaults(Course $course): array
    {
        return [
            'summary'      => null,
            'type'         => 'video',
            'source'       => 'vimeo',
            'external_id'  => null,
            'external_url' => null,
            'storage_disk' => 'course',
            'storage_path' => null,
            'mime'         => null,
            'size_bytes'   => null,
            'release_at'   => null,
            'language'     => $course->language_default ?? 'en',
        ];
    }

    /**
     * A small Vimeo helper so each video item only declares its id.
     *
     * @return array<string, string>
     */
    private function vimeo(string $id): array
    {
        return [
            'type'         => 'video',
            'source'       => 'vimeo',
            'external_id'  => $id,
            'external_url' => "https://vimeo.com/{$id}",
        ];
    }

    /**
     * A document (pdf/faq) stub on the private "course" disk.
     *
     * @return array<string, mixed>
     */
    private function doc(string $type, string $path, string $mime, int $sizeBytes): array
    {
        return [
            'type'         => $type,
            'source'       => 'upload',
            'storage_disk' => 'course',
            'storage_path' => $path,
            'mime'         => $mime,
            'size_bytes'   => $sizeBytes,
        ];
    }

    /**
     * The full course blueprint: 19 modules, each with detailed content.
     *
     * @return array<int, array{title: string, summary: string, kind: string, contents: array<int, array<string, mixed>>}>
     */
    private function blueprint(): array
    {
        // A pool of public, embed-anywhere Vimeo sample videos (older ids were
        // domain-restricted and showed "this video cannot be played here").
        // Placeholder Vimeo IDs reused across modules. The blueprint references
        // indices 0–4, so keep at least five entries (cycled) to avoid an
        // "undefined array key" when seeding.
        $v = ['76979871', '347119375', '130574462', '76979871', '347119375'];

        return [
            // 1
            [
                'title'    => 'Basics of Skin Anatomy',
                'summary'  => 'The structure of the skin and why it matters for safe laser treatment.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'Skin Layers & Structure',
                        'summary' => 'The epidermis, dermis, and subcutaneous layers and how they respond to laser energy.',
                    ]),
                    array_merge($this->vimeo($v[1]), [
                        'title'   => 'Skin Functions & the Role of Melanin',
                        'summary' => 'How melanin absorbs light — the principle every laser treatment relies on.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m1/skin-anatomy-reference.pdf', 'application/pdf', 820_000), [
                        'title'   => 'Skin Anatomy Reference Sheet',
                        'summary' => 'A printable diagram of the skin layers for quick revision.',
                    ]),
                ],
            ],
            // 2
            [
                'title'    => 'Types of Skin & Conditions',
                'summary'  => 'Classify skin types and recognise conditions that affect treatment planning.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[2]), [
                        'title'   => 'Fitzpatrick Skin Typing Explained',
                        'summary' => 'The six Fitzpatrick types and how each guides laser settings.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m2/fitzpatrick-chart.pdf', 'application/pdf', 460_000), [
                        'title'   => 'Fitzpatrick Skin Type Chart',
                        'summary' => 'A reference chart for classifying client skin types in consultation.',
                    ]),
                    array_merge($this->doc('faq','advanced-laser-technician/m2/skin-conditions-glossary.pdf', 'application/pdf', 240_000), [
                        'title'   => 'Common Skin Conditions Glossary',
                        'summary' => 'Conditions such as melasma, hyperpigmentation, and folliculitis to watch for.',
                    ]),
                ],
            ],
            // 3
            [
                'title'    => 'Hair Biology & Growth Cycle',
                'summary'  => 'How hair grows and why the growth phase determines treatment timing.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[3]), [
                        'title'   => 'The Hair Growth Cycle: Anagen, Catagen, Telogen',
                        'summary' => 'Why laser is most effective during the anagen (active growth) phase.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m3/hair-growth-cycle.pdf', 'application/pdf', 540_000), [
                        'title'   => 'Hair Growth Cycle Diagram',
                        'summary' => 'A visual breakdown of the three phases and treatment spacing.',
                    ]),
                ],
            ],
            // 4
            [
                'title'    => 'Hygiene & Sterilization Methods',
                'summary'  => 'Infection-control standards that keep clients and technicians safe.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[4]), [
                        'title'   => 'Sterilization & Infection Control Basics',
                        'summary' => 'Surface disinfection, single-use consumables, and hand hygiene routines.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m4/hygiene-sop.pdf', 'application/pdf', 680_000), [
                        'title'   => 'Clinic Hygiene & Sterilization SOP',
                        'summary' => 'The standard operating procedure for preparing and cleaning a treatment room.',
                    ]),
                ],
            ],
            // 5
            [
                'title'    => 'Client Consultation Basics',
                'summary'  => 'Run a professional consultation and capture the right information.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'Conducting a Professional Consultation',
                        'summary' => 'Building rapport, taking history, and setting realistic expectations.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m5/consultation-form.pdf', 'application/pdf', 300_000), [
                        'title'   => 'Client Consultation Form Template',
                        'summary' => 'A ready-to-use intake form covering medical history and consent.',
                    ]),
                ],
            ],
            // 6
            [
                'title'    => 'Laser Hair Removal Theory',
                'summary'  => 'The science of how laser energy selectively targets hair follicles.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[1]), [
                        'title'   => 'How Laser Hair Removal Works',
                        'summary' => 'Light absorption by melanin and conversion to heat that disables the follicle.',
                    ]),
                    array_merge($this->vimeo($v[2]), [
                        'title'   => 'Selective Photothermolysis Explained',
                        'summary' => 'Wavelength, pulse duration, and fluence — the three pillars of safe targeting.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m6/laser-physics-primer.pdf', 'application/pdf', 900_000), [
                        'title'   => 'Laser Physics Primer',
                        'summary' => 'A plain-language guide to the physics behind hair-removal lasers.',
                    ]),
                ],
            ],
            // 7
            [
                'title'    => 'Machine Types',
                'summary'  => 'Compare the main laser and IPL platforms used in practice.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[3]), [
                        'title'   => 'Laser & IPL Machine Types Compared',
                        'summary' => 'Alexandrite, Nd:YAG, diode, and IPL — strengths and ideal skin types.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m7/machine-comparison.pdf', 'application/pdf', 520_000), [
                        'title'   => 'Machine Comparison Chart',
                        'summary' => 'A side-by-side comparison of platforms by wavelength and use case.',
                    ]),
                ],
            ],
            // 8
            [
                'title'    => 'Safety & Contra-indications',
                'summary'  => 'Recognise when not to treat and how to protect everyone in the room.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[4]), [
                        'title'   => 'Safety Protocols & Eye Protection',
                        'summary' => 'Mandatory eyewear, skin testing, and emergency procedures.',
                    ]),
                    array_merge($this->doc('faq','advanced-laser-technician/m8/contra-indications-checklist.pdf', 'application/pdf', 260_000), [
                        'title'   => 'Contra-indications Checklist',
                        'summary' => 'Medications, conditions, and situations that rule out treatment.',
                    ]),
                ],
            ],
            // 9
            [
                'title'    => 'Diode',
                'summary'  => 'A deeper look at the diode laser, the workhorse of modern hair removal.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'The Diode Laser in Depth',
                        'summary' => 'Why the 808nm diode suits a wide range of skin types.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m9/diode-settings-guide.pdf', 'application/pdf', 480_000), [
                        'title'   => 'Diode Laser Settings Guide',
                        'summary' => 'Suggested starting fluence and pulse settings by skin type.',
                    ]),
                ],
            ],
            // 10
            [
                'title'    => 'Shaving Technique',
                'summary'  => 'Prepare the treatment area correctly before each session.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[1]), [
                        'title'   => 'Pre-Treatment Shaving Technique',
                        'summary' => 'Why the area is shaved (not waxed) and how to do it cleanly.',
                    ]),
                    array_merge($this->doc('faq','advanced-laser-technician/m10/shaving-prep-checklist.pdf', 'application/pdf', 200_000), [
                        'title'   => 'Shaving & Prep Checklist',
                        'summary' => 'A step-by-step area-preparation checklist for every session.',
                    ]),
                ],
            ],
            // 11
            [
                'title'    => 'Personal Grooming & Soft Skills',
                'summary'  => 'Present professionally and communicate with confidence and empathy.',
                'kind'     => 'theory',
                'contents' => [
                    array_merge($this->vimeo($v[2]), [
                        'title'   => 'Professional Grooming & Client Communication',
                        'summary' => 'Appearance, etiquette, and clear communication that builds trust.',
                    ]),
                    array_merge($this->doc('faq','advanced-laser-technician/m11/soft-skills-reference.pdf', 'application/pdf', 220_000), [
                        'title'   => 'Soft Skills Quick Reference',
                        'summary' => 'Phrases and tips for handling sensitive client conversations.',
                    ]),
                ],
            ],
            // 12
            [
                'title'    => 'Machine Handling & Patch Test',
                'summary'  => 'Operate the machine safely and perform a compliant patch test.',
                'kind'     => 'practical',
                'contents' => [
                    array_merge($this->vimeo($v[3]), [
                        'title'   => 'Machine Handling & Performing a Patch Test (Follow Along)',
                        'summary' => 'Setup, handpiece control, and the patch-test protocol step by step.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m12/patch-test-record.pdf', 'application/pdf', 280_000), [
                        'title'   => 'Patch Test Record Sheet',
                        'summary' => 'Document settings, reaction, and the 24–48h review for each patch test.',
                    ]),
                ],
            ],
            // 13
            [
                'title'    => 'Live Laser Machine Session — RF (under supervision)',
                'summary'  => 'A supervised live session using radiofrequency-assisted treatment.',
                'kind'     => 'live',
                'contents' => [
                    array_merge($this->vimeo($v[4]), [
                        'title'   => 'Live RF Session Walkthrough',
                        'summary' => 'Observe a full radiofrequency session from prep to aftercare.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m13/rf-session-sop.pdf', 'application/pdf', 600_000), [
                        'title'   => 'RF Session SOP & Safety Brief',
                        'summary' => 'The standard procedure and safety checklist for an RF session.',
                    ]),
                ],
            ],
            // 14
            [
                'title'    => 'Live Laser Machine Session — Ultrasound (under supervision)',
                'summary'  => 'A supervised live session using ultrasound-assisted treatment.',
                'kind'     => 'live',
                'contents' => [
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'Live Ultrasound Session Walkthrough',
                        'summary' => 'Observe an ultrasound-assisted session and the handpiece technique used.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m14/ultrasound-session-sop.pdf', 'application/pdf', 600_000), [
                        'title'   => 'Ultrasound Session SOP',
                        'summary' => 'The standard procedure and safety checklist for an ultrasound session.',
                    ]),
                ],
            ],
            // 15
            [
                'title'    => 'Live Laser Machine Session — HIFU (under supervision)',
                'summary'  => 'A supervised live session using HIFU-assisted treatment.',
                'kind'     => 'live',
                'contents' => [
                    array_merge($this->vimeo($v[1]), [
                        'title'   => 'Live HIFU Session Walkthrough',
                        'summary' => 'Observe a high-intensity focused ultrasound session end to end.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m15/hifu-session-sop.pdf', 'application/pdf', 600_000), [
                        'title'   => 'HIFU Session SOP',
                        'summary' => 'The standard procedure and safety checklist for a HIFU session.',
                    ]),
                ],
            ],
            // 16
            [
                'title'    => 'Assist Senior Technician in Sessions',
                'summary'  => 'Support a senior technician through real client sessions.',
                'kind'     => 'practical',
                'contents' => [
                    array_merge($this->vimeo($v[2]), [
                        'title'   => 'Assisting in a Live Session',
                        'summary' => 'Your responsibilities as an assistant: prep, hygiene, and client comfort.',
                    ]),
                    array_merge($this->doc('faq','advanced-laser-technician/m16/assistant-checklist.pdf', 'application/pdf', 240_000), [
                        'title'   => "Assistant's Session Checklist",
                        'summary' => 'A checklist of assistant duties before, during, and after a session.',
                    ]),
                ],
            ],
            // 17
            [
                'title'    => 'Consultation + Package Selling + Objection Handling',
                'summary'  => 'Convert consultations into bookings with ethical, consultative selling.',
                'kind'     => 'practical',
                'contents' => [
                    array_merge($this->vimeo($v[3]), [
                        'title'   => 'Consultative Selling & Handling Objections',
                        'summary' => 'Recommend the right package and respond to common client concerns.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m17/package-objection-script.pdf', 'application/pdf', 360_000), [
                        'title'   => 'Package & Objection-Handling Script',
                        'summary' => 'Sample scripts for presenting packages and addressing objections.',
                    ]),
                ],
            ],
            // 18
            [
                'title'    => 'Assessment',
                'summary'  => 'Demonstrate your theory and practical competence for certification.',
                'kind'     => 'assessment',
                'contents' => [
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m18/final-assessment.pdf', 'application/pdf', 420_000), [
                        'title'   => 'Final Theory & Practical Assessment (Download & Submit)',
                        'summary' => 'Complete the assessment; your trainer reviews it before you proceed.',
                    ]),
                ],
            ],
            // 19
            [
                'title'    => 'LIVE Client Handling',
                'summary'  => 'Run a complete client session independently under final observation.',
                'kind'     => 'live',
                'contents' => [
                    array_merge($this->vimeo($v[4]), [
                        'title'   => 'End-to-End Live Client Handling',
                        'summary' => 'Manage a real client from consultation through treatment and aftercare.',
                    ]),
                    array_merge($this->doc('pdf', 'advanced-laser-technician/m19/live-client-evaluation.pdf', 'application/pdf', 320_000), [
                        'title'   => 'Live Client Handling Evaluation Sheet',
                        'summary' => 'The evaluation rubric used to sign off your final live session.',
                    ]),
                ],
            ],
        ];
    }
}
