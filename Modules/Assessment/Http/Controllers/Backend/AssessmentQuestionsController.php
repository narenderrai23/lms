<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Assessment\Exports\QuestionsSheetExport;
use Modules\Assessment\Models\AssessmentQuestion;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Services\AssessmentQuestionImporter;
use Modules\Course\Http\Controllers\Backend\QuizQuestionsController;
use Modules\Course\Models\Course;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin: file-download endpoints for a quiz's question bank (Excel template +
 * export). Adding/editing/deleting/importing questions and reviewing the
 * per-language translations are handled by the question-bank Vue island
 * {@see QuizQuestionsController}; the
 * import parsing itself lives in {@see AssessmentQuestionImporter}.
 */
class AssessmentQuestionsController extends Controller
{
    /**
     * Download a ready-to-fill Excel template (header + one example row).
     */
    public function importTemplate(Course $course, ModuleAssessment $quiz): BinaryFileResponse
    {
        $this->guard($course, $quiz);

        $columns = array_merge(AssessmentQuestionImporter::IMPORT_REQUIRED, AssessmentQuestionImporter::IMPORT_OPTIONAL);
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
        // round-trips through the importer unchanged.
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

        $columns = array_merge(AssessmentQuestionImporter::IMPORT_REQUIRED, AssessmentQuestionImporter::IMPORT_OPTIONAL);

        $slug = preg_replace('/[^a-z0-9]+/i', '-', trim((string) $quiz->title)) ?: 'assessment';
        $filename = strtolower(trim($slug, '-')).'-questions.xlsx';

        logUserAccess("Quiz Questions Export | Course: {$course->id} | Quiz: {$quiz->id} | Rows: {$questions->count()}");

        return Excel::download(new QuestionsSheetExport($columns, $rows), $filename);
    }

    /**
     * Ensure the quiz belongs to the course.
     */
    private function guard(Course $course, ModuleAssessment $quiz): void
    {
        abort_if($quiz->course_id !== $course->id, 404);
    }
}
