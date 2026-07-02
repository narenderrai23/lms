<?php

namespace Modules\Course\Livewire;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Course;

/**
 * Livewire manager for the "Assessment Tests" (quizzes) tab — create / edit /
 * delete quizzes without a page reload. Question-bank management stays on its
 * own page. Single-active-form model (one add/edit form open at a time).
 */
class AssessmentsManager extends Component
{
    public int $courseId;

    public ?string $notice = null;

    public bool $showAddQuiz = false;

    public ?int $editingQuizId = null;

    // Shared quiz field set (add + edit).
    public string $qTitle = '';

    public ?int $qModuleId = null;

    public int $qPass = 70;

    public ?int $qQuestionCount = null;

    public ?int $qTimeLimit = null;

    public ?string $qInstructions = null;

    public bool $qPublished = true;

    public bool $qShuffleQ = true;

    public bool $qShuffleO = true;

    public function mount(int $courseId): void
    {
        $this->courseId = $courseId;
    }

    #[Computed]
    public function course(): Course
    {
        return Course::with([
            'modules' => fn ($q) => $q->orderBy('position'),
            'modules.quiz' => fn ($q) => $q->withCount('questions'),
            'quizzes' => fn ($q) => $q->withCount('questions'),
        ])->findOrFail($this->courseId);
    }

    public function startAddQuiz(): void
    {
        $this->resetQuizFields();
        $this->editingQuizId = null;
        $this->showAddQuiz = true;
        $this->dispatch('open-quiz-modal');
    }

    /**
     * Open the create form with a module preselected — triggered by the per-module
     * "Add Assessment Test" button in the modules tab (via the 'open-add-assessment'
     * browser event). The module is guaranteed to have no quiz yet (that button
     * only renders for modules without one), so it's a valid scope option.
     */
    #[On('open-add-assessment')]
    public function openAddForModule($moduleId = null): void
    {
        $this->startAddQuiz();

        if ($moduleId) {
            $this->qModuleId = (int) $moduleId;
        }
    }

    public function startEditQuiz(int $quizId): void
    {
        $quiz = $this->resolveQuiz($quizId);

        $this->resetQuizFields();
        $this->showAddQuiz = false;
        $this->editingQuizId = $quiz->id;
        $this->qTitle = $quiz->title;
        $this->qModuleId = $quiz->course_module_id;
        $this->qPass = (int) $quiz->pass_percentage;
        $this->qQuestionCount = $quiz->question_count;
        $this->qTimeLimit = $quiz->time_limit_minutes;
        $this->qInstructions = $quiz->instructions;
        $this->qPublished = (bool) $quiz->is_published;
        $this->qShuffleQ = (bool) $quiz->shuffle_questions;
        $this->qShuffleO = (bool) $quiz->shuffle_options;
        $this->dispatch('open-quiz-modal');
    }

    public function cancelQuizForm(): void
    {
        $this->resetQuizFields();
        $this->showAddQuiz = false;
        $this->editingQuizId = null;
    }

    public function saveQuiz(): void
    {
        $data = $this->validatedQuiz();

        $this->course->quizzes()->create($data);

        $this->cancelQuizForm();
        unset($this->course);
        $this->notice = __('course::text.quiz_created');
        $this->dispatch('close-quiz-modal');
    }

    public function updateQuiz(): void
    {
        $quiz = $this->resolveQuiz((int) $this->editingQuizId);

        $quiz->update($this->validatedQuiz());

        $this->cancelQuizForm();
        unset($this->course);
        $this->notice = __('course::text.quiz_updated');
        $this->dispatch('close-quiz-modal');
    }

    public function deleteQuiz(int $quizId): void
    {
        $this->resolveQuiz($quizId)->delete();

        unset($this->course);
        $this->notice = __('course::text.quiz_deleted');
    }

    private function validatedQuiz(): array
    {
        $this->validate([
            'qTitle' => ['required', 'string', 'max:255'],
            'qModuleId' => [
                'nullable',
                Rule::exists('course_modules', 'id')->where('course_id', $this->courseId),
                Rule::unique('module_assessments', 'course_module_id')
                    ->ignore($this->editingQuizId)
                    ->whereNull('deleted_at'),
            ],
            'qInstructions' => ['nullable', 'string'],
            'qPass' => ['required', 'integer', 'min:0', 'max:100'],
            'qTimeLimit' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'qQuestionCount' => ['nullable', 'integer', 'min:1'],
        ], [
            'qTitle.required' => 'Assessment test title is required.',
        ]);

        return [
            'title' => $this->qTitle,
            'course_module_id' => $this->qModuleId ?: null,
            'instructions' => $this->qInstructions,
            'pass_percentage' => $this->qPass,
            'time_limit_minutes' => $this->qTimeLimit ?: null,
            'question_count' => $this->qQuestionCount ?: null,
            'shuffle_questions' => $this->qShuffleQ,
            'shuffle_options' => $this->qShuffleO,
            'is_published' => $this->qPublished,
        ];
    }

    private function resetQuizFields(): void
    {
        $this->reset(
            'qTitle', 'qModuleId', 'qPass', 'qQuestionCount', 'qTimeLimit',
            'qInstructions', 'qPublished', 'qShuffleQ', 'qShuffleO'
        );
    }

    private function resolveQuiz(int $quizId): ModuleAssessment
    {
        return ModuleAssessment::where('course_id', $this->courseId)->findOrFail($quizId);
    }

    public function render()
    {
        return view('course::livewire.assessments-manager', [
            'course' => $this->course,
        ]);
    }
}
