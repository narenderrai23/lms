<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseContentWriter;
use Modules\Course\Services\FaqImporter;

/**
 * A module's Course FAQ — add/edit/delete the question + answer pairs and
 * bulk-import them from Excel/CSV.
 *
 * Backs the Vue island in resources/js/backend/module-faq (migrated off the
 * full-page Livewire course.faq-manager component).
 *
 * Each FAQ is a typed-text "faq" content row (title = question, body = answer)
 * scoped to the module, so writes still go through the shared CourseContentWriter
 * and imports through FaqImporter::importIntoModule() — this controller only
 * moves the transport, never the rules.
 *
 * Distinct from CourseFaqController, which owns the course-wide FAQ
 * import/export/template endpoints.
 */
class ModuleFaqManagerController extends Controller
{
    /** Render the host page for the island. */
    public function index(int $course, int $module): View
    {
        $courseModel = Course::findOrFail($course);
        $moduleModel = $this->resolveModule($course, $module);

        logUserAccess("Course FAQ | Course: {$course} | Module: {$module}");

        return view('course::backend.module-faq.index', [
            'course' => $courseModel,
            'module' => $moduleModel,
            'payload' => $this->payload($courseModel, $moduleModel),
        ]);
    }

    /** The screen's state as JSON; the island refetches this after every write. */
    public function data(int $course, int $module): JsonResponse
    {
        $courseModel = Course::findOrFail($course);
        $moduleModel = $this->resolveModule($course, $module);

        return response()->json($this->payload($courseModel, $moduleModel));
    }

    public function store(Request $request, CourseContentWriter $writer, int $course, int $module): JsonResponse
    {
        $courseModel = Course::findOrFail($course);
        $moduleModel = $this->resolveModule($course, $module);

        $writer->create($courseModel, $moduleModel, $this->faqData($this->validated($request)));

        return response()->json(['notice' => __('course::text.faq_question_created')]);
    }

    public function update(Request $request, CourseContentWriter $writer, int $course, int $module, int $faq): JsonResponse
    {
        $courseModel = Course::findOrFail($course);
        $this->resolveModule($course, $module);

        $writer->update($courseModel, $this->resolveFaq($module, $faq), $this->faqData($this->validated($request)));

        return response()->json(['notice' => __('course::text.faq_question_updated')]);
    }

    public function destroy(CourseContentWriter $writer, int $course, int $module, int $faq): JsonResponse
    {
        $this->resolveModule($course, $module);

        $writer->delete($this->resolveFaq($module, $faq));

        return response()->json(['notice' => __('course::text.faq_question_deleted')]);
    }

    /**
     * Import FAQs from a spreadsheet. Row-level problems come back as an
     * `importErrors` list (200), not a 422: the importer is atomic, so nothing
     * was written and the admin needs to see every bad row at once.
     */
    public function import(Request $request, FaqImporter $importer, int $course, int $module): JsonResponse
    {
        $moduleModel = $this->resolveModule($course, $module);

        $request->validate(
            ['importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['importFile' => __('course::text.import_file')]
        );

        $result = $importer->importIntoModule($moduleModel, $request->file('importFile'));

        if (! empty($result['errors'])) {
            return response()->json(['importErrors' => array_values($result['errors'])]);
        }

        return response()->json([
            'importErrors' => [],
            'notice' => __('course::text.faq_import_success', ['count' => $result['count']]),
        ]);
    }

    // ── Payload ──────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function payload(Course $course, CourseModule $module): array
    {
        $faqs = $module->contents()->where('type', 'faq')->orderBy('position')->get()
            ->map(fn (CourseContent $f) => [
                'id' => $f->id,
                'question' => $f->title,
                'answer' => (string) $f->body,
                'releaseDay' => (int) ($f->release_day ?: 1),
                'form' => [
                    'question' => $f->title,
                    'answer' => (string) $f->body,
                    'releaseDay' => (int) ($f->release_day ?: 1),
                ],
            ])->values()->all();

        return [
            'course' => ['id' => $course->id, 'title' => $course->title],
            'module' => [
                'id' => $module->id,
                'label' => $module->position.'. '.$module->title,
            ],
            'faqs' => $faqs,
            'urls' => [
                'data' => route('backend.courses.modules.faq.data', [$course->id, $module->id]),
                'store' => route('backend.courses.modules.faq.store', [$course->id, $module->id]),
                // __ID__ is a placeholder the island substitutes.
                'update' => route('backend.courses.modules.faq.update', [$course->id, $module->id, '__ID__']),
                'destroy' => route('backend.courses.modules.faq.destroy', [$course->id, $module->id, '__ID__']),
                'import' => route('backend.courses.modules.faq.import', [$course->id, $module->id]),
                'importTemplate' => route('backend.courses.faq.import-template', $course->id),
                'export' => route('backend.courses.faq.export', $course->id),
                'backToCourse' => route('backend.courses.show', $course->id).'#tab-modules',
            ],
            'labels' => $this->labels(),
        ];
    }

    /**
     * Translated strings for the island — it has no i18n runtime, so everything
     * user-facing has to resolve through course::text here.
     *
     * @return array<string, string>
     */
    private function labels(): array
    {
        $keys = [
            'course_faq', 'back_to_course', 'add_faq_question', 'import_faq', 'export_faq',
            'faq_import_title', 'import_failed_heading', 'import_file', 'import_button',
            'faq_import_help_intro', 'faq_import_help_required', 'faq_import_help_this_module',
            'import_help_atomic', 'import_download_template', 'faq_bank', 'questions',
            'no_faq_yet', 'edit_faq', 'confirm_delete_faq', 'faq_no_answer_text', 'release_day',
            'faq_question', 'faq_question_placeholder', 'faq_answer', 'faq_answer_hint',
            'save_faq', 'manage_faq',
        ];

        $out = [];
        foreach ($keys as $k) {
            $out[$k] = __('course::text.'.$k);
        }

        $out['cancel'] = __('Cancel');
        $out['delete'] = __('Delete');

        return $out;
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /**
     * Same rules and attribute names the Livewire component used, so the
     * messages an admin sees are unchanged.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:20000'],
            'releaseDay' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [], [
            'question' => __('course::text.faq_question'),
            'answer' => __('course::text.faq_answer'),
            'releaseDay' => __('course::text.release_day'),
        ]);
    }

    /**
     * Content-writer payload for a typed-text FAQ item.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function faqData(array $data): array
    {
        return [
            'title' => $data['question'],
            'type' => 'faq',
            'source' => 'text',
            'summary' => null,
            // validate() omits absent nullable keys, so ?? before the ?: default.
            'release_day' => ($data['releaseDay'] ?? null) ?: 1,
            'language' => null,
            'body' => $data['answer'],
            'vimeo_url' => null,
            'upload_token' => null,
        ];
    }

    /** The module must belong to the course in the URL. */
    private function resolveModule(int $course, int $module): CourseModule
    {
        return CourseModule::where('course_id', $course)->findOrFail($module);
    }

    /** The FAQ must be a faq-type content row of the module in the URL. */
    private function resolveFaq(int $module, int $faq): CourseContent
    {
        return CourseContent::where('course_module_id', $module)
            ->where('type', 'faq')
            ->findOrFail($faq);
    }
}
