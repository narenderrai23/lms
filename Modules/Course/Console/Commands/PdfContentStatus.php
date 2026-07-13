<?php

namespace Modules\Course\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Course\Models\CourseContent;

/**
 * Report the flipbook health of uploaded PDF content: how many source PDFs are
 * missing on disk, and how many already have their page images generated
 * (flipbookReady). Read-only companion to course:rasterize-pdf.
 *
 *   php artisan course:pdf-status            # summary counts
 *   php artisan course:pdf-status --list     # also list the affected rows
 */
class PdfContentStatus extends Command
{
    protected $signature = 'course:pdf-status
        {--list : List the missing and not-yet-ready rows}
        {--details : With missing rows, show their storage disk, path and expected file}';

    protected $description = 'Report how many PDF uploads are missing their source file or already have page images';

    public function handle(): int
    {
        $pdfs = CourseContent::query()
            ->where('source', 'upload')
            ->where('type', 'pdf')
            ->get();

        $missing  = collect();
        $ready    = collect();
        $notReady = collect();

        foreach ($pdfs as $content) {
            if (! $content->usesFlipbook()) {
                continue;
            }

            $disk   = Storage::disk($content->storage_disk);
            $exists = $content->storage_path && $disk->exists($content->storage_path);

            if (! $exists) {
                $missing->push($content);
            }

            if ($content->flipbookReady()) {
                $ready->push($content);
            } else {
                $notReady->push($content);
            }
        }

        $this->info('PDF upload content: '.$pdfs->count());
        $this->line('  Source file missing on disk : '.$missing->count());
        $this->line('  Page images already generated: '.$ready->count());
        $this->line('  Present but not yet ready    : '.$notReady->count());

        if ($this->option('details')) {
            $this->renderDetails($missing);
        } elseif ($this->option('list')) {
            $this->renderList('Missing source PDF', $missing);
            $this->renderList('Not yet ready', $notReady, showStatus: true);
        }

        return self::SUCCESS;
    }

    /**
     * For each missing row, show where the app expects the file to live and
     * whether anything at all exists at that absolute path — so you can tell a
     * truly-lost file from a mislinked disk/path.
     *
     * @param  \Illuminate\Support\Collection<int, CourseContent>  $rows
     */
    private function renderDetails($rows): void
    {
        if ($rows->isEmpty()) {
            $this->info('No missing source PDFs — nothing to detail.');

            return;
        }

        $this->newLine();
        $this->line('<comment>Missing source PDFs — where each is expected:</comment>');

        $this->table(
            ['ID', 'Title', 'Disk', 'DB path', 'Size', 'Absolute path exists?'],
            $rows->map(function (CourseContent $c) {
                $disk = Storage::disk($c->storage_disk);

                // Resolve the absolute path only for local-style disks; a cloud
                // disk (s3) has no local path to stat.
                $absolute = '—';
                $onDisk   = 'no';
                try {
                    if ($c->storage_path) {
                        $absolute = $disk->path($c->storage_path);
                        $onDisk   = is_file($absolute) ? 'YES (file present!)' : 'no';
                    }
                } catch (\Throwable $e) {
                    $absolute = '(no local path: '.$c->storage_disk.')';
                }

                return [
                    $c->id,
                    \Illuminate\Support\Str::limit($c->title, 32),
                    $c->storage_disk ?: 'null',
                    $c->storage_path ?: 'null',
                    $c->size_bytes ? round($c->size_bytes / 1024, 1).' KB' : 'null',
                    $onDisk,
                ];
            })->all()
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, CourseContent>  $rows
     */
    private function renderList(string $heading, $rows, bool $showStatus = false): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $this->newLine();
        $this->line("<comment>{$heading}:</comment>");

        foreach ($rows as $content) {
            $suffix = $showStatus ? ' ['.($content->pages_status ?: 'none').']' : '';
            $this->line("  #{$content->id}  {$content->title}{$suffix}");
        }
    }
}
