<?php

use Illuminate\Support\Facades\Route;
use Modules\Assessment\Http\Controllers\Backend\AssessmentQuestionsController;
use Modules\Assessment\Http\Controllers\Backend\AssessmentResultsController;
use Modules\Assessment\Http\Controllers\Backend\AssessmentRetakesController;
use Modules\Assessment\Http\Controllers\Backend\CourseAssessmentsController;
use Modules\Course\Http\Controllers\Backend\ChunkedUploadController;
use Modules\Course\Http\Controllers\Backend\CourseContentsController;
use Modules\Course\Http\Controllers\Backend\CourseEnrollmentsController;
use Modules\Course\Http\Controllers\Backend\CourseFaqController;
use Modules\Course\Http\Controllers\Backend\CourseModulesController;
use Modules\Course\Http\Controllers\Backend\CourseReelsController;
use Modules\Course\Http\Controllers\Backend\CoursesController as BackendCoursesController;
use Modules\Course\Http\Controllers\Backend\ModuleFaqManagerController;
use Modules\Course\Http\Controllers\Backend\ModuleUnlocksController;
use Modules\Course\Http\Controllers\Backend\QuizQuestionsController;
use Modules\Course\Http\Controllers\Backend\QuizRetakesController;
use Modules\Course\Http\Controllers\Backend\StudentJourneyController;
use Modules\Course\Http\Controllers\Backend\ContentCoverageReportController;
use Modules\Course\Http\Controllers\Backend\CourseCompletionReportController;
use Modules\Course\Http\Controllers\Backend\ContentUploadReportController;
use Modules\Course\Http\Controllers\Backend\ModuleCompletionReportController;
use Modules\Course\Http\Controllers\Backend\PdfConversionReportController;
use Modules\Course\Http\Controllers\Backend\StudentTrackingReportController;
use Modules\Course\Http\Controllers\Portal\CourseCompletionReportController as StudentCompletionReportController;
use Modules\Course\Http\Controllers\Portal\ContentStreamController;
use Modules\Course\Http\Controllers\Portal\CalendarController;
use Modules\Course\Http\Controllers\Portal\CourseContentVueController;
use Modules\Course\Http\Controllers\Portal\CoursesController;
use Modules\Course\Http\Controllers\Portal\SearchController;
use Modules\Course\Http\Controllers\Portal\VideoProgressController;

