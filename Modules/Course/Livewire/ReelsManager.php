<?php

namespace Modules\Course\Livewire;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseContentWriter;

/**
 * Livewire manager for the "Reels" tab. Reels are course content of type=reel;
 * add / edit / delete without a page reload, reusing CourseContentWriter and the
 * shared Uppy uploader (data-token-prop="rUploadToken").
 */
class ReelsManager extends Component
{
    public int $courseId;
    public ?string $notice = null;

    public bool $showAddReel = false;
    public ?int $editingReelId = null;

    public string $rTitle = '';
    public ?int $rModuleId = null;
    public string $rSource = 'upload';
    public ?string $rVimeoUrl = null;
    public ?string $rUploadToken = null;
    public int $rReleaseDay = 1;

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
    }

    #[Computed]
    public function course(): Course
    {
        return Course::with([
            'modules'          => fn ($q) => $q->orderBy('position'),
            'modules.contents' => fn ($q) => $q->where('type', 'reel')->orderBy('position'),
        ])->findOrFail($this->courseId);
    }

    public function startAddReel(): void
    {
        $this->resetReelFields();
        $this->editingReelId = null;
        $this->rModuleId = $this->course->modules->first()?->id;
        $this->showAddReel = true;
    }

    public function startEditReel(int $reelId): void
    {
        $reel = $this->resolveReel($reelId);

        $this->resetReelFields();
        $this->showAddReel   = false;
        $this->editingReelId = $reel->id;
        $this->rTitle        = $reel->title;
        $this->rModuleId     = $reel->course_module_id;
        $this->rSource       = $reel->source === 'vimeo' ? 'vimeo' : 'upload';
        $this->rVimeoUrl     = $reel->external_url;
        $this->rReleaseDay   = (int) ($reel->release_day ?: 1);
    }

    public function cancelReelForm(): void
    {
        $this->resetReelFields();
        $this->showAddReel = false;
        $this->editingReelId = null;
    }

    public function saveReel(CourseContentWriter $writer): void
    {
        $this->validateReelBase();
        $module = CourseModule::where('course_id', $this->courseId)->findOrFail($this->rModuleId);

        $writer->create($this->course, $module, $this->reelData());

        $this->cancelReelForm();
        unset($this->course);
        $this->notice = 'Reel uploaded.';
    }

    public function updateReel(CourseContentWriter $writer): void
    {
        $reel = $this->resolveReel((int) $this->editingReelId);
        $this->validateReelBase();

        $writer->update($this->course, $reel, $this->reelData());

        $this->cancelReelForm();
        unset($this->course);
        $this->notice = 'Reel updated.';
    }

    public function deleteReel(int $reelId, CourseContentWriter $writer): void
    {
        $writer->delete($this->resolveReel($reelId));

        unset($this->course);
        $this->notice = 'Reel removed.';
    }

    private function validateReelBase(): void
    {
        $this->validate([
            'rTitle'      => ['required', 'string', 'max:255'],
            'rModuleId'   => ['required', Rule::exists('course_modules', 'id')->where('course_id', $this->courseId)],
            'rSource'     => ['required', 'in:upload,vimeo'],
            'rReleaseDay' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [
            'rTitle.required'    => 'Reel title is required.',
            'rModuleId.required' => 'Please choose a module.',
        ]);
    }

    private function reelData(): array
    {
        return [
            'title'        => $this->rTitle,
            'type'         => 'reel',
            'source'       => $this->rSource,
            'summary'      => null,
            'release_day'  => $this->rReleaseDay,
            'language'     => null,
            'body'         => null,
            'vimeo_url'    => $this->rVimeoUrl,
            'upload_token' => $this->rUploadToken,
        ];
    }

    private function resetReelFields(): void
    {
        $this->reset('rTitle', 'rModuleId', 'rSource', 'rVimeoUrl', 'rUploadToken', 'rReleaseDay');
    }

    private function resolveReel(int $reelId): CourseContent
    {
        return CourseContent::where('type', 'reel')
            ->whereHas('module', fn ($q) => $q->where('course_id', $this->courseId))
            ->findOrFail($reelId);
    }

    public function render()
    {
        return view('course::livewire.reels-manager', [
            'course' => $this->course,
        ]);
    }
}
