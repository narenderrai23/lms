<?php

namespace Modules\Student\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\MailManager\Models\EmailTemplate;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Models\Student;
use Yajra\DataTables\DataTables;

class StudentsController extends BackendBaseController
{
    use Authorizable;

    public function __construct()
    {
        // Page Title
        $this->module_title = 'Students';

        // module name
        $this->module_name = 'students';

        // directory path of the module
        $this->module_path = 'student::backend';

        // module icon
        $this->module_icon = 'ph-light ph-student';

        // module model name, path
        $this->module_model = Student::class;
    }

    /**
     * Server-side datatable feed.
     */
    public function index_data(): JsonResponse
    {
        $data = Student::select('students.*')->with(['center:id,name', 'enrollments.course:id,title']);

        return DataTables::of($data)
            ->addColumn('status_label', fn ($r) => $r->status_label)
            ->addColumn('center', fn ($r) => $r->center?->name ?? '—')
            ->addColumn('courses', function ($r) {
                $titles = $r->enrollments->map(fn ($e) => $e->course?->title)->filter();

                return $titles->isEmpty()
                    ? '—'
                    : $titles->map(fn ($t) => '<span class="badge bg-info">'.e($t).'</span>')->implode(' ');
            })
            ->addColumn('action', function ($row) {
                $module_name = $this->module_name;

                // The "Assign Course" trigger lives in the shared action_column
                // partial; enable it per-row with the assignCourse flag.
                return view('backend.includes.action_column', compact('module_name'))
                    ->with('data', $row)
                    ->with('assignCourse', true)
                    ->render();
            })
            ->editColumn('name', fn ($r) => '<strong>'.e($r->name).'</strong>')
            ->editColumn('enrollment_number', fn ($r) => $r->enrollment_number
                ? '<span class="badge bg-secondary">'.e($r->enrollment_number).'</span>'
                : '—')
            ->editColumn('updated_at', function ($row) {
                $diff = Carbon::now()->diffInHours($row->updated_at);

                return $diff < 25
                    ? $row->updated_at->diffForHumans()
                    : $row->updated_at->isoFormat('llll');
            })
            ->rawColumns(['name', 'enrollment_number', 'courses', 'status_label', 'action'])
            ->make(true);
    }

    /**
     * Show a student with their course enrollments and progress.
     *
     * Overrides the base show() to eager-load enrollments and provide the list
     * of courses the student is not yet enrolled in (for the inline assign form).
     */
    public function show($id): View
    {
        extract($this->moduleContext());

        $module_action = 'Show';

        // progressPercent() walks each enrollment's course->modules, so eager-load
        // the nested modules to avoid lazy-load (which is disabled) and N+1 queries.
        $student = Student::with([
            'enrollments.course:id,title',
            'enrollments.course.modules:id,course_id,position,requires_trainer_approval',
        ])->findOrFail($id);

        $enrolledCourseIds = $student->enrollments->pluck('course_id')->all();
        $availableCourses = Course::whereNotIn('id', $enrolledCourseIds)
            ->orderBy('title')
            ->get(['id', 'title']);

        logUserAccess($module_title.' '.$module_action.' | Id: '.$student->id);

        return view("{$module_path}.{$module_name}.show", compact(
            'module_title', 'module_name', 'module_path', 'module_icon',
            'module_name_singular', 'module_action', 'student', 'availableCourses'
        ));
    }

    /**
     * Select2 AJAX feed of active centers (id => center id, text => name).
     */
    public function centersAjax(Request $request): JsonResponse
    {
        return $this->select2Feed(
            Center::where('status', 1)->orderBy('name'),
            'name',
            $request,
            'id'
        );
    }

    /**
     * Shared select2 AJAX responder: searches $textColumn on the given query and
     * returns {results, pagination}. Each option's text is $textColumn; its id is
     * $idColumn when given (relational FK), otherwise the text value itself (for
     * fields that store a plain label string).
     */
    private function select2Feed($query, string $textColumn, Request $request, ?string $idColumn = null): JsonResponse
    {
        $idColumn = $idColumn ?? $textColumn;
        $search   = trim((string) $request->get('q', ''));
        $page     = max(1, (int) $request->get('page', 1));
        $perPage  = 20;

        if ($search !== '') {
            $query->where($textColumn, 'like', "%{$search}%");
        }

        $total = (clone $query)->count();
        $items = $query->forPage($page, $perPage)->get();

        return response()->json([
            'results' => $items->map(fn ($row) => [
                'id'   => $row->{$idColumn},
                'text' => $row->{$textColumn},
            ])->values(),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }

    /**
     * Store a new student. Password is auto-generated; admin resets later.
     */
    public function store(Request $request): RedirectResponse
    {
        // Validation lives in the FormRequest. The base controller's store() is
        // typed store(Request $request), so we can't method-inject a narrower
        // FormRequest here — resolve it from the container, which validates.
        $validated = app(StoreStudentRequest::class)->validated();

        extract($this->moduleContext());

        $module_action = 'Store';

        $data = collect($validated)->except('courses')->all();
        $data['password'] = Str::password(12);

        // Courses to enrol the new student in (creates course_enrollments rows).
        $courseIds = collect($validated['courses'] ?? [])->filter()->unique()->values();

        $student = DB::transaction(function () use ($data, $courseIds) {
            $student = Student::create($data);

            foreach ($courseIds as $courseId) {
                $student->enrollments()->create([
                    'course_id'  => $courseId,
                    'started_at' => now(),
                    'status'     => 1, // Active
                ]);
            }

            return $student;
        });

        $this->sendWelcomeEmail($student);

        flash("New '".Str::singular($module_title)."' Added. A random password was generated — use password reset to set credentials.")->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$student->id}");

        return redirect("admin/{$module_name}");
    }

    /**
     * Send the "welcome" email to a newly registered student using the
     * admin-managed MailManager template. Failures are logged, never thrown —
     * a mail/SMTP problem must not roll back or block student creation.
     */
    protected function sendWelcomeEmail(Student $student): void
    {
        // MailManager is an optional module; skip cleanly if it's unavailable.
        if (! class_exists(EmailTemplate::class)) {
            return;
        }

        $template = EmailTemplate::findByKey('welcome');

        if (! $template || empty($student->email)) {
            return;
        }

        $rendered = $template->render([
            'name'      => $student->name,
            'email'     => $student->email,
            'app_name'  => config('app.name'),
            'reset_url' => route('student.login'),
        ]);

        try {
            Mail::html($rendered['body'], function ($message) use ($student, $rendered) {
                $message->to($student->email)->subject($rendered['subject']);
            });
        } catch (\Throwable $e) {
            Log::warning("Welcome email failed for student {$student->id}: ".$e->getMessage());
        }
    }

    /**
     * Update an existing student. Password is never changed here.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $validated = app(UpdateStudentRequest::class)->validated();

        extract($this->moduleContext());

        $module_action = 'Update';

        $data = collect($validated)->except('courses')->all();

        $student = DB::transaction(function () use ($data, $id) {
            $record = Student::findOrFail($id);
            $record->update($data);

            return $record;
        });

        flash(Str::singular($module_title).' Updated Successfully')->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$student->id}");

        return redirect()->route("backend.{$module_name}.show", $student->id);
    }
}
