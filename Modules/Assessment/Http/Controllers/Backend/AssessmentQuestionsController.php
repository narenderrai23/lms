<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Models\Course;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Models\AssessmentQuestion;
use Modules\Assessment\Exports\QuestionsSheetExport;
use Modules\Assessment\Imports\QuestionsSheetImport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin: manage the question bank of a single Assessment Test (quiz).
 * Questions can also be bulk-imported via the ImportLaserAssessmentBank command;
 * this gives a manual add / edit / delete surface per quiz.
 */
class AssessmentQuestionsController extends Controller
{
    /**
     * Manage page: the quiz's questions with inline add / edit / delete.
     */
    public function index(int $course, int $quiz): View
    {
        $courseModel = Course::findOrFail($course);

        $moduleQuiz = ModuleAssessment::with(['module', 'questions'])
            ->where('course_id', $courseModel->id)
            ->findOrFail($quiz);

        logUserAccess("Quiz Questions | Course: {$courseModel->id} | Quiz: {$moduleQuiz->id}");

        return view('assessment::backend.course-assessments.questions', [
            'course'        => $courseModel,
            'quiz'          => $moduleQuiz,
            'module_title'  => 'Courses',
            'module_name'   => 'courses',
            'module_icon'   => 'ti ti-clipboard-check',
            'module_action' => 'Show',
        ]);
    }

    public function store(Request $request, Course $course, ModuleAssessment $quiz): RedirectResponse
    {
        $this->guard($course, $quiz);

        $data = $this->validated($request);
        $data['position'] = (int) $quiz->questions()->max('position') + 1;

        $quiz->questions()->create($data);

        flash(__('course::text.question_created'))->success()->important();

        return back();
    }

    public function update(Request $request, Course $course, ModuleAssessment $quiz, AssessmentQuestion $question): RedirectResponse
    {
        $this->guard($course, $quiz, $question);

        $question->update($this->validated($request));

        flash(__('course::text.question_updated'))->success()->important();

        return back();
    }

    public function destroy(Course $course, ModuleAssessment $quiz, AssessmentQuestion $question): RedirectResponse
    {
        $this->guard($course, $quiz, $question);

        $question->delete();

        flash(__('course::text.question_deleted'))->success()->important();

        return back();
    }

    /**
     * Columns the CSV importer understands. The first six are required; the
     * last three are optional. Header names are matched case-insensitively.
     *
     * @var array<int, string>
     */
    private const IMPORT_REQUIRED = ['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer'];
    private const IMPORT_OPTIONAL = ['topic', 'explanation'];

    /** Hard cap on rows per upload, to keep the request bounded. */
    private const IMPORT_MAX_ROWS = 1000;

    /**
     * Bulk-import questions from a CSV file. The import is atomic: every row is
     * validated first and nothing is written unless ALL rows pass, so a partial
     * upload can never leave the bank half-populated.
     */
    public function import(Request $request, Course $course, ModuleAssessment $quiz): RedirectResponse
    {
        $this->guard($course, $quiz);

        // 1) File-level validation.
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['file' => __('course::text.import_file')]
        );

        // Read the first sheet as heading-keyed rows. Maatwebsite slugs the
        // headings, so "Question Text" / "question_text" both arrive as
        // question_text — matching the importer's column names.
        try {
            $sheets = Excel::toArray(new QuestionsSheetImport, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('import_errors', [__('course::text.import_unreadable')]);
        }

        $records = collect($sheets[0] ?? [])->map(static function ($record) {
            $normalised = [];
            foreach ($record as $key => $val) {
                $normalised[strtolower(trim((string) $key))] = is_string($val) ? trim($val) : $val;
            }

            return $normalised;
        });

        if ($records->isEmpty()) {
            return back()->with('import_errors', [__('course::text.import_no_rows')]);
        }

        // 2) Header validation — make sure every required column is present.
        $missing = array_diff(self::IMPORT_REQUIRED, array_keys($records->first()));
        if (! empty($missing)) {
            return back()->with('import_errors', [
                __('course::text.import_missing_columns', ['cols' => implode(', ', $missing)]),
            ]);
        }

        // 3) Per-row validation. Collect rows and errors; import only if clean.
        $rows = [];
        $errors = [];
        $line = 1; // header row is line 1

        foreach ($records as $record) {
            $line++;

            // Skip blank lines (spreadsheets often carry trailing empties).
            if (count(array_filter($record, static fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= self::IMPORT_MAX_ROWS) {
                $errors[] = __('course::text.import_too_many', ['max' => self::IMPORT_MAX_ROWS]);
                break;
            }

            $value = static fn (string $col) => isset($record[$col]) ? trim((string) $record[$col]) : null;

            // Keyed by column names so validation messages reference the header
            // the user actually typed (question_text / correct_answer).
            $row = [
                'question_text'  => $value('question_text'),
                'option_a'       => $value('option_a'),
                'option_b'       => $value('option_b'),
                'option_c'       => $value('option_c'),
                'option_d'       => $value('option_d'),
                'correct_answer' => strtoupper((string) $value('correct_answer')),
                'topic'          => $value('topic'),
                'explanation'    => $value('explanation'),
            ];

            $validator = Validator::make($row, $this->importRowRules());

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = __('course::text.import_row', ['row' => $line]) . ' ' . $message;
                }

                continue;
            }

            // Map columns to the model's field names before persisting.
            $valid = $validator->validated();
            $rows[] = [
                'question'       => $valid['question_text'],
                'option_a'       => $valid['option_a'],
                'option_b'       => $valid['option_b'],
                'option_c'       => $valid['option_c'],
                'option_d'       => $valid['option_d'],
                'correct_option' => $valid['correct_answer'],
                'topic'          => $valid['topic'] ?? null,
                'explanation'    => $valid['explanation'] ?? null,
            ];
        }

        if (empty($rows) && empty($errors)) {
            return back()->with('import_errors', [__('course::text.import_no_rows')]);
        }

        // 4) Atomic write — abort entirely if any row was invalid.
        if (! empty($errors)) {
            return back()->with('import_errors', $errors);
        }

        DB::transaction(function () use ($rows, $quiz) {
            $position = (int) $quiz->questions()->max('position');

            foreach ($rows as $row) {
                $row['position'] = ++$position;
                $quiz->questions()->create($row);
            }
        });

        flash(__('course::text.import_success', ['count' => count($rows)]))->success()->important();

        return back();
    }

