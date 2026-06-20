<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;

/**
 * Add the "Pico Laser" interactive mind map to every "Basics of Skin Anatomy"
 * module.
 *
 * Run command:
 * php artisan db:seed --class="Modules\\Course\\database\\seeders\\AddPicoLaserMindmapSeeder"
 *
 * The mind map is an interactive (markmap) content item: the outline lives in
 * the `body` column and is rendered client-side as a collapsible, zoomable tree
 * by the portal — there is no uploaded file (source = 'markmap', storage_path
 * stays null). See Modules\Course\Services\MindmapOutline for how the outline is
 * turned into the node tree.
 *
 * Idempotent: re-running updates the existing mind map rather than adding a
 * duplicate (matched by module + type 'mindmap' + title). It is appended to the
 * end of the module's content list on first insert.
 */
class AddPicoLaserMindmapSeeder extends Seeder
{
    /** The module this mind map is attached to. */
    private const MODULE_TITLE = 'Basics of Skin Anatomy';

    /** The mind map content title (also the match key for idempotency). */
    private const CONTENT_TITLE = 'Pico Laser — Mind Map';

    public function run(): void
    {
        $modules = CourseModule::query()
            ->where('title', self::MODULE_TITLE)
            ->get();

        if ($modules->isEmpty()) {
            if (! app()->runningUnitTests()) {
                $this->command?->warn('  • No "'.self::MODULE_TITLE.'" module found — skipped Pico Laser mind map.');
            }

            return;
        }

        $count = 0;

        foreach ($modules as $module) {
            $mindmap = CourseContent::firstOrNew([
                'course_module_id' => $module->id,
                'type'             => 'mindmap',
                'title'            => self::CONTENT_TITLE,
            ]);

            // Append after existing content; only assign a position on first
            // insert so re-runs don't shuffle the module's order.
            if (! $mindmap->exists) {
                $mindmap->position = ((int) $module->contents()->max('position')) + 1;
            }

            $mindmap->fill([
                'summary'      => 'Indications, contraindications, machine handling, and safe-use rules for the Pico Laser.',
                'source'       => 'markmap',
                'body'         => $this->outline(),
                'external_id'  => null,
                'external_url' => null,
                'storage_disk' => 'local',
                'storage_path' => null,
                'mime'         => null,
                'size_bytes'   => null,
                'release_day'  => $mindmap->release_day ?: 1,
                'release_at'   => null,
                'language'     => $module->course->language_default ?? 'en',
            ])->save();

            $count++;
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info("  ✓ Pico Laser mind map added to {$count} \"".self::MODULE_TITLE.'" module(s).');
        }
    }

    /**
     * The Pico Laser outline, transcribed from the source mind map. One node per
     * line; two spaces of indentation per nesting level.
     */
    private function outline(): string
    {
        return <<<'OUTLINE'
        Pico Laser
          Primary Uses
            Pigmentation
            Freckles
            Melasma (Age Spots)
            Carbon Peel Facial
            Mild to Moderate Acne
            Tattoo Removal
              Black Tattoos
              Coloured Tattoos (Red/Yellow)
          What it is NOT for
            Hair Reduction
            Acute Acne (Requires Dermatologist/Medication First)
          Machine Components & Handling
            Filters
              Three Filters (numbered, blank)
              One for Carbon Peel (blank)
              Glass, fragile
              Unique, not available in market
              Keep with Pico Laser tag/keys
            Attachments
              Specific for pigmentation
              532 Attachment: Red/Yellow Tattoos, Mild-Moderate Acne
            Water Management
              ONLY Distilled Water
              NO RO Water
              Measure water photo every 15 days
              Send to Manoj/Sumita for advice
            Handle: Rotate 5 times gently
          Usage Restrictions
            Only by Doctor or Trained Shilpa
            No beauticians
            Do not open machine frequently (fragile glass)
        OUTLINE;
    }
}
