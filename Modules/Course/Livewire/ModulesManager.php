<?php

namespace Modules\Course\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\Course\Jobs\ConvertPdfToImages;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseContentWriter;
use Modules\Course\Services\CourseModuleWriter;
use Modules\Course\Services\FaqImporter;

/**
 * Livewire manager for the "Modules & Content" tab of the admin course page.
 *
 * Creates / edits / deletes modules and their content WITHOUT a page reload.
 * Drag-reorder (Sortable) and the chunked Uppy upload keep their existing JS —
 * the completed upload's token is pushed into $cUploadToken from JS.
 *
 * Single-active-form model: at most one module-edit / content-add / content-edit
 * form is open at a time, so there is a single set of content fields and a
 * single Uppy instance to manage.
 *
 * Shared by both page shells (Version 2: embedded in show.blade.php; Version 1:
 * inside the full-page CourseShow component).
 */
class ModulesManager extends Component
{
    use WithFileUploads;

    public int $courseId;

    /** Inline success feedback (rendered inside the component, since the layout
     *  flash include does not re-render on an in-place Livewire update). */
    public ?string $notice = null;

    // --- Add module -------------------------------------------------------
    public bool $showAddModule = false;
    public string $mTitle = '';
    public string $mKind = 'theory';
    public ?string $mSummary = null;
    public bool $mApproval = false;

    // --- Edit module ------------------------------------------------------
    public ?int $editingModuleId = null;
    public string $emTitle = '';
    public string $emKind = 'theory';
    public ?string $emSummary = null;
    public bool $emApproval = false;

    // --- Add / edit content (shared field set — one form open at a time) ---
    public ?int $addingContentModuleId = null;
    public ?int $editingContentId = null;
    public string $cTitle = '';
    public string $cType = 'video';
    public string $cSource = 'upload';
    public ?string $cSummary = null;
    public int $cReleaseDay = 1;
    public ?string $cBody = null;
    public ?string $cVimeoUrl = null;
    public ?string $cUploadToken = null;