// ── Student-facing course portal ──────────────────────────────────────
Route::prefix('student/portal')->name('student.portal.')->middleware(['web', 'auth.guard:student'])->group(function () {
    // Portal search — powers the topbar search box (courses + reachable lessons).
    Route::get('search', [SearchController::class, 'index'])->name('search');

    // Calendar — lesson release days + course access-expiry deadlines by month.
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');

    Route::get('courses', [CoursesController::class, 'index'])->name('courses.index');
    Route::get('courses/{course}', [CoursesController::class, 'show'])->name('courses.show');
    Route::get('courses/{course}/modules/{module}', [CoursesController::class, 'module'])->name('courses.module');
    // Full-course mind map (course → modules → contents) — student-facing markmap.
    Route::get('courses/{course}/mindmap', [CoursesController::class, 'mindmap'])
        ->whereNumber('course')->name('courses.mindmap');

    // The student's own Course Completion Report — video-watch progress across
    // their enrolled courses, with a per-course lesson breakdown.
    Route::get('reports/course-completion', [StudentCompletionReportController::class, 'index'])
        ->name('reports.course-completion');
    Route::get('reports/course-completion/{enrollment}', [StudentCompletionReportController::class, 'show'])
        ->whereNumber('enrollment')->name('reports.course-completion.show');
    // Full-page Livewire component: the student content viewer, with in-place
    // lesson navigation (see Modules\Course\Livewire\CourseContentPage).
    // ── Student content viewer — Vue-island version is now the DEFAULT.
    //    `.../contents/{content}` renders the Vue host page; `.../data` feeds it
    //    JSON on client-side lesson navigation. See CourseContentVueController.
    Route::get('courses/{course}/modules/{module}/contents/{content}', [CourseContentVueController::class, 'show'])
        ->whereNumber(['course', 'module', 'content'])->name('courses.content');
    Route::get('courses/{course}/modules/{module}/contents/{content}/data', [CourseContentVueController::class, 'data'])
        ->whereNumber(['course', 'module', 'content'])->name('courses.content.data');

    // Video-watch heartbeat: the portal player POSTs played ranges + time spent
    // here; the server folds them into the content_views row (unique-coverage %,
    // watch time, resume position, completion). See VideoProgressController.
    // ~20 beats/min per viewer (every 3s) + the odd unload beacon; 120/min gives
    // generous headroom while capping a runaway/abusive client.
    Route::post('content/{content}/video-progress', [VideoProgressController::class, 'store'])
        ->whereNumber('content')->middleware('throttle:120,1')->name('content.video-progress');

    Route::get('content/{content}/stream', [ContentStreamController::class, 'stream'])->name('content.stream');
    Route::get('content/{content}/page/{page}', [ContentStreamController::class, 'page'])
        ->whereNumber(['content', 'page'])
        ->name('content.page');
    // Image-loadable page endpoint for the DFlip viewer (native lazy loading).
    Route::get('content/{content}/page-img/{page}', [ContentStreamController::class, 'pageImage'])
        ->whereNumber(['content', 'page'])
        ->name('content.page-img');
    // Cached proxy for a Vimeo reel poster image (served same-origin).
    Route::get('reel-thumb/{vimeoId}', [ContentStreamController::class, 'reelThumb'])
        ->whereNumber('vimeoId')
        ->name('reel-thumb');
});

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/*
*
* Backend Routes
*
* --------------------------------------------------------------------
*/
Route::group(['namespace' => '\Modules\Course\Http\Controllers\Backend', 'as' => 'backend.', 'middleware' => ['web', 'auth', 'can:view_backend'], 'prefix' => 'admin'], function () {
    /*
    * These routes need view-backend permission
    * (good if you want to allow more than one group in the backend,
    * then limit the backend features by different roles or permissions)
    *
    * Note: Administrator has all permissions so you do not have to specify the administrator role everywhere.
    */

    /*
     *
     *  Backend Courses Routes
     *
     * ---------------------------------------------------------------------
     */
    $module_name = 'courses';
    $controller_name = 'CoursesController';
    Route::get("$module_name/index_list", ['as' => "$module_name.index_list", 'uses' => "$controller_name@index_list"]);
    Route::get("$module_name/index_data", ['as' => "$module_name.index_data", 'uses' => "$controller_name@index_data"]);
    Route::get("$module_name/trashed", ['as' => "$module_name.trashed", 'uses' => "$controller_name@trashed"]);
    Route::patch("$module_name/trashed/{id}", ['as' => "$module_name.restore", 'uses' => "$controller_name@restore"]);
    Route::patch("$module_name/bulk-restore", ['as' => "$module_name.bulk-restore", 'uses' => "$controller_name@bulkRestore"]);
    Route::delete("$module_name/bulk-force-delete", ['as' => "$module_name.bulk-force-delete", 'uses' => "$controller_name@bulkForceDelete"]);
    Route::delete("$module_name/trashed/{id}/force", ['as' => "$module_name.force-delete", 'uses' => "$controller_name@forceDelete"]);
    // `show` is overridden below to render the full-page Livewire editor by
    // default (the classic controller page stays at courses/{course}/classic).
    Route::resource("$module_name", "$controller_name")->except(['show']);

    /*
     *  Course Modules & Content (managed inline on the course show page)
     * ---------------------------------------------------------------------
     */
    // Standalone listing of all modules across courses. Uses a distinct
    // "course-modules" path so it isn't swallowed by the courses/{course}
    // resource wildcard.
    Route::get('course-modules', [CourseModulesController::class, 'index'])
        ->name('courses.modules.index');
    // Full-course mind map (course → modules → contents) as an interactive markmap.
    Route::get('courses/{course}/mindmap', [BackendCoursesController::class, 'mindmap'])
        ->whereNumber('course')->name('courses.mindmap');
    Route::get('courses/{course}/modules/{module}/edit', [CourseModulesController::class, 'edit'])
        ->name('courses.modules.edit');
    Route::get('courses/{course}/modules/{module}', [CourseModulesController::class, 'show'])
        ->name('courses.modules.show');
    Route::post('courses/{course}/modules', [CourseModulesController::class, 'store'])
        ->name('courses.modules.store');
    Route::post('courses/{course}/modules/reorder', [CourseModulesController::class, 'reorder'])
        ->name('courses.modules.reorder');
    Route::put('courses/{course}/modules/{module}', [CourseModulesController::class, 'update'])
        ->name('courses.modules.update');
    Route::delete('courses/{course}/modules/{module}', [CourseModulesController::class, 'destroy'])
        ->name('courses.modules.destroy');

    // Assessment Test results — admin read-only view of every student's attempts.
    Route::get('quiz-results', [AssessmentResultsController::class, 'index'])->name('quiz-results.index');
    Route::get('quiz-results/{attempt}', [AssessmentResultsController::class, 'show'])
        ->whereNumber('attempt')->name('quiz-results.show');

    // Assessment Tests (quizzes) CRUD — managed inline on the course show page.
    Route::post('courses/{course}/quizzes', [CourseAssessmentsController::class, 'store'])
        ->middleware('can:edit_courses')->name('courses.quizzes.store');
    Route::put('courses/{course}/quizzes/{quiz}', [CourseAssessmentsController::class, 'update'])
        ->middleware('can:edit_courses')->whereNumber('quiz')->name('courses.quizzes.update');
    Route::delete('courses/{course}/quizzes/{quiz}', [CourseAssessmentsController::class, 'destroy'])
        ->middleware('can:edit_courses')->whereNumber('quiz')->name('courses.quizzes.destroy');

    // Assessment Test question bank — add/edit/delete/import + per-language
    // translation review are handled by the full-page Livewire QuestionsManager
    // (route registered in the non-namespaced group below). These two remain
    // plain controller endpoints because they stream file downloads.
    Route::get('courses/{course}/quizzes/{quiz}/questions/import/template', [AssessmentQuestionsController::class, 'importTemplate'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'quiz'])->name('courses.quizzes.questions.import-template');
    Route::get('courses/{course}/quizzes/{quiz}/questions/export', [AssessmentQuestionsController::class, 'export'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'quiz'])->name('courses.quizzes.questions.export');

    // Assessment Test retake grants (admin). The standalone admin-wide listing
    // page is a full-page Livewire component, registered in the non-namespaced
    // group below (so its class isn't prefixed with the controller namespace).
    Route::post('courses/{course}/quiz-retakes', [AssessmentRetakesController::class, 'store'])
        ->middleware('can:edit_courses')->name('courses.quiz-retakes.store');
    Route::delete('quiz-retakes/{grant}', [AssessmentRetakesController::class, 'destroy'])
        ->middleware('can:edit_courses')->whereNumber('grant')->name('courses.quiz-retakes.destroy');

    // Course FAQ list — the Vue modules island posts the uploaded sheet to import;
    // the other two stream file downloads (fillable template + export of existing FAQ).
    Route::post('courses/{course}/faq/import', [CourseFaqController::class, 'import'])
        ->middleware('can:edit_courses')->whereNumber('course')->name('courses.faq.import');
    Route::get('courses/{course}/faq/import/template', [CourseFaqController::class, 'importTemplate'])
        ->middleware('can:edit_courses')->whereNumber('course')->name('courses.faq.import-template');
    Route::get('courses/{course}/faq/export', [CourseFaqController::class, 'export'])
        ->middleware('can:edit_courses')->whereNumber('course')->name('courses.faq.export');

    // Live markmap preview for the mind-map outline editor. Parses the outline
    // with the same service the portal uses, so the preview matches the result.
    Route::post('courses/mindmap-preview', [CourseContentsController::class, 'mindmapPreview'])
        ->middleware('can:edit_courses')->name('courses.mindmap-preview');

    Route::post('courses/{course}/modules/{module}/contents', [CourseContentsController::class, 'store'])
        ->name('courses.modules.contents.store');
    Route::post('courses/{course}/modules/{module}/contents/reorder', [CourseContentsController::class, 'reorder'])
        ->name('courses.modules.contents.reorder');
    Route::post('courses/{course}/modules/{module}/contents/{content}', [CourseContentsController::class, 'update'])
        ->name('courses.modules.contents.update');
    // (Re)queue the flipbook page-image conversion for an uploaded PDF content
    // (JSON; called from the Vue modules island).
    Route::post('courses/{course}/modules/{module}/contents/{content}/regenerate-flipbook', [CourseContentsController::class, 'regenerateFlipbook'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'module', 'content'])
        ->name('courses.modules.contents.regenerate-flipbook');
    Route::get('courses/{course}/modules/{module}/contents/{content}/preview', [CourseContentsController::class, 'preview'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'module', 'content'])
        ->name('courses.modules.contents.preview');
    Route::get('courses/{course}/modules/{module}/contents/{content}/preview/file', [CourseContentsController::class, 'previewFile'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'module', 'content'])
        ->name('courses.modules.contents.preview-file');
    Route::delete('courses/{course}/modules/{module}/contents/{content}', [CourseContentsController::class, 'destroy'])
        ->name('courses.modules.contents.destroy');

    /*
     *  Course Reels (content type=reel) — managed by the "Reels" Vue island.
     *  JSON-only create/update/delete, delegating to CourseContentWriter.
     * ---------------------------------------------------------------------
     */
    Route::post('courses/{course}/reels', [CourseReelsController::class, 'store'])
        ->middleware('can:edit_courses')->whereNumber('course')->name('courses.reels.store');
    Route::post('courses/{course}/reels/{reel}', [CourseReelsController::class, 'update'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'reel'])->name('courses.reels.update');
    Route::delete('courses/{course}/reels/{reel}', [CourseReelsController::class, 'destroy'])
        ->middleware('can:edit_courses')->whereNumber(['course', 'reel'])->name('courses.reels.destroy');

    /*
     *  Course "Enrolled Students" tab — enroll / unenroll from the course editor
     *  (JSON, backing the Vue island). Standalone enrollment CRUD stays on
     *  EnrollmentsController.
     * ---------------------------------------------------------------------
     */
    Route::post('courses/{course}/enrollments', [CourseEnrollmentsController::class, 'store'])
        ->middleware('can:add_enrollments')->whereNumber('course')->name('courses.enrollments.store');
    Route::delete('courses/{course}/enrollments/{enrollment}', [CourseEnrollmentsController::class, 'destroy'])
        ->middleware('can:delete_enrollments')->whereNumber(['course', 'enrollment'])->name('courses.enrollments.destroy');

    /*
     *  Chunked (Uppy S3-multipart) upload receiver for large content files.
     *  Parts are stored on the private disk; the assembled file is claimed by
     *  the content store/update via the returned uploadId ("upload_token").
     * ---------------------------------------------------------------------
     */
    Route::prefix('chunk-upload')->name('chunk-upload.')->group(function () {
        Route::post('multipart', [ChunkedUploadController::class, 'create'])->name('create');
        Route::get('multipart/{uploadId}', [ChunkedUploadController::class, 'listParts'])
            ->whereUuid('uploadId')->name('list');
        Route::post('multipart/{uploadId}/complete', [ChunkedUploadController::class, 'complete'])
            ->whereUuid('uploadId')->name('complete');
        Route::delete('multipart/{uploadId}', [ChunkedUploadController::class, 'abort'])
            ->whereUuid('uploadId')->name('abort');
        Route::get('multipart/{uploadId}/{partNumber}', [ChunkedUploadController::class, 'signPart'])
            ->whereUuid('uploadId')->whereNumber('partNumber')->name('sign');
        Route::put('multipart/{uploadId}/{partNumber}', [ChunkedUploadController::class, 'putPart'])
            ->whereUuid('uploadId')->whereNumber('partNumber')->name('part');
    });

    /*
     *  Backend Enrollments Routes (links students ↔ courses)
     * ---------------------------------------------------------------------
     */
    $enroll = 'enrollments';
    $enrollController = 'EnrollmentsController';
    // No standalone listing — enrollments are managed inline from the Student
    // (and Course) show pages. The index route name is kept (breadcrumbs and the
    // dashboard reference it) but just redirects to the Student section.
    Route::get($enroll, fn () => redirect()->route('backend.students.index'))->name("$enroll.index");
    Route::post("$enroll/{id}/module", ['as' => "$enroll.module", 'uses' => "$enrollController@toggleModule"]);
    // Field-level validation for the enroll form's Vue island, so the duplicate
    // (student, course) check still surfaces before submit. Declared ahead of the
    // resource routes: "enrollments/validate" would otherwise be swallowed by
    // enrollments/{enrollment}.
    Route::post("$enroll/validate", ['as' => "$enroll.validate-new", 'uses' => "$enrollController@validateNew"]);
    Route::resource($enroll, $enrollController)->except(['index']);

    /*
     *  Per-student Module Unlocks — dedicated admin screen (mirrors the trainer
     *  portal's Module Unlocks, but across all centers). View needs view_courses;
     *  the toggle mutation needs edit_courses.
     * ---------------------------------------------------------------------
     */
    Route::get('module-unlocks', [ModuleUnlocksController::class, 'index'])
        ->middleware('can:view_courses')->name('module-unlocks.index');
    Route::get('module-unlocks/{enrollment}', [ModuleUnlocksController::class, 'show'])
        ->whereNumber('enrollment')->middleware('can:view_courses')->name('module-unlocks.show');
    Route::get('module-unlocks/{enrollment}/index_data', [ModuleUnlocksController::class, 'index_data'])
        ->whereNumber('enrollment')->middleware('can:view_courses')->name('module-unlocks.index_data');
    Route::post('module-unlocks/{enrollment}/toggle', [ModuleUnlocksController::class, 'toggle'])
        ->whereNumber('enrollment')->middleware('can:edit_courses')->name('module-unlocks.toggle');

    /*
     *  Monitor Students (Student Journey) — admin-wide progress monitor
     *  (mirrors the trainer portal's Monitor Students, across all centers).
     * ---------------------------------------------------------------------
     */
    Route::get('journey', [StudentJourneyController::class, 'index'])
        ->middleware('can:view_courses')->name('journey.index');
    Route::get('journey/{enrollment}', [StudentJourneyController::class, 'show'])
        ->whereNumber('enrollment')->middleware('can:view_courses')->name('journey.show');

    /*
     *  Course Completion Report — per student × course video-watch & completion
     *  figures, driven by the content_views watch tracking.
     * ---------------------------------------------------------------------
     */
    Route::get('reports/course-completion', [CourseCompletionReportController::class, 'index'])
        ->middleware('can:view_courses')->name('reports.course-completion');
    Route::get('reports/course-completion/export', [CourseCompletionReportController::class, 'export'])
        ->middleware('can:view_courses')->name('reports.course-completion.export');
    Route::get('reports/course-completion/{enrollment}', [CourseCompletionReportController::class, 'show'])
        ->whereNumber('enrollment')->middleware('can:view_courses')->name('reports.course-completion.show');

    /*
     *  Content Coverage Report — which modules are missing a video, PDF,
     *  mindmap or assessment, and which courses have no FAQ.
     * ---------------------------------------------------------------------
     */
    Route::get('reports/content-coverage', [ContentCoverageReportController::class, 'index'])
        ->middleware('can:view_courses')->name('reports.content-coverage');
    Route::get('reports/content-coverage/export', [ContentCoverageReportController::class, 'export'])
        ->middleware('can:view_courses')->name('reports.content-coverage.export');

    /*
     *  Module Completion Report — the sign-off view: which modules staff have
     *  marked complete per student, matrixed when one course is selected.
     *  Complements Course Completion, which reports what was watched.
     * ---------------------------------------------------------------------
     */
    Route::get('reports/module-completion', [ModuleCompletionReportController::class, 'index'])
        ->middleware('can:view_courses')->name('reports.module-completion');
    Route::get('reports/module-completion/export', [ModuleCompletionReportController::class, 'export'])
        ->middleware('can:view_courses')->name('reports.module-completion.export');

    /*
     *  Student Tracking Report — one row per student rather than per
     *  enrollment: engagement across every course they hold, and how long since
     *  they last did anything. Gated on view_students, not view_courses; this is
     *  a report about people.
     * ---------------------------------------------------------------------
     */
    Route::get('reports/student-tracking', [StudentTrackingReportController::class, 'index'])
        ->middleware('can:view_students')->name('reports.student-tracking');
    Route::get('reports/student-tracking/export', [StudentTrackingReportController::class, 'export'])
        ->middleware('can:view_students')->name('reports.student-tracking.export');

    /*
     *  Content Upload Report — the file inventory: what was uploaded, where it
     *  lives, how much it weighs and whether it is still on disk.
     * ---------------------------------------------------------------------
     */
    Route::get('reports/content-uploads', [ContentUploadReportController::class, 'index'])
        ->middleware('can:view_courses')->name('reports.content-uploads');
    Route::get('reports/content-uploads/export', [ContentUploadReportController::class, 'export'])
        ->middleware('can:view_courses')->name('reports.content-uploads.export');

    /*
     *  PDF Conversion Report — flipbook rasterization health, and the screen the
     *  dashboard's "PDF conversions failed" tile points at. Viewing needs
     *  view_courses; re-queueing a conversion and clearing a stale status are
     *  writes and need edit_courses, matching the module-unlock toggle.
     * ---------------------------------------------------------------------
     */
    Route::get('reports/pdf-conversions', [PdfConversionReportController::class, 'index'])
        ->middleware('can:view_courses')->name('reports.pdf-conversions');
    Route::get('reports/pdf-conversions/export', [PdfConversionReportController::class, 'export'])
        ->middleware('can:view_courses')->name('reports.pdf-conversions.export');
    Route::post('reports/pdf-conversions/retry-all', [PdfConversionReportController::class, 'retryAll'])
        ->middleware('can:edit_courses')->name('reports.pdf-conversions.retry-all');
    Route::post('reports/pdf-conversions/clear-stale', [PdfConversionReportController::class, 'clearStale'])
        ->middleware('can:edit_courses')->name('reports.pdf-conversions.clear-stale');
    Route::post('reports/pdf-conversions/{content}/retry', [PdfConversionReportController::class, 'retry'])
        ->whereNumber('content')->middleware('can:edit_courses')->name('reports.pdf-conversions.retry');
});

