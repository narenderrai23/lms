<?php

namespace Modules\Course\Livewire;

use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\Assessment\Jobs\TranslateAssessmentQuestion;
use Modules\Assessment\Models\AssessmentQuestion;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Services\AssessmentQuestionImporter;
use Modules\Course\Models\Course;

/**
 * Full-page Livewire manager for a quiz's question bank — add / edit / delete
 * questions, bulk-import from Excel/CSV, and review/override the per-language
 * translations, all without a page reload. Replaces the controller-rendered
 * assessment::backend.course-assessments.questions page.
 *
 * Single-active-form model: one question add/edit form and one translation edit
 * open at a time. Question writes fire the translation observer automatically.
 */
class QuestionsManager extends Component
{
    use WithFileUploads;

    public int $courseId;

    public int $quizId;

    public ?string $notice = null;

    // ── Add / edit question form ─────────────────────────────────────────
    public bool $showAddForm = false;

    public ?int $editingQuestionId = null;

    public string $question = '';

    public string $optionA = '';

    public string $optionB = '';

    public string $optionC = '';

    public string $optionD = '';

    public string $correctOption = 'A';

    public ?string $topic = null;

    public ?string $difficulty = null;

    public ?string $explanation = null;

    // ── Import ───────────────────────────────────────────────────────────
    public bool $showImportForm = false;

    public $importFile = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    // ── Translation edit (one locale at a time) ──────────────────────────
    public ?int $txQuestionId = null;

    public ?string $txLocale = null;

    public string $txQuestion = '';

    public string $txOptionA = '';

    public string $txOptionB = '';

    public string $txOptionC = '';

    public string $txOptionD = '';

    public ?string $txExplanation = null;

    public function mount(int $course, int $quiz): void
    {
        $this->courseId = $course;
        $this->quizId = $quiz;

        // The scoped findOrFail 404s if the quiz isn't in this course.
        $this->quiz();

        logUserAccess("Quiz Questions (Livewire) | Course: {$course} | Quiz: {$quiz}");
    }

    #[Computed]
    public function course(): Course
    {
        return Course::findOrFail($this->courseId);
    }

    #[Computed]
    public function quiz(): ModuleAssessment
    {
        return ModuleAssessment::with(['module', 'questions.translations'])
            ->where('course_id', $this->courseId)
            ->findOrFail($this->quizId);
    }

    /**
     * Every Assessment Test in this course, for the header switcher. Module
     * quizzes first, the course-level (Final Exam) last — same order as the
     * student/admin listings.
     */
    #[Computed]
    public function courseQuizzes()
    {
        return ModuleAssessment::with('module')
            ->withCount('questions')
            ->where('course_id', $this->courseId)
            ->orderByRaw('course_module_id is null')
            ->orderBy('course_module_id')
            ->get();
    }

    /**
     * Switch the manager to another Assessment Test of the same course, in place
     * (no page reload). Scoped to $courseId so a tampered id can't reach another
     * course's quiz; all transient form state is cleared so nothing leaks across.
     */
    public function switchQuiz(int $quizId): void
    {
        $target = ModuleAssessment::where('course_id', $this->courseId)->findOrFail($quizId);

        if ($target->id === $this->quizId) {
            return;
        }

        $this->cancelForm();
        $this->cancelImport();
        $this->cancelTranslation();
        $this->notice = null;

        $this->quizId = $target->id;
        unset($this->quiz); // bust the computed cache so the new quiz renders now

        logUserAccess("Quiz Questions (Livewire) switch | Course: {$this->courseId} | Quiz: {$this->quizId}");
    }

    // ── Question CRUD ────────────────────────────────────────────────────

    public function startAdd(): void
    {
        $this->resetForm();
        $this->editingQuestionId = null;
        $this->showAddForm = true;
    }

    public function startEdit(int $questionId): void
    {
        $q = $this->resolveQuestion($questionId);

        $this->resetForm();
        $this->showAddForm = false;
        $this->editingQuestionId = $q->id;
        $this->question = $q->question;
        $this->optionA = $q->option_a;
        $this->optionB = $q->option_b;
        $this->optionC = $q->option_c;
        $this->optionD = $q->option_d;
        $this->correctOption = $q->correct_option;
        $this->topic = $q->topic;
        $this->difficulty = $q->difficulty;
        $this->explanation = $q->explanation;
    }

    public function cancelForm(): void
    {
        $this->resetForm();
        $this->showAddForm = false;
        $this->editingQuestionId = null;
    }

    public function saveQuestion(): void
    {
        $data = $this->validatedQuestion();
        $data['position'] = (int) $this->quiz->questions()->max('position') + 1;

        $this->quiz->questions()->create($data);

        $this->cancelForm();
        unset($this->quiz);
        $this->notice = __('course::text.question_created');
    }

    public function updateQuestion(): void
    {
        $q = $this->resolveQuestion((int) $this->editingQuestionId);

        $q->update($this->validatedQuestion());

        $this->cancelForm();
        unset($this->quiz);
        $this->notice = __('course::text.question_updated');
    }

