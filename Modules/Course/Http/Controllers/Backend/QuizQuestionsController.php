<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Assessment\Jobs\TranslateAssessmentQuestion;
use Modules\Assessment\Models\AssessmentQuestion;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Services\AssessmentQuestionImporter;
use Modules\Course\Models\Course;
use Modules\Language\Models\Language;
use Throwable;

/**
 * A quiz's question bank — add/edit/delete questions, bulk-import from
 * Excel/CSV, and review or override the per-language translations.
 *
 * Backs the Vue island in resources/js/backend/quiz-questions (migrated off the
 * full-page Livewire course.questions-manager component).
 *
 * Every route is behind `can:edit_courses`, and each quiz/question lookup is
 * scoped to the course/quiz in the URL — a tampered id 404s rather than reaching
 * another course's bank.
 */
class QuizQuestionsController extends Controller
{
    /** Render the host page for the island. */
    public function index(int $course, int $quiz): View
    {
        $courseModel = Course::findOrFail($course);
        $quizModel = $this->resolveQuiz($course, $quiz);

        logUserAccess("Quiz Questions | Course: {$course} | Quiz: {$quiz}");

        return view('course::backend.quiz-questions.index', [
            'course' => $courseModel,
            'quiz' => $quizModel,
            'payload' => $this->payload($courseModel, $quizModel),
        ]);
    }

    /**
     * The whole screen's state as JSON. The island refetches this after every
     * mutation instead of patching locally — question writes fire the translation
     * observer server-side, so the badges/panels can change in ways the client
     * cannot predict.
     */
    public function data(int $course, int $quiz): JsonResponse
    {
        $courseModel = Course::findOrFail($course);
        $quizModel = $this->resolveQuiz($course, $quiz);

        return response()->json($this->payload($courseModel, $quizModel));
    }

    // ── Question CRUD ────────────────────────────────────────────────────

    public function store(Request $request, int $course, int $quiz): JsonResponse
    {
        $quizModel = $this->resolveQuiz($course, $quiz);

        $data = $this->validatedQuestion($request);
        $data['position'] = (int) $quizModel->questions()->max('position') + 1;

        $quizModel->questions()->create($data);

        return response()->json(['notice' => __('course::text.question_created')]);
    }

    public function update(Request $request, int $course, int $quiz, int $question): JsonResponse
    {
        $this->resolveQuiz($course, $quiz);

        $this->resolveQuestion($quiz, $question)->update($this->validatedQuestion($request));

        return response()->json(['notice' => __('course::text.question_updated')]);
    }

    public function destroy(int $course, int $quiz, int $question): JsonResponse
    {
        $this->resolveQuiz($course, $quiz);

        $this->resolveQuestion($quiz, $question)->delete();

        return response()->json(['notice' => __('course::text.question_deleted')]);
    }

    // ── Bulk import ──────────────────────────────────────────────────────

