<?php

namespace Modules\Course\database\seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

class FoundationsOfWellnessSeeder extends Seeder
{
    /**
     * Run command:
     * php artisan db:seed --class="Modules\\Course\\database\\seeders\\FoundationsOfWellnessSeeder"
     *
     * Seeds the complete "Foundations of Wellness" course with a full module
     * tree and detailed content for every module. This is a deep, realistic
     * single-course seeder (as opposed to the broad CourseDatabaseSeeder that
     * seeds a thin slice across many courses).
     *
     * Course shape — a 6-week beginner programme:
     *   Module 1 · Welcome & Wellness Foundations  (theory)
     *   Module 2 · Nutrition Basics                (theory)
     *   Module 3 · Movement & Mobility             (practical)
     *   Module 4 · Sleep & Recovery                (theory)
     *   Module 5 · Stress & Mind                   (practical)
     *   Module 6 · Putting It Together (Assessment)(assessment, needs trainer approval)
     *
     * All video content is sourced from public Vimeo sample videos (source =
     * vimeo) so the records play through the portal's Vimeo embed without any
     * backing file on disk. Non-video items (pdf/faq) reference a stub path
     * under the private "course" disk; admins replace these through the upload
     * form when real files are available.
     *
     * Every insert is idempotent (updateOrCreate) so the seeder is safe to
     * re-run.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $course = $this->seedCourse($now);
        $this->seedModulesAndContent($course);

        if (! app()->runningUnitTests()) {
            $this->command?->info('  ✓ "Foundations of Wellness" seeded with all modules and content.');
        }
    }

    /**
     * Create/refresh the course record and return the persisted model.
     */
    private function seedCourse(Carbon $now): Course
    {
        $attributes = [
            'title'               => 'Foundations of Wellness',
            'code'                => 'FOW',
            'summary'             => 'A beginner-friendly introduction to holistic wellness and healthy living.',
            'description'         => 'This six-week programme covers the core pillars of wellness — nutrition, '
                .'movement, sleep, and stress management. Through guided video lessons, downloadable workbooks, '
                .'and weekly practical assignments, learners build sustainable daily habits they can keep for life. '
                .'No prior experience or equipment is required; every module is designed to fit into a busy schedule.',
            'cover_image'         => null,
            'duration_weeks'      => 6,
            'fee_min'             => 4999.00,
            'fee_max'             => 7999.00,
            'language_default'    => 'en',
            'languages_supported' => ['en', 'hi'],
            'status'              => 1,
        ];

        $attributes['slug']       = Str::slug($attributes['title']);
        $attributes['created_at'] = $now;
        $attributes['updated_at'] = $now;

        return Course::query()->updateOrCreate(
            ['slug' => $attributes['slug']],
            $attributes
        );
    }

