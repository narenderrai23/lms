<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Assessment\Models\AssessmentRetakeGrant;
use Modules\Course\Http\Requests\StoreCourseRequest;
use Modules\Course\Http\Requests\UpdateCourseRequest;
use Modules\Course\Models\Course;
use Modules\Course\Services\CourseAssessmentsPayload;
use Modules\Course\Services\CourseEnrollmentsPayload;
use Modules\Course\Services\CourseMindmap;
use Modules\Course\Services\CourseModulesPayload;
use Modules\Course\Services\CourseReelsPayload;
use Modules\Student\Models\Student;
use Yajra\DataTables\DataTables;

class CoursesController extends BackendBaseController
{
    use Authorizable;

    public function __construct()
    {
        // Page Title
        $this->module_title = 'Courses';

        // module name
        $this->module_name = 'courses';

        // directory path of the module
        $this->module_path = 'course::backend';

        // module icon
        $this->module_icon = 'ti ti-sun';

        // module model name, path
        $this->module_model = "Modules\Course\Models\Course";
    }

    /**
     * Retrieves the data for the index page of the module.
     *
     * The courses table uses `title` instead of the base controller's
     * default `name` column, so we alias it to keep the datatable view working.
     */
    public function index_data(): JsonResponse
    {
        extract($this->moduleContext());

        $module_action = 'List';

        $page_heading = label_case($module_title);
        $title = $page_heading.' '.label_case($module_action);

        $$module_name = $module_model::select('id', 'code', 'title as name', 'cover_image', 'updated_at')
            ->with('media') // eager-load the cover so the thumbnail column doesn't N+1
            ->withCount('modules');

        return DataTables::of($$module_name)
            ->addColumn('action', function ($data) {
                $module_name = $this->module_name;

                // showDelete adds a soft-delete button so courses can be sent to the
                // Trash (restorable via backend.courses.trashed).
                return view(view: 'backend.includes.action_column', data: compact('module_name', 'data'))
                    ->with('showDelete', true);
            })
            // Small cover thumbnail (falls back to a placeholder when a course has no cover).
            ->addColumn('thumbnail', function ($data) {
                $url = $data->thumbnail_small_url;

                if ($url) {
                    return '<img src="'.e($url).'" alt="" class="rounded" '
                        .'style="width:44px;height:44px;object-fit:cover;">';
                }

                return '<span class="d-inline-flex align-items-center justify-content-center rounded bg-light '
                    .'text-muted border" style="width:44px;height:44px;"><i class="ti ti-photo"></i></span>';
            })
            // Number of modules belonging to the course (from withCount above).
            ->editColumn('modules_count', fn ($data) => $data->modules_count)
            // Return the raw title and let DataTables escape it once on the client.
            // Pre-escaping here (e.g. a Blade `{{$name}}` string in a rawColumn)
            // double-encodes titles containing "&", so "Yoga & Mindfulness"
            // would render as the literal "Yoga &amp; Mindfulness".
            ->editColumn('name', fn ($data) => $data->name)
            ->editColumn('updated_at', function ($data) {
                $diff = Carbon::now()->diffInHours($data->updated_at);

                if ($diff < 25) {
                    return $data->updated_at->diffForHumans();
                }

                return $data->updated_at->isoFormat('llll');
            })
            ->rawColumns(['action', 'thumbnail'])
            ->orderColumns(['id'], '-:column $1')
            ->make(true);
    }