    /**
     * Import questions from a spreadsheet. Row-level problems come back as an
     * `importErrors` list (200), not a 422: the importer is atomic, so the file
     * was rejected as a whole and the admin needs to see every bad row at once.
     */
    public function import(Request $request, AssessmentQuestionImporter $importer, int $course, int $quiz): JsonResponse
    {
        $quizModel = $this->resolveQuiz($course, $quiz);

        $request->validate(
            ['importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['importFile' => __('course::text.import_file')]
        );

        $result = $importer->import($quizModel, $request->file('importFile'));

        if (! empty($result['errors'])) {
            return response()->json(['importErrors' => array_values($result['errors'])]);
        }

        return response()->json([
            'importErrors' => [],
            'notice' => __('course::text.import_success', ['count' => $result['count']]),
        ]);
    }

    // ── Translations ─────────────────────────────────────────────────────

    public function saveTranslation(Request $request, int $course, int $quiz, int $question, string $locale): JsonResponse
    {
        $this->resolveQuiz($course, $quiz);
        $this->guardLocale($locale);

        $q = $this->resolveQuestion($quiz, $question);

        $data = $request->validate([
            'question' => ['required', 'string'],
            'option_a' => ['required', 'string'],
            'option_b' => ['required', 'string'],
            'option_c' => ['required', 'string'],
            'option_d' => ['required', 'string'],
            'explanation' => ['nullable', 'string'],
        ]);

        $q->translations()->updateOrCreate(
            ['locale' => $locale],
            [
                'question' => $data['question'],
                'option_a' => $data['option_a'],
                'option_b' => $data['option_b'],
                'option_c' => $data['option_c'],
                'option_d' => $data['option_d'],
                // ?? not ?: — validate() omits nullable keys the client never sent,
                // so the array access itself would warn.
                'explanation' => ($data['explanation'] ?? null) ?: null,
                'source_hash' => $q->sourceHash(),
                'edited_by_admin' => true,
                'status' => 'done',
            ]
        );

        return response()->json(['notice' => __('course::text.translation_saved')]);
    }

    /**
     * Force a re-translate of one question — a single locale, or all when none is
     * given. Runs synchronously so the admin sees the result immediately; the
     * auto-translate on question save stays queued.
     */
    public function retranslate(Request $request, int $course, int $quiz, int $question): JsonResponse
    {
        $this->resolveQuiz($course, $quiz);

        $locale = $request->input('locale');
        if ($locale !== null) {
            $this->guardLocale((string) $locale);
        }

        $this->resolveQuestion($quiz, $question); // guard: belongs to this quiz

        try {
            TranslateAssessmentQuestion::dispatchSync($question, $locale ? [$locale] : null, true);
        } catch (Throwable $e) {
            // The job already marked the affected locale row 'failed'; surface the
            // real reason (rate limit, quota, auth, unreachable) to the admin.
            report($e);

            return response()->json(['error' => $this->friendlyTranslationError($e->getMessage())], 200);
        }

        return response()->json(['notice' => __('course::text.translation_updated')]);
    }

    /**
     * Translate every question in the quiz into all configured locales.
     * Non-forced: fills in what is missing or outdated and leaves up-to-date or
     * admin-edited rows alone, so repeat runs are cheap and manual edits survive.
     */
    public function retranslateAll(int $course, int $quiz): JsonResponse
    {
        $quizModel = $this->resolveQuiz($course, $quiz);

        $ids = $quizModel->questions->pluck('id');
        $failed = 0;
        $firstError = null;

        foreach ($ids as $id) {
            try {
                TranslateAssessmentQuestion::dispatchSync($id, null, false);
            } catch (Throwable $e) {
                report($e);
                $failed++;
                $firstError ??= $e->getMessage();
            }
        }

        if ($failed === 0) {
            return response()->json(['notice' => __('course::text.translate_all_done', ['count' => $ids->count()])]);
        }

        return response()->json([
            'error' => __('course::text.translate_all_partial', ['ok' => $ids->count() - $failed, 'failed' => $failed])
                .' '.$this->friendlyTranslationError((string) $firstError),
        ]);
    }

    // ── Payload ──────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function payload(Course $course, ModuleAssessment $quiz): array
    {
        $quiz->load(['module', 'questions.translations']);

        $locales = (array) config('assessment.translation.locales', []);
        $names = Language::names();
        $total = $quiz->questions->count();

        $questions = $quiz->questions->values()->map(function (AssessmentQuestion $q) use ($locales) {
            return [
                'id' => $q->id,
                'question' => $q->question,
                'options' => collect($q->options())->map(fn ($text, $letter) => [
                    'letter' => $letter,
                    'text' => $text,
                    'correct' => $q->correct_option === $letter,
                ])->values()->all(),
                // Flat fields for the edit form.
                'form' => [
                    'question' => $q->question,
                    'option_a' => $q->option_a,
                    'option_b' => $q->option_b,
                    'option_c' => $q->option_c,
                    'option_d' => $q->option_d,
                    'correct_option' => $q->correct_option,
                    'topic' => $q->topic,
                    'difficulty' => $q->difficulty,
                    'explanation' => $q->explanation,
                ],
                'correctOption' => strtoupper((string) $q->correct_option),
                'topic' => $q->topic,
                'explanation' => $q->explanation,
                'translations' => collect($locales)->map(function ($loc) use ($q) {
                    $t = $q->translationFor($loc);
                    $state = ! $t ? 'pending' : ($t->edited_by_admin ? 'edited' : ($t->status ?: 'pending'));

                    return [
                        'locale' => $loc,
                        'state' => $state,
                        'fields' => [
                            'question' => $t->question ?? '',
                            'option_a' => $t->option_a ?? '',
                            'option_b' => $t->option_b ?? '',
                            'option_c' => $t->option_c ?? '',
                            'option_d' => $t->option_d ?? '',
                            'explanation' => $t->explanation ?? null,
                        ],
                    ];
                })->values()->all(),
            ];
        })->all();

        return [
            'course' => ['id' => $course->id, 'title' => $course->title],
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'moduleLabel' => $quiz->module
                    ? $quiz->module->position.'. '.$quiz->module->title
                    : __('course::text.course_level'),
            ],
            'questions' => $questions,
            'tiles' => [
                ['label' => __('course::text.total_questions'), 'value' => (string) $total, 'icon' => 'ti ti-help-circle', 'accent' => '#6366f1', 'bg' => '#eef2ff'],
                ['label' => __('course::text.per_attempt'), 'value' => (string) ($quiz->question_count ? min($quiz->question_count, $total) : $total), 'icon' => 'ti ti-dice', 'accent' => '#f97316', 'bg' => '#fff7ed'],
                ['label' => __('course::text.pass_mark'), 'value' => $quiz->pass_percentage.'%', 'icon' => 'ti ti-target', 'accent' => '#10b981', 'bg' => '#ecfdf5'],
                ['label' => __('course::text.time_limit'), 'value' => $quiz->time_limit_minutes ? $quiz->time_limit_minutes.' '.__('course::text.minutes') : '—', 'icon' => 'ti ti-clock', 'accent' => '#06b6d4', 'bg' => '#ecfeff'],
            ],
            'canTranslate' => config('assessment.translation.enabled', true) && count($locales) > 0,
            'locales' => collect($locales)->map(fn ($l) => [
                'code' => $l,
                'name' => $names[$l] ?? strtoupper($l),
            ])->values()->all(),
            // Every test in this course, for the switcher: module quizzes first,
            // the course-level Final Exam last.
            'courseQuizzes' => ModuleAssessment::with('module')
                ->withCount('questions')
                ->where('course_id', $course->id)
                ->orderByRaw('course_module_id is null')
                ->orderBy('course_module_id')
                ->get()
                ->map(fn (ModuleAssessment $q) => [
                    'id' => $q->id,
                    'title' => $q->title,
                    'moduleLabel' => $q->module
                        ? $q->module->position.'. '.$q->module->title
                        : __('course::text.course_level'),
                    'questionsCount' => $q->questions_count,
                    // url = the address bar entry; dataUrl = what the island fetches
                    // so switching stays in place, as the Livewire version did.
                    'url' => route('backend.courses.quizzes.questions.index', [$course->id, $q->id]),
                    'dataUrl' => route('backend.courses.quizzes.questions.data', [$course->id, $q->id]),
                ])->all(),
            'urls' => [
                'data' => route('backend.courses.quizzes.questions.data', [$course->id, $quiz->id]),
                'store' => route('backend.courses.quizzes.questions.store', [$course->id, $quiz->id]),
                // __ID__ / __LOCALE__ are placeholders the island substitutes.
                'update' => route('backend.courses.quizzes.questions.update', [$course->id, $quiz->id, '__ID__']),
                'destroy' => route('backend.courses.quizzes.questions.destroy', [$course->id, $quiz->id, '__ID__']),
                'import' => route('backend.courses.quizzes.questions.import', [$course->id, $quiz->id]),
                'importTemplate' => route('backend.courses.quizzes.questions.import-template', [$course->id, $quiz->id]),
                'export' => route('backend.courses.quizzes.questions.export', [$course->id, $quiz->id]),
                'translation' => route('backend.courses.quizzes.questions.translation', [$course->id, $quiz->id, '__ID__', '__LOCALE__']),
                'retranslate' => route('backend.courses.quizzes.questions.retranslate', [$course->id, $quiz->id, '__ID__']),
                'retranslateAll' => route('backend.courses.quizzes.questions.retranslate-all', [$course->id, $quiz->id]),
                'backToCourse' => route('backend.courses.show', $course->id).'#tab-assessments',
            ],
            'labels' => $this->labels(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function labels(): array
    {
        $keys = [
            'course_level', 'back_to_course', 'add_question', 'import_questions', 'translate_all',
            'translate_all_confirm', 'export_questions', 'question_bank', 'no_questions_yet',
            'edit_question', 'confirm_delete_question', 'import_questions_title', 'import_failed_heading',
            'import_file', 'import_button', 'import_help_intro', 'import_help_required',
            'import_help_optional', 'import_help_atomic', 'import_download_template',
            'question_text', 'option', 'correct_answer', 'topic', 'difficulty', 'difficulty_e',
            'difficulty_m', 'difficulty_h', 'explanation', 'save_question', 'translations',
            'retranslate_all', 'retranslate', 'save_translation', 'translation_edit_hint',
            'translation_done', 'translation_edited', 'translation_failed', 'translation_pending',
            'translation_failed_title', 'switch_assessment', 'assessment_tests', 'manage_questions',
        ];

        $out = [];
        foreach ($keys as $k) {
            $out[$k] = __('course::text.'.$k);
        }

        // Framework-level strings the Blade used via plain __().
        $out['close'] = __('Close');
        $out['cancel'] = __('Cancel');
        $out['delete'] = __('Delete');
        $out['optional'] = __('optional');
        $out['back_to_top'] = __('Back to top');

        return $out;
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function validatedQuestion(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string'],
            'option_a' => ['required', 'string'],
            'option_b' => ['required', 'string'],
            'option_c' => ['required', 'string'],
            'option_d' => ['required', 'string'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'topic' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', 'in:E,M,H'],
            'explanation' => ['nullable', 'string'],
        ]);

        return [
            'question' => $data['question'],
            'option_a' => $data['option_a'],
            'option_b' => $data['option_b'],
            'option_c' => $data['option_c'],
            'option_d' => $data['option_d'],
            'correct_option' => $data['correct_option'],
            // ?? before ?: — validate() omits nullable keys the client never sent,
            // so a bare $data['topic'] warns on an absent key. Empty string still
            // has to collapse to null, hence both.
            'topic' => ($data['topic'] ?? null) ?: null,
            'difficulty' => ($data['difficulty'] ?? null) ?: null,
            'explanation' => ($data['explanation'] ?? null) ?: null,
        ];
    }

    /** The quiz must belong to the course in the URL. */
    private function resolveQuiz(int $course, int $quiz): ModuleAssessment
    {
        return ModuleAssessment::with(['module', 'questions.translations'])
            ->where('course_id', $course)
            ->findOrFail($quiz);
    }

    /** The question must belong to the quiz in the URL. */
    private function resolveQuestion(int $quiz, int $question): AssessmentQuestion
    {
        return AssessmentQuestion::where('module_assessment_id', $quiz)->findOrFail($question);
    }

    private function guardLocale(string $locale): void
    {
        abort_unless(
            in_array($locale, (array) config('assessment.translation.locales', []), true),
            404
        );
    }

    /**
     * Condense a raw translation-provider exception into a short, admin-friendly
     * line: the common cases (unreachable / rate limit / auth) get a specific
     * message, anything else a trimmed one-liner of the provider's own text.
     */
    private function friendlyTranslationError(string $raw): string
    {
        $lc = strtolower($raw);

        // Transport failure — the translation server (e.g. a local Ollama) is
        // down, on the wrong host, or otherwise unreachable.
        if (str_contains($lc, 'could not connect') || str_contains($lc, 'failed to connect')
            || str_contains($lc, "couldn't connect") || str_contains($lc, 'connection refused')
            || str_contains($lc, 'connection timed out') || str_contains($lc, 'curl error 7')
            || str_contains($lc, 'curl error 28')) {
            return __('course::text.translation_error_unreachable');
        }

        if (str_contains($raw, '(429)') || str_contains($lc, 'resource_exhausted')
            || str_contains($lc, 'quota') || str_contains($lc, 'rate limit')) {
            if (preg_match('/retry in ([\d.]+)s/i', $raw, $m) || preg_match('/"retryDelay":\s*"(\d+)s"/', $raw, $m)) {
                return __('course::text.translation_error_rate_limit_retry', ['seconds' => (int) round((float) $m[1])]);
            }

            return __('course::text.translation_error_rate_limit');
        }

        if (str_contains($raw, '(401)') || str_contains($raw, '(403)')
            || str_contains($lc, 'permission_denied') || str_contains($lc, 'unauthenticated')
            || str_contains($lc, 'api key') || str_contains($lc, 'api_key')) {
            return __('course::text.translation_error_auth');
        }

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $raw)), 200);
    }
}
