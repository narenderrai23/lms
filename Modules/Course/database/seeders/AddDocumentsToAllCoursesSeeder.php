<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Add a "ppt", "mindmap" and "notes" document to one module of every course.
 *
 * Run command:
 * php artisan db:seed --class="Modules\\Course\\database\\seeders\\AddDocumentsToAllCoursesSeeder"
 *
 * These are upload-type documents served through the protected stream endpoint
 * and shown in the portal's document iframe (see the 'ppt' / 'mindmap' / 'notes'
 * cases in the content viewer). The files are referenced as stubs on the private
 * "course" disk — like the other course seeders — so the records exist even when
 * the actual files have not been uploaded yet. All three are attached to the
 * course's first module (a module is created when the course has none) and
 * appended to the end of that module's content list.
 *
 * Idempotent: re-running updates the existing rows rather than adding duplicates
 * (matched by module + type + title).
 */
class AddDocumentsToAllCoursesSeeder extends Seeder
{
    /**
     * The documents to seed into each course, in order.
     *
     * @return array<int, array{type: string, title: string, summary: string, file: string, mime: string, size: int}>
     */
    private function documents(): array
    {
        return [
            ['type' => 'ppt',     'title' => 'Course Slides',   'summary' => 'Presentation slides for this course.', 'file' => 'slides.pdf',  'mime' => 'application/pdf', 'size' => 800_000],
            ['type' => 'mindmap', 'title' => 'Course Mind Map', 'summary' => 'A mind-map overview of the course.',   'file' => 'mindmap.pdf', 'mime' => 'application/pdf', 'size' => 300_000],
            ['type' => 'notes',   'title' => 'Course Notes',    'summary' => 'Reference notes for this course.',     'file' => 'notes.pdf',   'mime' => 'application/pdf', 'size' => 250_000],
        ];
    }

    public function run(): void
    {
        $documents = $this->documents();
        $docCount = 0;
        $courseCount = 0;

        Course::query()->with('modules')->each(function (Course $course) use ($documents, &$docCount, &$courseCount) {
            $module = $course->modules->first() ?? $this->makeDocumentsModule($course);

            // Folder for this course's stub files on the private "course" disk.
            $folder = ($course->slug ?: Str::slug($course->title) ?: ('course-'.$course->id)).'/resources';

            // Append after whatever already lives in the module; only assign a
            // position when first creating each so re-runs don't shuffle them.
            $nextPosition = ((int) $module->contents()->max('position')) + 1;

            foreach ($documents as $docData) {
                $doc = CourseContent::firstOrNew([
                    'course_module_id' => $module->id,
                    'type'             => $docData['type'],
                    'title'            => $docData['title'],
                ]);

                if (! $doc->exists) {
                    $doc->position = $nextPosition++;
                }

                $doc->fill([
                    'summary'      => $docData['summary'],
                    'source'       => 'upload',
                    'external_id'  => null,
                    'external_url' => null,
                    'storage_disk' => 'course',
                    'storage_path' => $folder.'/'.$docData['file'],
                    'mime'         => $docData['mime'],
                    'size_bytes'   => $docData['size'],
                    'release_day'  => 1,
                    'release_at'   => null,
                    'downloadable' => false,
                    'language'     => $course->language_default ?? 'en',
                ])->save();

                $docCount++;
            }

            $courseCount++;
        });

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ {$docCount} documents added across {$courseCount} course(s).");
        }
    }

    /**
     * Create a fallback module to hold the documents for a course that has none.
     */
    private function makeDocumentsModule(Course $course): CourseModule
    {
        return CourseModule::query()->create([
            'course_id'                 => $course->id,
            'title'                     => 'Resources',
            'summary'                   => 'Slides, mind maps and notes for this course.',
            'position'                  => 1,
            'kind'                      => 'theory',
            'requires_trainer_approval' => false,
        ]);
    }
}