    /**
     * Show a course with its modules and content (managed inline on this page).
     *
     * Overrides the base show() only to eager-load modules.contents so the
     * "Modules & Content" panel can render without N+1 queries.
     */
    public function show($id): View
    {
        extract($this->moduleContext());

        $module_action = 'Show';

        $$module_name_singular = $module_model::with([
            'modules.contents',
            'modules.quiz' => fn ($q) => $q->withCount('questions'),
            'quizzes' => fn ($q) => $q->withCount('questions'),
            'enrollments.student:id,name,enrollment_number',
        ])->findOrFail($id);

        $course = $$module_name_singular;

        // progressPercent() reads $enrollment->course->modules. Every enrollment
        // here belongs to this course, so point the relation at the already-loaded
        // instance instead of triggering a (disabled) lazy load per enrollment.
        $course->enrollments->each(fn ($enrollment) => $enrollment->setRelation('course', $course));

        // Students not yet enrolled in this course, for the inline enroll dropdown.
        $enrolledStudentIds = $course->enrollments->pluck('student_id')->all();
        $availableStudents = Student::whereNotIn('id', $enrolledStudentIds)
            ->orderBy('name')
            ->get(['id', 'name', 'enrollment_number']);

        // Outstanding (unconsumed) Assessment Test retake grants for this course.
        $retakeGrants = AssessmentRetakeGrant::with(['student:id,name,enrollment_number', 'quiz:id,title'])
            ->whereIn('module_assessment_id', $course->quizzes->pluck('id'))
            ->unconsumed()
            ->latest('id')
            ->get();

        // State the "Modules & Content" and "Reels" Vue islands boot from (module
        // tree / reel list + the action URLs they drive mutations over as JSON).
        $modulesPayload = CourseModulesPayload::for($course);
        $reelsPayload = CourseReelsPayload::for($course);
        $enrollmentsPayload = CourseEnrollmentsPayload::for($course);
        $assessmentsPayload = CourseAssessmentsPayload::for($course);

        logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

        return view(
            view: "{$module_path}.{$module_name}.show",
            data: compact('module_title', 'module_name', 'module_path', 'module_icon', 'module_name_singular', 'module_action', "{$module_name_singular}", 'availableStudents', 'retakeGrants', 'modulesPayload', 'reelsPayload', 'enrollmentsPayload', 'assessmentsPayload')
        );
    }

    /**
     * Full-course mind map: the whole course chain (course → modules → contents)
     * rendered as an interactive markmap, using the same client viewer the
     * per-content mind-map outlines use.
     */
    public function mindmap($id): View
    {
        $course = Course::findOrFail($id);

        $tree = CourseMindmap::tree($course);

        logUserAccess('Courses Mind Map | Id: '.$course->id);

        return view('course::backend.courses.mindmap', compact('course', 'tree'));
    }

    /**
     * Store a new course, handling the optional cover-image upload.
     *
     * The cover image is stored through the Spatie media library (collection
     * "courses") so it gets the thumb/thumb300 conversions; the public URL is
     * mirrored into the courses.cover_image column for convenient access.
     */
    public function store(Request $request): RedirectResponse
    {
        extract($this->moduleContext());

        $module_action = 'Store';

        // Validation lives in the FormRequest. The base controller's store() is
        // typed store(Request $request), so we can't method-inject a narrower
        // FormRequest here — resolve it from the container, which validates.
        app(StoreCourseRequest::class);

        $attributes = $request->except(['_token', '_method', 'cover_image', 'image_remove']);
        $attributes['slug'] = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : Str::slug($request->input('title'));

        $course = $module_model::create($attributes);

        if ($request->hasFile('cover_image')) {
            $media = $course->addMedia($request->file('cover_image'))->toMediaCollection($module_name);
            $course->forceFill(['cover_image' => $media->getUrl()])->save();
        }

        flash("New '".Str::singular($module_title)."' Added")->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$course->id);

        return redirect()->route("backend.{$module_name}.show", $course->id);
    }

    /**
     * Update a course, replacing or removing the cover image when requested.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        extract($this->moduleContext());

        $module_action = 'Update';

        // Validation lives in the FormRequest (resolved from the container because
        // the base update() signature is typed update(Request $request, $id)).
        app(UpdateCourseRequest::class);

        $course = $module_model::findOrFail($id);

        $attributes = $request->except(['_token', '_method', 'cover_image', 'image_remove']);
        $attributes['slug'] = $request->filled('slug')
            ? Str::slug($request->input('slug'))
            : Str::slug($request->input('title'));

        $course->update($attributes);

        // Replace the cover image with a freshly uploaded file.
        // The "courses" collection is single-file, so adding a new cover
        // automatically replaces (and cleans up) the previous one.
        if ($request->hasFile('cover_image')) {
            $media = $course->addMedia($request->file('cover_image'))->toMediaCollection($module_name);
            $course->forceFill(['cover_image' => $media->getUrl()])->save();
        }

        // Remove the existing cover image when the checkbox is ticked.
        if ($request->input('image_remove') === 'image_remove') {
            $course->getMedia($module_name)->first()?->delete();
            $course->forceFill(['cover_image' => null])->save();
        }

        flash(Str::singular($module_title)."' Updated Successfully")->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$course->id);

        return redirect()->route("backend.{$module_name}.show", $course->id);
    }
}
