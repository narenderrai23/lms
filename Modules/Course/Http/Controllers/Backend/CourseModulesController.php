<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Course\Http\Requests\ReorderRequest;
use Modules\Course\Http\Requests\StoreCourseModuleRequest;
use Modules\Course\Http\Requests\UpdateCourseModuleRequest;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;
use Modules\Course\Services\CourseModulesPayload;
use Modules\Course\Services\CourseModuleWriter;

class CourseModulesController extends Controller
{
    public function __construct(private CourseModuleWriter $moduleWriter)
    {
    }

    /**
     * Standalone listing of every course module across all courses.
     *
     * Modules are normally managed inline on the course show page; this gives
     * the admin a single page to browse them all, optionally filtered by
     * course or kind, with a link back to each parent course.
     */
    public function index(Request $request): View
    {
        $module_title  = 'Course Modules';
        $module_name   = 'courses';
        $module_icon   = 'ti ti-list-check';
        $module_action = 'List';

        $modules = CourseModule::query()
            ->with('course:id,title')
            ->withCount('contents')
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->integer('course_id')))
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->input('kind')))
            ->orderBy('course_id')
            ->orderBy('position')
            ->paginate(20)
            ->withQueryString();

        // Courses for the filter dropdown.
        $courses = Course::orderBy('title')->get(['id', 'title']);

        logUserAccess('Course Modules List');

        return view('course::backend.courses.modules.index', compact(
            'modules', 'courses', 'module_title', 'module_name', 'module_icon', 'module_action'
        ));
    }

    /**
     * Show a single module with its content list.
     *
     * Scoped to the parent course so a module id from another course
     * can't be viewed through a mismatched URL.
     */
    public function show(int $course, int $module): View
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->with('contents')
            ->findOrFail($module);

        logUserAccess("Course Module Show | Course: {$courseModel->id} | Module: {$courseModule->id}");

        return view('course::backend.courses.modules.show', [
            'course'        => $courseModel,
            'courseModule'  => $courseModule,
            'module_title'  => 'Course Modules',
            'module_name'   => 'courses',
            'module_icon'   => 'ti ti-sun',
            'module_action' => 'Show',
        ]);
    }

    /**
     * Show the edit form for a single module.
     *
     * Scoped to the parent course so a module id from another course
     * can't be edited through a mismatched URL.
     */
    public function edit(int $course, int $module): View
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->with('contents')
            ->findOrFail($module);

        logUserAccess("Course Module Edit | Course: {$courseModel->id} | Module: {$courseModule->id}");

        return view('course::backend.courses.modules.edit', [
            'course'        => $courseModel,
            'courseModule'  => $courseModule,
            'module_title'  => 'Course Modules',
            'module_name'   => 'courses',
            'module_icon'   => 'ti ti-list-check',
            'module_action' => 'Edit',
        ]);
    }

    /**
     * Store a new module under the given course.
     */
    public function store(StoreCourseModuleRequest $request, int $course): RedirectResponse|JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $module = $this->moduleWriter->create($courseModel, [
            'title'                     => $request->input('title'),
            'summary'                   => $request->input('summary'),
            'kind'                      => $request->input('kind'),
            'requires_trainer_approval' => $request->boolean('requires_trainer_approval'),
        ]);

        logUserAccess("Course Module Store | Course: {$courseModel->id} | Module: {$module->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'notice'  => 'Module added to course.',
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        flash('Module added to course.')->success()->important();

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * Update an existing module's editable fields.
     */
    public function update(UpdateCourseModuleRequest $request, int $course, int $module): RedirectResponse|JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $validated = $request->validated();

        $this->moduleWriter->update($courseModule, [
            'title'                     => $validated['title'],
            'summary'                   => $validated['summary'] ?? null,
            'kind'                      => $validated['kind'],
            'requires_trainer_approval' => $request->boolean('requires_trainer_approval'),
        ]);

        logUserAccess("Course Module Update | Course: {$courseModel->id} | Module: {$courseModule->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'notice'  => 'Module updated.',
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        flash('Module updated.')->success()->important();

        return redirect()->route('backend.courses.show', $courseModel->id);
    }

    /**
     * Persist a new drag-and-drop order for a course's modules.
     *
     * Expects {"order": [moduleId, moduleId, ...]} — only ids that actually
     * belong to this course are renumbered (1-based), so a tampered payload
     * can't touch another course's modules.
     */
    public function reorder(ReorderRequest $request, int $course): JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $validated = $request->validated();

        $ownedIds = $courseModel->modules()->pluck('id')->all();

        DB::transaction(function () use ($validated, $ownedIds) {
            $position = 1;
            foreach ($validated['order'] as $moduleId) {
                if (! in_array($moduleId, $ownedIds, true)) {
                    continue; // ignore ids that aren't this course's
                }
                CourseModule::where('id', $moduleId)->update(['position' => $position]);
                $position++;
            }
        });

        logUserAccess("Course Module Reorder | Course: {$courseModel->id}");

        return response()->json(['status' => 'ok']);
    }

    /**
     * Soft-delete a module (and its contents cascade via soft deletes).
     */
    public function destroy(Request $request, int $course, int $module): RedirectResponse|JsonResponse
    {
        $courseModel = Course::findOrFail($course);

        $courseModule = CourseModule::where('course_id', $courseModel->id)
            ->findOrFail($module);

        $this->moduleWriter->delete($courseModule);

        logUserAccess("Course Module Destroy | Course: {$courseModel->id} | Module: {$courseModule->id}");

        if ($request->expectsJson()) {
            return response()->json([
                'notice'  => 'Module removed.',
                'modules' => CourseModulesPayload::modules($courseModel),
            ]);
        }

        flash('Module removed.')->success()->important();

        return redirect()->route('backend.courses.show', $courseModel->id);
    }
}
