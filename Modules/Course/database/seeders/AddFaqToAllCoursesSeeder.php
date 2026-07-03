<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Add a set of typed-text "faq" items (question + answer) to every course, so the
 * student portal's aggregated "Course FAQ" card has content to show out of the box.
 *
 * Run command:
 * php artisan db:seed --class="Modules\\Course\\database\\seeders\\AddFaqToAllCoursesSeeder"
 *
 * These are source = 'text' content items (the title is the question, the body is
 * the answer) — the same shape the Excel importer {@see \Modules\Course\Services\FaqImporter}
 * produces. They are attached to the course's first module (a module is created
 * when the course has none) and appended to the end of that module's content list.
 *
 * Idempotent: re-running updates the existing rows rather than adding duplicates
 * (matched by module + type + title).
 */
class AddFaqToAllCoursesSeeder extends Seeder
{
    /**
     * Generic FAQ that applies to any course, in display order.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private function faqs(): array
    {
        return [
            [
                'question' => 'How long do I have access to this course?',
                'answer' => 'Your enrollment stays active for the full duration shown on the course page. You can revisit any released lesson as often as you like during that period.',
            ],
            [
                'question' => 'Do I get a certificate when I finish?',
                'answer' => 'Yes. Once you complete every module and pass the final assessment, your certificate becomes available to download from your portal.',
            ],
            [
                'question' => 'Can I retake an assessment test?',
                'answer' => 'Your first attempt is always free. If you do not pass, your trainer can grant a retake so you can attempt the test again.',
            ],
            [
                'question' => 'Why are some modules still locked?',
                'answer' => 'Modules unlock step by step as you progress. Finish the current module — and, where required, wait for trainer approval — and the next one opens automatically.',
            ],
            [
                'question' => 'Which devices can I use to watch the lessons?',
                'answer' => 'You can learn on any modern device — laptop, tablet or phone. Just sign in to your portal with the same account and your progress follows you.',
            ],
            [
                'question' => 'Who do I contact if I need help?',
                'answer' => 'Reach out to your trainer or your center coordinator through the contact details on your course page. They can help with access, progress and content questions.',
            ],
        ];
    }

    public function run(): void
    {
        $faqs = $this->faqs();
        $faqCount = 0;
        $courseCount = 0;

        Course::query()->with('modules')->each(function (Course $course) use ($faqs, &$faqCount, &$courseCount) {
            $module = $course->modules->first() ?? $this->makeFaqModule($course);

            // Append after whatever already lives in the module; only assign a
            // position when first creating each so re-runs don't shuffle them.
            $nextPosition = ((int) $module->contents()->max('position')) + 1;

            foreach ($faqs as $faq) {
                $item = CourseContent::firstOrNew([
                    'course_module_id' => $module->id,
                    'type'             => 'faq',
                    'title'            => $faq['question'],
                ]);

                if (! $item->exists) {
                    $item->position = $nextPosition++;
                }

                $item->fill([
                    'summary'      => null,
                    'source'       => 'text',
                    'body'         => $faq['answer'],
                    'external_id'  => null,
                    'external_url' => null,
                    'storage_disk' => 'local',
                    'storage_path' => null,
                    'mime'         => null,
                    'size_bytes'   => null,
                    'release_day'  => 1,
                    'release_at'   => null,
                    'language'     => $course->language_default ?? 'en',
                ])->save();

                $faqCount++;
            }

            $courseCount++;
        });

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ {$faqCount} FAQ item(s) added across {$courseCount} course(s).");
        }
    }

    /**
     * Create a fallback module to hold the FAQ for a course that has none.
     */
    private function makeFaqModule(Course $course): CourseModule
    {
        return CourseModule::query()->create([
            'course_id'                 => $course->id,
            'title'                     => 'Getting Started',
            'summary'                   => 'Frequently asked questions for this course.',
            'position'                  => 1,
            'kind'                      => 'theory',
            'requires_trainer_approval' => false,
        ]);
    }
}