/*
* Course editor — a controller-rendered page whose "Modules & Content" tab is a
* Vue 3 island (see CourseModulesPayload + resources/js/backend/course-modules).
* The remaining tabs are still Livewire managers pending their own migration.
*
* The full-page-Livewire course editors (CourseShow / -live / -classic) were
* removed as part of the migration off Livewire — this single page replaces them.
*
* The full-page managers below are still Livewire and are registered outside the
* namespaced backend group so their component class route action isn't prefixed
* with the backend controller namespace.
*/
Route::group(['as' => 'backend.', 'middleware' => ['web', 'auth', 'can:view_backend'], 'prefix' => 'admin'], function () {
    // Default course editor (same edit_courses gate the previous Livewire page used).
    Route::get('courses/{course}', [BackendCoursesController::class, 'show'])
        ->middleware('can:edit_courses')->whereNumber('course')->name('courses.show');

    // Question-bank manager (Vue island + REST). Every lookup is scoped to the
    // course/quiz in the URL, so a tampered id 404s instead of reaching another
    // course's bank.
    Route::middleware('can:edit_courses')->whereNumber(['course', 'quiz', 'question'])->group(function () {
        $q = 'courses/{course}/quizzes/{quiz}/questions';

        Route::get($q, [QuizQuestionsController::class, 'index'])->name('courses.quizzes.questions.index');
        Route::get("{$q}/data", [QuizQuestionsController::class, 'data'])->name('courses.quizzes.questions.data');
        Route::post($q, [QuizQuestionsController::class, 'store'])->name('courses.quizzes.questions.store');
        // Declared before {question} so neither is swallowed by the wildcard.
        Route::post("{$q}/import", [QuizQuestionsController::class, 'import'])->name('courses.quizzes.questions.import');
        Route::post("{$q}/retranslate-all", [QuizQuestionsController::class, 'retranslateAll'])->name('courses.quizzes.questions.retranslate-all');
        Route::put("{$q}/{question}", [QuizQuestionsController::class, 'update'])->name('courses.quizzes.questions.update');
        Route::delete("{$q}/{question}", [QuizQuestionsController::class, 'destroy'])->name('courses.quizzes.questions.destroy');
        Route::post("{$q}/{question}/retranslate", [QuizQuestionsController::class, 'retranslate'])->name('courses.quizzes.questions.retranslate');
        Route::put("{$q}/{question}/translations/{locale}", [QuizQuestionsController::class, 'saveTranslation'])->name('courses.quizzes.questions.translation');
    });

    // Per-module Course FAQ manager (Vue island + REST) — reached from each
    // module's "Course FAQ" bar on the Modules & Content tab. Every lookup is
    // scoped to the course/module in the URL, so a tampered id 404s.
    Route::middleware('can:edit_courses')->whereNumber(['course', 'module', 'faq'])->group(function () {
        $f = 'courses/{course}/modules/{module}/faq';

        Route::get($f, [ModuleFaqManagerController::class, 'index'])->name('courses.modules.faq.index');
        Route::get("{$f}/data", [ModuleFaqManagerController::class, 'data'])->name('courses.modules.faq.data');
        Route::post($f, [ModuleFaqManagerController::class, 'store'])->name('courses.modules.faq.store');
        // Declared before {faq} so it is not swallowed by the wildcard.
        Route::post("{$f}/import", [ModuleFaqManagerController::class, 'import'])->name('courses.modules.faq.import');
        Route::put("{$f}/{faq}", [ModuleFaqManagerController::class, 'update'])->name('courses.modules.faq.update');
        Route::delete("{$f}/{faq}", [ModuleFaqManagerController::class, 'destroy'])->name('courses.modules.faq.destroy');
    });

    // Admin-wide Assessment Test retakes manager (all courses): list / grant /
    // revoke. Viewing needs view_courses; the grant / revoke actions re-check
    // edit_courses in the controller, so a read-only admin can look but not touch.
    Route::middleware('can:view_courses')->group(function () {
        Route::get('quiz-retakes', [QuizRetakesController::class, 'index'])->name('quiz-retakes.index');
        Route::get('quiz-retakes/rows', [QuizRetakesController::class, 'rows'])->name('quiz-retakes.rows');
        Route::get('quiz-retakes/students/{student}', [QuizRetakesController::class, 'managed'])
            ->whereNumber('student')->name('quiz-retakes.managed');
        Route::post('quiz-retakes/grant', [QuizRetakesController::class, 'grant'])->name('quiz-retakes.grant');
        Route::delete('quiz-retakes/grants/{grant}', [QuizRetakesController::class, 'revoke'])
            ->whereNumber('grant')->name('quiz-retakes.revoke');
    });
});
