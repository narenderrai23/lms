<?php

namespace Modules\Course\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseContentWriter;
use Modules\Course\Services\FaqImporter;

/**
 * Full-page Livewire manager for a module's FAQ — add / edit / delete the
 * question + answer pairs and bulk-import them from Excel/CSV, all without a
 * page reload. Mirrors the Assessment Test {@see QuestionsManager}: the
 * "Modules & Content" tab links here from each module's "Course FAQ" bar.
 *
 * Each FAQ is a typed-text "faq" content row (title = question, body = answer)
 * scoped to the module, so writes go through the shared CourseContentWriter and
 * the imports through {@see FaqImporter::importIntoModule()}.
 *
 * Single-active-form model: one add/edit form open at a time.
 */
class FaqManager extends Component
{
    use WithFileUploads;

    public int $courseId;

    public int $moduleId;

    public ?string $notice = null;

    // ── Add / edit FAQ form ──────────────────────────────────────────────
    public bool $showAddForm = false;

    public ?int $editingFaqId = null;

    public string $question = '';

    public string $answer = '';

    public int $releaseDay = 1;

    // ── Import ───────────────────────────────────────────────────────────
    public bool $showImportForm = false;

    public $importFile = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public function mount(int $course, int $module): void
    {
        $this->courseId = $course;
        $this->moduleId = $module;

        // The scoped findOrFail 404s if the module isn't in this course.
        $this->module();

        logUserAccess("Course FAQ (Livewire) | Course: {$course} | Module: {$module}");
    }

    #[Computed]
    public function course(): Course
    {
        return Course::findOrFail($this->courseId);
    }

    #[Computed]
    public function module(): CourseModule
    {
        return CourseModule::where('course_id', $this->courseId)->findOrFail($this->moduleId);
    }

    /** The module's FAQ items, in display order. */
    #[Computed]
    public function faqs()
    {
        return $this->module->contents()->where('type', 'faq')->orderBy('position')->get();
    }

    // ── FAQ CRUD ─────────────────────────────────────────────────────────

    public function startAdd(): void
    {
        $this->resetForm();
        $this->editingFaqId = null;
        $this->showImportForm = false;
        $this->showAddForm = true;
    }

    public function startEdit(int $faqId): void
    {
        $faq = $this->resolveFaq($faqId);

        $this->resetForm();
        $this->showAddForm = false;
        $this->showImportForm = false;
        $this->editingFaqId = $faq->id;
        $this->question = $faq->title;
        $this->answer = (string) $faq->body;
        $this->releaseDay = (int) ($faq->release_day ?: 1);
    }

    public function cancelForm(): void
    {
        $this->resetForm();
        $this->showAddForm = false;
        $this->editingFaqId = null;
    }

    public function saveFaq(CourseContentWriter $writer): void
    {
        $this->validateFaq();

        $writer->create($this->course, $this->module, $this->faqData());

        $this->cancelForm();
        unset($this->faqs);
        $this->notice = __('course::text.faq_question_created');
    }

    public function updateFaq(CourseContentWriter $writer): void
    {
        $faq = $this->resolveFaq((int) $this->editingFaqId);

        $this->validateFaq();

        $writer->update($this->course, $faq, $this->faqData());

        $this->cancelForm();
        unset($this->faqs);
        $this->notice = __('course::text.faq_question_updated');
    }

    public function deleteFaq(int $faqId, CourseContentWriter $writer): void
    {
        $writer->delete($this->resolveFaq($faqId));

        unset($this->faqs);
        $this->notice = __('course::text.faq_question_deleted');
    }

    // ── Bulk import ──────────────────────────────────────────────────────

    public function startImport(): void
    {
        $this->reset('importFile', 'importErrors');
        $this->showAddForm = false;
        $this->showImportForm = true;
    }

    public function cancelImport(): void
    {
        $this->reset('importFile', 'importErrors');
        $this->showImportForm = false;
    }

    public function import(FaqImporter $importer): void
    {
        $this->validate(
            ['importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['importFile' => __('course::text.import_file')]
        );

        $result = $importer->importIntoModule($this->module, $this->importFile);

        if (! empty($result['errors'])) {
            $this->importErrors = $result['errors'];

            return;
        }

        $this->importErrors = [];
        $this->reset('importFile');
        $this->showImportForm = false;
        unset($this->faqs);
        $this->notice = __('course::text.faq_import_success', ['count' => $result['count']]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function validateFaq(): void
    {
        $this->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:20000'],
            'releaseDay' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [], [
            'question' => __('course::text.faq_question'),
            'answer' => __('course::text.faq_answer'),
            'releaseDay' => __('course::text.release_day'),
        ]);
    }

    /** Content-writer payload for a typed-text FAQ item. */
    private function faqData(): array
    {
        return [
            'title' => $this->question,
            'type' => 'faq',
            'source' => 'text',
            'summary' => null,
            'release_day' => $this->releaseDay,
            'language' => null,
            'body' => $this->answer,
            'vimeo_url' => null,
            'upload_token' => null,
        ];
    }

    private function resetForm(): void
    {
        $this->reset('question', 'answer', 'releaseDay');
    }

    /** Resolve a FAQ content scoped to this module (404 on a foreign/unknown id). */
    private function resolveFaq(int $faqId): CourseContent
    {
        return CourseContent::where('course_module_id', $this->moduleId)
            ->where('type', 'faq')
            ->findOrFail($faqId);
    }

    public function render()
    {
        return view('course::livewire.faq-manager', [
            'course' => $this->course,
            'module' => $this->module,
            'faqs' => $this->faqs,
        ])->extends('backend.layouts.app')->section('content')->title(__('course::text.manage_faq'));
    }
}