    public function deleteQuestion(int $questionId): void
    {
        $this->resolveQuestion($questionId)->delete();

        unset($this->quiz);
        $this->notice = __('course::text.question_deleted');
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

    public function import(AssessmentQuestionImporter $importer): void
    {
        $this->validate(
            ['importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['importFile' => __('course::text.import_file')]
        );

        $result = $importer->import($this->quiz, $this->importFile);

        if (! empty($result['errors'])) {
            $this->importErrors = $result['errors'];

            return;
        }

        $this->importErrors = [];
        $this->reset('importFile');
        unset($this->quiz);
        $this->notice = __('course::text.import_success', ['count' => $result['count']]);
    }

    // ── Translations ─────────────────────────────────────────────────────

    public function startEditTranslation(int $questionId, string $locale): void
    {
        $this->guardLocale($locale);
        $q = $this->resolveQuestion($questionId)->load('translations');
        $t = $q->translationFor($locale);

        $this->txQuestionId = $q->id;
        $this->txLocale = $locale;
        $this->txQuestion = $t->question ?? '';
        $this->txOptionA = $t->option_a ?? '';
        $this->txOptionB = $t->option_b ?? '';
        $this->txOptionC = $t->option_c ?? '';
        $this->txOptionD = $t->option_d ?? '';
        $this->txExplanation = $t->explanation ?? null;
    }

    public function cancelTranslation(): void
    {
        $this->reset(
            'txQuestionId', 'txLocale', 'txQuestion',
            'txOptionA', 'txOptionB', 'txOptionC', 'txOptionD', 'txExplanation'
        );
    }

    public function saveTranslation(): void
    {
        $this->guardLocale((string) $this->txLocale);
        $q = $this->resolveQuestion((int) $this->txQuestionId);

        $this->validate([
            'txQuestion' => ['required', 'string'],
            'txOptionA' => ['required', 'string'],
            'txOptionB' => ['required', 'string'],
            'txOptionC' => ['required', 'string'],
            'txOptionD' => ['required', 'string'],
            'txExplanation' => ['nullable', 'string'],
        ]);

        $q->translations()->updateOrCreate(
            ['locale' => $this->txLocale],
            [
                'question' => $this->txQuestion,
                'option_a' => $this->txOptionA,
                'option_b' => $this->txOptionB,
                'option_c' => $this->txOptionC,
                'option_d' => $this->txOptionD,
                'explanation' => $this->txExplanation ?: null,
                'source_hash' => $q->sourceHash(),
                'edited_by_admin' => true,
                'status' => 'done',
            ]
        );

        $this->cancelTranslation();
        unset($this->quiz);
        $this->notice = __('course::text.translation_saved');
    }

    /**
     * Re-translate one locale (or all when null), forced. Runs synchronously so
     * the admin sees the fresh translation the moment the action returns — no
     * queue worker and no manual page refresh needed. The auto-translate on
     * question save stays queued; only this on-demand button is inline.
     */
    public function retranslate(int $questionId, ?string $locale = null): void
    {
        if ($locale !== null) {
            $this->guardLocale($locale);
        }

        $this->resolveQuestion($questionId); // guard: belongs to this quiz

        try {
            TranslateAssessmentQuestion::dispatchSync($questionId, $locale ? [$locale] : null, true);
            $this->notice = __('course::text.translation_updated');

            // If a locale's edit panel is open and we just refreshed it, reload the
            // form fields so the textareas show the new machine translation.
            if ($this->txQuestionId === $questionId && $this->txLocale
                && ($locale === null || $locale === $this->txLocale)) {
                $this->startEditTranslation($questionId, $this->txLocale);
            }
        } catch (\Throwable $e) {
            // handle() already marked the affected locale row 'failed'; surface it.
            report($e);
            $this->notice = __('course::text.translation_failed_notice');
        }

        unset($this->quiz); // bust the computed cache so the new text renders now
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function validatedQuestion(): array
    {
        $this->validate([
            'question' => ['required', 'string'],
            'optionA' => ['required', 'string'],
            'optionB' => ['required', 'string'],
            'optionC' => ['required', 'string'],
            'optionD' => ['required', 'string'],
            'correctOption' => ['required', 'in:A,B,C,D'],
            'topic' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', 'in:E,M,H'],
            'explanation' => ['nullable', 'string'],
        ]);

        return [
            'question' => $this->question,
            'option_a' => $this->optionA,
            'option_b' => $this->optionB,
            'option_c' => $this->optionC,
            'option_d' => $this->optionD,
            'correct_option' => $this->correctOption,
            'topic' => $this->topic ?: null,
            'difficulty' => $this->difficulty ?: null,
            'explanation' => $this->explanation ?: null,
        ];
    }

    private function resetForm(): void
    {
        $this->reset(
            'question', 'optionA', 'optionB', 'optionC', 'optionD',
            'correctOption', 'topic', 'difficulty', 'explanation'
        );
        $this->correctOption = 'A';
    }

    private function resolveQuestion(int $questionId): AssessmentQuestion
    {
        return AssessmentQuestion::where('module_assessment_id', $this->quizId)->findOrFail($questionId);
    }

    private function guardLocale(string $locale): void
    {
        abort_unless(
            in_array($locale, (array) config('assessment.translation.locales', []), true),
            404
        );
    }

    public function render()
    {
        return view('course::livewire.questions-manager', [
            'course' => $this->course,
            'quiz' => $this->quiz,
        ])->extends('backend.layouts.app')->section('content')->title(__('course::text.manage_questions'));
    }
}