    /**
     * Seed the full module tree with detailed content for each module.
     */
    private function seedModulesAndContent(Course $course): void
    {
        foreach ($this->blueprint() as $position => $moduleData) {
            $module = CourseModule::query()->updateOrCreate(
                [
                    'course_id' => $course->id,
                    'position'  => $position + 1,
                ],
                [
                    'title'                     => $moduleData['title'],
                    'summary'                   => $moduleData['summary'],
                    'kind'                      => $moduleData['kind'],
                    'requires_trainer_approval' => $moduleData['requires_trainer_approval'],
                ]
            );

            foreach ($moduleData['contents'] as $contentPosition => $content) {
                CourseContent::query()->updateOrCreate(
                    [
                        'course_module_id' => $module->id,
                        'position'         => $contentPosition + 1,
                    ],
                    array_merge($this->contentDefaults($course), $content, [
                        'release_day' => $content['release_day'] ?? (($position * 7) + $contentPosition + 1),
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
     * The full course blueprint: six modules, each with detailed content.
     *
     * @return array<int, array{title: string, summary: string, kind: string, requires_trainer_approval: bool, contents: array<int, array<string, mixed>>}>
     */
    private function blueprint(): array
    {
        // A pool of public, embed-anywhere Vimeo sample videos (older ids were
        // domain-restricted and showed "this video cannot be played here").
        // The blueprint references indices 0–4, so keep at least five entries
        // (cycled) to avoid an "undefined array key" when seeding.
        $v = ['76979871', '347119375', '130574462', '76979871', '347119375'];

        return [
            [
                'title'                     => 'Module 1 · Welcome & Wellness Foundations',
                'summary'                   => 'Orientation to the programme and the four pillars of holistic wellness.',
                'kind'                      => 'theory',
                'requires_trainer_approval' => false,
                'contents'                  => [
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'Welcome to Foundations of Wellness',
                        'summary' => 'Meet your instructor, understand how the course works, and set your intentions.',
                    ]),
                    array_merge($this->vimeo($v[1]), [
                        'title'   => 'The Four Pillars: Nutrition, Movement, Sleep & Stress',
                        'summary' => 'An overview of the four pillars we will build on over the next six weeks.',
                    ]),
                    array_merge($this->doc('pdf', 'foundations-of-wellness/m1/course-workbook.pdf', 'application/pdf', 1_280_000), [
                        'title'   => 'Course Workbook (Download)',
                        'summary' => 'Your printable companion workbook with weekly habit trackers and reflection prompts.',
                    ]),
                ],
            ],
            [
                'title'                     => 'Module 2 · Nutrition Basics',
                'summary'                   => 'Build balanced plates and understand everyday nutrition without dieting.',
                'kind'                      => 'theory',
                'requires_trainer_approval' => false,
                'contents'                  => [
                    array_merge($this->vimeo($v[2]), [
                        'title'   => 'Macronutrients Made Simple',
                        'summary' => 'Carbs, protein, and fat — what they do and how to balance them on a plate.',
                    ]),
                    array_merge($this->vimeo($v[3]), [
                        'title'   => 'Hydration & Mindful Eating',
                        'summary' => 'Practical habits for staying hydrated and eating with attention.',
                    ]),
                    array_merge($this->doc('pdf', 'foundations-of-wellness/m2/balanced-plate-guide.pdf', 'application/pdf', 940_000), [
                        'title'   => 'Balanced Plate Guide (Download)',
                        'summary' => 'A one-page visual guide to assembling balanced meals.',
                    ]),
                    array_merge($this->doc('faq','foundations-of-wellness/m2/grocery-checklist.pdf', 'application/pdf', 220_000), [
                        'title'   => 'Smart Grocery Checklist',
                        'summary' => 'A printable checklist to plan a week of wholesome groceries.',
                    ]),
                ],
            ],
            [
                'title'                     => 'Module 3 · Movement & Mobility',
                'summary'                   => 'Gentle daily movement and mobility routines for every fitness level.',
                'kind'                      => 'practical',
                'requires_trainer_approval' => false,
                'contents'                  => [
                    array_merge($this->vimeo($v[4]), [
                        'title'   => 'Daily Mobility Routine (Follow Along)',
                        'summary' => 'A 10-minute guided mobility flow you can do anywhere, no equipment needed.',
                    ]),
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'Building a Walking Habit',
                        'summary' => 'How to use walking as a foundation for lifelong activity.',
                    ]),
                    array_merge($this->doc('pdf', 'foundations-of-wellness/m3/mobility-routine.pdf', 'application/pdf', 760_000), [
                        'title'   => 'Printable Mobility Routine',
                        'summary' => 'The follow-along routine as a printable card for your fridge.',
                    ]),
                ],
            ],
            [
                'title'                     => 'Module 4 · Sleep & Recovery',
                'summary'                   => 'Improve sleep quality and understand the role of rest in wellness.',
                'kind'                      => 'theory',
                'requires_trainer_approval' => false,
                'contents'                  => [
                    array_merge($this->vimeo($v[1]), [
                        'title'   => 'The Science of Sleep',
                        'summary' => 'Why sleep matters and what happens when we rest.',
                    ]),
                    array_merge($this->vimeo($v[2]), [
                        'title'   => 'Designing Your Wind-Down Routine',
                        'summary' => 'Evening habits that signal your body it is time to rest.',
                    ]),
                    array_merge($this->doc('faq','foundations-of-wellness/m4/sleep-hygiene-checklist.pdf', 'application/pdf', 180_000), [
                        'title'   => 'Sleep Hygiene Checklist',
                        'summary' => 'A bedtime checklist to build a consistent wind-down routine.',
                    ]),
                ],
            ],
            [
                'title'                     => 'Module 5 · Stress & Mind',
                'summary'                   => 'Practical breathwork and mindfulness techniques to manage daily stress.',
                'kind'                      => 'practical',
                'requires_trainer_approval' => false,
                'contents'                  => [
                    array_merge($this->vimeo($v[3]), [
                        'title'   => 'Guided Breathing for Calm (Follow Along)',
                        'summary' => 'A 5-minute box-breathing practice to reset your nervous system.',
                    ]),
                    array_merge($this->vimeo($v[4]), [
                        'title'   => 'A Short Mindfulness Meditation',
                        'summary' => 'A beginner-friendly seated meditation to build awareness.',
                    ]),
                    array_merge($this->doc('pdf', 'foundations-of-wellness/m5/stress-toolkit.pdf', 'application/pdf', 540_000), [
                        'title'   => 'Everyday Stress Toolkit',
                        'summary' => 'Quick techniques you can reach for in stressful moments.',
                    ]),
                ],
            ],
            [
                'title'                     => 'Module 6 · Putting It Together',
                'summary'                   => 'Consolidate your habits and complete the final wellness self-assessment.',
                'kind'                      => 'assessment',
                'requires_trainer_approval' => true,
                'contents'                  => [
                    array_merge($this->vimeo($v[0]), [
                        'title'   => 'Building Your Personal Wellness Plan',
                        'summary' => 'Combine the four pillars into a realistic plan you can sustain.',
                    ]),
                    array_merge($this->doc('pdf', 'foundations-of-wellness/m6/final-assessment.pdf', 'application/pdf', 320_000), [
                        'title'   => 'Final Self-Assessment (Download & Submit)',
                        'summary' => 'Complete the reflection assessment; your trainer reviews it before you finish.',
                    ]),
                ],
            ],
        ];
    }
}