    /**
     * Download a ready-to-fill Excel template (header + one example row).
     */
    public function importTemplate(Course $course, ModuleAssessment $quiz): BinaryFileResponse
    {
        $this->guard($course, $quiz);

        $columns = array_merge(self::IMPORT_REQUIRED, self::IMPORT_OPTIONAL);
        $example = new Collection([[
            'What is the powerhouse of the cell?',
            'Nucleus', 'Mitochondria', 'Ribosome', 'Golgi apparatus',
            'B', 'Cell Biology', 'Mitochondria generate ATP through respiration.',
        ]]);

        return Excel::download(
            new QuestionsSheetExport($columns, $example),
            'assessment-questions-template.xlsx'
        );
    }

    /**
     * Export the quiz's question bank to an Excel file. The column layout matches
     * the importer exactly, so an exported file can be edited and re-imported.
     */
    public function export(Course $course, ModuleAssessment $quiz): BinaryFileResponse
    {
        $this->guard($course, $quiz);

        $questions = $quiz->questions()->orderBy('position')->get();

        // Map model fields back to the importer's column order so the file
        // round-trips through import() unchanged.
        $rows = $questions->map(static fn (AssessmentQuestion $q) => [
            $q->question,
            $q->option_a,
            $q->option_b,
            $q->option_c,
            $q->option_d,
            $q->correct_option,
            $q->topic,
            $q->explanation,
        ]);

        $columns = array_merge(self::IMPORT_REQUIRED, self::IMPORT_OPTIONAL);

        $slug = preg_replace('/[^a-z0-9]+/i', '-', trim((string) $quiz->title)) ?: 'assessment';
        $filename = strtolower(trim($slug, '-')) . '-questions.xlsx';

        logUserAccess("Quiz Questions Export | Course: {$course->id} | Quiz: {$quiz->id} | Rows: {$questions->count()}");

        return Excel::download(new QuestionsSheetExport($columns, $rows), $filename);
    }

    /**
     * Validation rules for a single imported row (mirrors {@see validated()}).
     *
     * @return array<string, array<int, string>>
     */
    private function importRowRules(): array
    {
        return [
            'question_text'  => ['required', 'string'],
            'option_a'       => ['required', 'string'],
            'option_b'       => ['required', 'string'],
            'option_c'       => ['required', 'string'],
            'option_d'       => ['required', 'string'],
            'correct_answer' => ['required', 'in:A,B,C,D'],
            'topic'          => ['nullable', 'string', 'max:255'],
            'explanation'    => ['nullable', 'string'],
        ];
    }

    /**
     * Ensure the quiz belongs to the course (and the question to the quiz).
     */
    private function guard(Course $course, ModuleAssessment $quiz, ?AssessmentQuestion $question = null): void
    {
        abort_if($quiz->course_id !== $course->id, 404);
        abort_if($question && $question->module_assessment_id !== $quiz->id, 404);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'question'       => ['required', 'string'],
            'option_a'       => ['required', 'string'],
            'option_b'       => ['required', 'string'],
            'option_c'       => ['required', 'string'],
            'option_d'       => ['required', 'string'],
            'correct_option' => ['required', 'in:A,B,C,D'],
            'topic'          => ['nullable', 'string', 'max:255'],
            'difficulty'     => ['nullable', 'in:E,M,H'],
            'explanation'    => ['nullable', 'string'],
        ]);
    }
}
