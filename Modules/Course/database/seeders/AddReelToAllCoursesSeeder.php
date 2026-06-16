<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Add several "reel" content items to one module of every course.
 *
 * Run command:
 * php artisan db:seed --class="Modules\\Course\\database\\seeders\\AddReelToAllCoursesSeeder"
 *
 * A reel is a short vertical video; the portal plays it through the same Vimeo
 * embed as a regular video lesson (see CourseContent::vimeoEmbedUrl and the
 * 'reel' case in the content viewer). All reels are attached to the course's
 * first module — a module is created when the course has none — and appended to
 * the end of that module's content list.
 *
 * Idempotent: re-running updates the existing reels rather than adding
 * duplicates (matched by module + type 'reel' + title).
 */
class AddReelToAllCoursesSeeder extends Seeder
{
    /**
     * The reels to seed into each course, in order. Each plays through Vimeo.
     *
     * @return array<int, array{title: string, summary: string, vimeo_id: string}>
     */
    private function reels(): array
    {
        return [
            ['title' => 'Course Reel · Intro',      'summary' => 'A quick look at what this course covers.', 'vimeo_id' => '22439234'],
            ['title' => 'Course Reel · Highlights', 'summary' => 'Key moments and highlights from the course.', 'vimeo_id' => '125095515'],
            ['title' => 'Course Reel · Tips',       'summary' => 'Short practical tips to get you started.', 'vimeo_id' => '169599296'],
        ];
    }

    public function run(): void
    {
        $reels = $this->reels();
        $reelCount = 0;
        $courseCount = 0;

        Course::query()->with('modules')->each(function (Course $course) use ($reels, &$reelCount, &$courseCount) {
            $module = $course->modules->first() ?? $this->makeReelModule($course);

            // Append reels after whatever already lives in the module; only assign
            // a position when first creating each so re-runs don't shuffle them.
            $nextPosition = ((int) $module->contents()->max('position')) + 1;

            foreach ($reels as $reelData) {
                $reel = CourseContent::firstOrNew([
                    'course_module_id' => $module->id,
                    'type'             => 'reel',
                    'title'            => $reelData['title'],
                ]);

                if (! $reel->exists) {
                    $reel->position = $nextPosition++;
                }

                $reel->fill([
                    'summary'      => $reelData['summary'],
                    'source'       => 'vimeo',
                    'external_id'  => $reelData['vimeo_id'],
                    'external_url' => 'https://vimeo.com/'.$reelData['vimeo_id'],
                    'storage_disk' => 'course',
                    'storage_path' => null,
                    'mime'         => null,
                    'size_bytes'   => null,
                    'release_day'  => 1,
                    'release_at'   => null,
                    'downloadable' => false,
                    'language'     => $course->language_default ?? 'en',
                ])->save();

                $reelCount++;
            }

            $courseCount++;
        });

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ {$reelCount} reels added across {$courseCount} course(s).");
        }
    }

    /**
     * Create a fallback module to hold the reels for a course that has none.
     */
    private function makeReelModule(Course $course): CourseModule
    {
        return CourseModule::query()->create([
            'course_id'                 => $course->id,
            'title'                     => 'Highlights',
            'summary'                   => 'Short reels and highlights for this course.',
            'position'                  => 1,
            'kind'                      => 'theory',
            'requires_trainer_approval' => false,
        ]);
    }
}
