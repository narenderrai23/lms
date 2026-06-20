<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Course\Jobs\ConvertPdfToImages;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Seed a "Course Slides" (type = ppt) document into every Course Module and back
 * it with a real, downloaded PDF so the protected flipbook viewer has something
 * to rasterize.
 *
 * Run command:
 * php artisan db:seed --class="Modules\\Course\\database\\seeders\\CourseSlidesPdfSeeder"
 *
 * Unlike AddDocumentsToAllCoursesSeeder (which only references stub paths), this
 * seeder mirrors a genuine upload: a random public sample PDF is downloaded and
 * written to the private "local" disk under course-content/{courseId}/ — exactly
 * where CourseContentsController@store puts uploads — the row is marked
 * pages_status = "pending", and ConvertPdfToImages is dispatched so a running
 * queue worker turns it into flipbook page images. If the network is
 * unavailable, a minimal valid one-page PDF is generated locally as a fallback
 * so seeding still succeeds offline.
 *
 * Idempotent: matched by module + type "ppt" + title "Course Slides", so
 * re-running replaces the file and updates the row rather than duplicating it.
 */
class CourseSlidesPdfSeeder extends Seeder
{
    /**
     * A pool of small public sample PDFs; one is picked at random per module.
     *
     * @var array<int, string>
     */
    private array $samplePdfUrls = [
        'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf',
        'https://www.africau.edu/images/default/sample.pdf',
        'https://css4.pub/2015/textbook/somatosensory.pdf',
        'https://pdfobject.com/pdf/sample.pdf',
    ];

    public function run(): void
    {
        $disk = Storage::disk('local');
        $slideCount = 0;
        $dispatched = 0;

        CourseModule::query()->with('course')->each(function (CourseModule $module) use ($disk, &$slideCount, &$dispatched) {
            $courseId = $module->course_id;

            // Match the upload controller's location on the private "local" disk.
            $path = "course-content/{$courseId}/module-{$module->id}-course-slides.pdf";

            $bytes = $this->fetchRandomPdf();
            $disk->put($path, $bytes);

            $slide = CourseContent::firstOrNew([
                'course_module_id' => $module->id,
                'type'             => 'ppt',
                'title'            => 'Course Slides',
            ]);

            // Only assign a position when first creating so re-runs don't shuffle.
            if (! $slide->exists) {
                $slide->position = ((int) $module->contents()->max('position')) + 1;
            }

            $slide->fill([
                'summary'      => 'Presentation slides for this module.',
                'source'       => 'upload',
                'external_id'  => null,
                'external_url' => null,
                'storage_disk' => 'local',
                'storage_path' => $path,
                'mime'         => 'application/pdf',
                'size_bytes'   => strlen($bytes),
                // Reset the flipbook state so the conversion job regenerates it.
                'page_count'   => null,
                'pages_status' => 'pending',
                'pages_dir'    => null,
                'release_day'  => 1,
                'release_at'   => null,
                'language'     => $module->course?->language_default ?? 'en',
            ])->save();

            $slideCount++;

            // Kick off PDF → flipbook page images, exactly like a real upload.
            // Needs imagick + ghostscript and a running queue worker to complete.
            if ($slide->usesFlipbook()) {
                ConvertPdfToImages::dispatch($slide->id);
                $dispatched++;
            }
        });

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ Course Slides PDF added to {$slideCount} module(s); {$dispatched} flipbook conversion job(s) dispatched.");
        }
    }

    /**
     * Download a random sample PDF, falling back to a locally generated one-page
     * PDF if every download attempt fails (e.g. offline seeding).
     */
    private function fetchRandomPdf(): string
    {
        $urls = $this->samplePdfUrls;
        shuffle($urls);

        foreach ($urls as $url) {
            try {
                $response = Http::timeout(15)->retry(2, 250)->get($url);

                if ($response->successful()
                    && str_starts_with($response->body(), '%PDF')) {
                    return $response->body();
                }
            } catch (\Throwable $e) {
                // Try the next URL.
            }
        }

        if (! app()->runningUnitTests()) {
            $this->command?->warn('  • PDF download failed; using a generated fallback PDF.');
        }

        return $this->fallbackPdf();
    }

    /**
     * Build a minimal, valid single-page PDF (with a correct xref table) so the
     * rasterizer can still render it when no sample could be downloaded.
     */
    private function fallbackPdf(): string
    {
        $objects = [
            "<< /Type /Catalog /Pages 2 0 R >>",
            "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] "
                ."/Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>",
            $this->streamObject("BT /F1 28 Tf 72 700 Td (Course Slides) Tj "
                ."0 -40 Td /F1 14 Tf (Sample presentation slides.) Tj ET"),
            "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $body) {
            $offsets[$i] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;

        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    /**
     * Wrap page-content operators in a stream object with the correct /Length.
     */
    private function streamObject(string $content): string
    {
        $length = strlen($content);

        return "<< /Length {$length} >>\nstream\n".$content."\nendstream";
    }
}