    // --- FAQ bulk import (Excel / CSV) ------------------------------------
    public bool $showFaqImport = false;
    public $faqImportFile = null;
    /** @var array<int, string> */
    public array $faqImportErrors = [];

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
    }

    // ---------------------------------------------------------------------
    // Data
    // ---------------------------------------------------------------------
    #[Computed]
    public function course(): Course
    {
        return Course::with([
            'modules'          => fn ($q) => $q->orderBy('position'),
            'modules.contents' => fn ($q) => $q->orderBy('position'),
            'modules.quiz'     => fn ($q) => $q->withCount('questions'),
        ])->findOrFail($this->courseId);
    }

    // ---------------------------------------------------------------------
    // Modules
    // ---------------------------------------------------------------------
    public function saveModule(CourseModuleWriter $writer): void
    {
        $data = $this->validate([
            'mTitle'   => ['required', 'string', 'max:255'],
            'mKind'    => ['required', 'in:theory,practical,live,assessment'],
            'mSummary' => ['nullable', 'string', 'max:1000'],
        ], [
            'mTitle.required' => 'Module title is required.',
            'mKind.in'        => 'Please select a valid module kind.',
        ]);

        $writer->create($this->course, [
            'title'                     => $data['mTitle'],
            'summary'                   => $data['mSummary'] ?? null,
            'kind'                      => $data['mKind'],
            'requires_trainer_approval' => $this->mApproval,
        ]);

        $this->reset('mTitle', 'mKind', 'mSummary', 'mApproval', 'showAddModule');
        unset($this->course);
        $this->notice = 'Module added to course.';
    }

    public function startEditModule(int $moduleId): void
    {
        $module = $this->resolveModule($moduleId);

        $this->editingModuleId = $module->id;
        $this->emTitle         = $module->title;
        $this->emKind          = $module->kind;
        $this->emSummary       = $module->summary;
        $this->emApproval      = (bool) $module->requires_trainer_approval;
    }

    public function cancelEditModule(): void
    {
        $this->reset('editingModuleId', 'emTitle', 'emKind', 'emSummary', 'emApproval');
    }

    public function updateModule(CourseModuleWriter $writer): void
    {
        $module = $this->resolveModule((int) $this->editingModuleId);

        $data = $this->validate([
            'emTitle'   => ['required', 'string', 'max:255'],
            'emKind'    => ['required', 'in:theory,practical,live,assessment'],
            'emSummary' => ['nullable', 'string', 'max:1000'],
        ], [
            'emTitle.required' => 'Module title is required.',
            'emKind.in'        => 'Please select a valid module kind.',
        ]);

        $writer->update($module, [
            'title'                     => $data['emTitle'],
            'summary'                   => $data['emSummary'] ?? null,
            'kind'                      => $data['emKind'],
            'requires_trainer_approval' => $this->emApproval,
        ]);

        $this->cancelEditModule();
        unset($this->course);
        $this->notice = 'Module updated.';
    }

    public function deleteModule(int $moduleId, CourseModuleWriter $writer): void
    {
        $writer->delete($this->resolveModule($moduleId));

        unset($this->course);
        $this->notice = 'Module removed.';
    }

    // ---------------------------------------------------------------------
    // Content
    // ---------------------------------------------------------------------
    public function startAddContent(int $moduleId): void
    {
        $this->resetContentFields();
        $this->addingContentModuleId = $moduleId;
        $this->editingContentId = null;
    }

    public function startEditContent(int $contentId): void
    {
        $content = $this->resolveContent($contentId);

        $this->resetContentFields();
        $this->editingContentId      = $content->id;
        $this->addingContentModuleId = null;

        $this->cTitle      = $content->title;
        $this->cType       = $content->type;
        $this->cSource     = $content->source;
        $this->cSummary    = $content->summary;
        $this->cReleaseDay = (int) ($content->release_day ?: 1);
        $this->cBody       = $content->body;
        $this->cVimeoUrl   = $content->external_url;
    }

    public function cancelContentForm(): void
    {
        $this->resetContentFields();
        $this->addingContentModuleId = null;
        $this->editingContentId = null;
    }

    public function saveContent(CourseContentWriter $writer): void
    {
        $module = $this->resolveModule((int) $this->addingContentModuleId);

        $this->validateContentBase();

        $writer->create($this->course, $module, $this->contentData());

        $this->cancelContentForm();
        unset($this->course);
        $this->notice = 'Content uploaded.';
    }

    public function updateContent(CourseContentWriter $writer): void
    {
        $content = $this->resolveContent((int) $this->editingContentId);

        $this->validateContentBase();

        $writer->update($this->course, $content, $this->contentData());

        $this->cancelContentForm();
        unset($this->course);
        $this->notice = 'Content updated.';
    }

    public function deleteContent(int $contentId, CourseContentWriter $writer): void
    {
        $writer->delete($this->resolveContent($contentId));

        unset($this->course);
        $this->notice = 'Content removed.';
    }

    /**
     * (Re)generate the flipbook page images for an uploaded PDF content.
     *
     * Queues the conversion off the request (large documents can take a while)
     * and marks the row "pending" so the status badge reflects that work is in
     * flight. Mirrors what CourseContentWriter does after a PDF upload, so the
     * admin can backfill an old PDF or re-run a conversion that failed without
     * touching the CLI.
     */
    public function regenerateFlipbook(int $contentId): void
    {
        $content = $this->resolveContent($contentId);

        if (! $content->usesFlipbook()) {
            $this->notice = __('course::text.flipbook_not_pdf');

            return;
        }

        $content->update(['pages_status' => 'pending']);
        ConvertPdfToImages::dispatch($content->id);

        unset($this->course);
        $this->notice = __('course::text.flipbook_queued');
    }

    // ---------------------------------------------------------------------
    // FAQ bulk import (Excel / CSV)
    // ---------------------------------------------------------------------
    public function startFaqImport(): void
    {
        $this->reset('faqImportFile', 'faqImportErrors');
        $this->showAddModule = false;
        $this->showFaqImport = true;
    }

    public function cancelFaqImport(): void
    {
        $this->reset('faqImportFile', 'faqImportErrors');
        $this->showFaqImport = false;
    }

    public function importFaq(FaqImporter $importer): void
    {
        $this->validate(
            ['faqImportFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['faqImportFile' => __('course::text.import_file')]
        );

        $result = $importer->import($this->course, $this->faqImportFile);

        if (! empty($result['errors'])) {
            $this->faqImportErrors = $result['errors'];

            return;
        }

        $this->faqImportErrors = [];
        $this->reset('faqImportFile');
        $this->showFaqImport = false;
        unset($this->course);
        $this->notice = __('course::text.faq_import_success', ['count' => $result['count']]);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------
    private function validateContentBase(): void
    {
        $this->validate([
            'cTitle'      => ['required', 'string', 'max:255'],
            'cType'       => ['required', 'in:video,reel,audio,pdf,mindmap,faq'],
            'cSource'     => ['required', 'in:upload,vimeo,markmap,text'],
            'cSummary'    => ['nullable', 'string', 'max:1000'],
            'cReleaseDay' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [
            'cTitle.required' => 'Content title is required.',
            'cType.in'        => 'Please select a valid content type.',
            'cSource.in'      => 'Please select a valid content source.',
        ]);
    }

    private function contentData(): array
    {
        return [
            'title'        => $this->cTitle,
            'type'         => $this->cType,
            'source'       => $this->cSource,
            'summary'      => $this->cSummary,
            'release_day'  => $this->cReleaseDay,
            'language'     => null,
            'body'         => $this->cBody,
            'vimeo_url'    => $this->cVimeoUrl,
            'upload_token' => $this->cUploadToken,
        ];
    }

    private function resetContentFields(): void
    {
        $this->reset(
            'cTitle', 'cType', 'cSource', 'cSummary', 'cReleaseDay',
            'cBody', 'cVimeoUrl', 'cUploadToken'
        );
    }

    /** Resolve a module scoped to this course (404 on a foreign/unknown id). */
    private function resolveModule(int $moduleId): CourseModule
    {
        return CourseModule::where('course_id', $this->courseId)->findOrFail($moduleId);
    }

    /** Resolve a content scoped to this course (404 on a foreign/unknown id). */
    private function resolveContent(int $contentId): CourseContent
    {
        return CourseContent::whereHas('module', fn ($q) => $q->where('course_id', $this->courseId))
            ->findOrFail($contentId);
    }

    public function render()
    {
        return view('course::livewire.modules-manager', [
            'course'      => $this->course,
            'module_name' => 'courses',
        ]);
    }
}
