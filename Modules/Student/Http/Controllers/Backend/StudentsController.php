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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\MailManager\Models\EmailTemplate;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Models\Student;
use Modules\Student\Models\StudentDocument;
use Modules\Student\Models\StudentProfile;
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

        // Breadcrumb filters (sent by the datatable ajax payload).
        if (($status = request('filter_status')) !== null && $status !== '') {
            $data->where('students.status', (int) $status);
        }

        if ($centerId = request('filter_center')) {
            $data->where('students.center_id', (int) $centerId);
        }

        return DataTables::of($data)
            ->addColumn('status_label', function ($r) {
                // Demo (SmartHR) status badge: soft colour + leading dot icon.
                [$label, $class] = match ((int) $r->status) {
                    1       => [__('Active'),   'badge-success'],
                    0       => [__('Inactive'), 'badge-danger'],
                    2       => [__('Pending'),  'badge-warning'],
                    default => [__('Unknown'),  'badge-secondary'],
                };

                return '<span class="badge '.$class.' d-inline-flex align-items-center badge-xs">'
                    .'<i class="ti ti-point me-1"></i>'.e($label).'</span>';
            })
            ->addColumn('preferred_language', fn ($r) => $r->preferred_language
                ? (\Modules\Language\Models\Language::nameFor($r->preferred_language) ?? $r->preferred_language)
                : '—')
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
                    ->with('magicLinkType', 'student')
                    ->with('magicLinkDirect', true)
                    ->render();
            })
            ->editColumn('name', function ($r) {
                // Demo (SmartHR) name cell: avatar + linked name + small subtext.
                $avatar  = $r->avatar ? asset($r->avatar) : asset('img/default-avatar.jpg');
                $showUrl = route('backend.students.show', $r->id);
                $subtext = $r->enrollment_number ?: ($r->center?->name ?? '');

                return '<div class="d-flex align-items-center">'
                    .'<a href="'.e($showUrl).'" class="avatar avatar-md">'
                    .'<img src="'.e($avatar).'" class="img-fluid rounded-circle" alt="'.e($r->name).'" style="object-fit:cover;"></a>'
                    .'<div class="ms-2">'
                    .'<p class="text-dark mb-0"><a href="'.e($showUrl).'">'.e($r->name).'</a></p>'
                    .($subtext ? '<span class="fs-12">'.e($subtext).'</span>' : '')
                    .'</div>'
                    .'</div>';
            })
            ->editColumn('email', function ($r) {
                // Contact cell: email on top, mobile beneath as subtext — the two
                // used to be separate columns.
                $email = $r->email
                    ? '<a href="mailto:'.e($r->email).'">'.e($r->email).'</a>'
                    : '—';

                return '<p class="text-dark mb-0">'.$email.'</p>'
                    .($r->mobile
                        ? '<span class="fs-12"><a href="tel:'.e($r->mobile).'" class="text-muted">'.e($r->mobile).'</a></span>'
                        : '');
            })
            // The merged cell still has to be findable by either value: yajra runs
            // this callback for the global search box too, not just column search.
            ->filterColumn('email', function ($query, $keyword) {
                $like = '%'.$keyword.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('students.email', 'like', $like)
                        ->orWhere('students.mobile', 'like', $like);
                });
            })
            ->editColumn('enrollment_number', fn ($r) => $r->enrollment_number
                ? '<span class="badge bg-secondary">'.e($r->enrollment_number).'</span>'
                : '—')
            ->editColumn('updated_at', function ($row) {
                $diff = Carbon::now()->diffInHours($row->updated_at);

                return $diff < 25
                    ? $row->updated_at->diffForHumans()
                    : $row->updated_at->isoFormat('llll');
            })
            ->rawColumns(['name', 'email', 'enrollment_number', 'courses', 'status_label', 'action'])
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
     * Edit form. Overrides the base edit() to eager-load the 1:1 profile and
     * uploaded documents (lazy loading is disabled in non-production).
     */
    public function edit($id): View
    {
        extract($this->moduleContext());

        $module_action = 'Edit';

        $student = Student::with(['profile', 'documents'])->findOrFail($id);

        logUserAccess($module_title.' '.$module_action.' | Id: '.$student->id);

        return view("{$module_path}.{$module_name}.edit", compact(
            'module_title', 'module_name', 'module_path', 'module_icon',
            'module_action', 'module_name_singular', 'student'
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
     * Select2 AJAX feed of active courses (id => course id, text => title).
     */
    public function coursesAjax(Request $request): JsonResponse
    {
        return $this->select2Feed(
            Course::active()->orderBy('title'),
            'title',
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
     * Store a new student. No credentials are set here — students sign in with
     * a one-time code sent to their email or mobile.
     */
    public function store(Request $request): RedirectResponse
    {
        // Validation lives in the FormRequest. The base controller's store() is
        // typed store(Request $request), so we can't method-inject a narrower
        // FormRequest here — resolve it from the container, which validates.
        $validated = app(StoreStudentRequest::class)->validated();

        extract($this->moduleContext());

        $module_action = 'Store';

        $data = collect($validated)->except($this->nonStudentKeys())->all();

        // Profile image → stored on the public disk; the path lands in the avatar column.
        if ($request->hasFile('avatar')) {
            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/students', 'public');
        }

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

        // Supplementary 1:1 profile and uploaded documents (outside the txn:
        // file IO is not transactional).
        $this->syncProfile($student, $validated);
        $this->storeDocuments($student, $request);

        $this->sendWelcomeEmail($student);

        flash("New '".Str::singular($module_title)."' Added. ".__('The student signs in with a one-time code sent to their email or mobile.'))->success()->important();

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
            'mobile'    => $student->mobile,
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
     * Update an existing student. There are no credentials to change — students
     * sign in with a one-time code.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $validated = app(UpdateStudentRequest::class)->validated();

        extract($this->moduleContext());

        $module_action = 'Update';

        $data = collect($validated)->except($this->nonStudentKeys())->all();

        // Replace the profile image when a new file is uploaded (old file cleaned up).
        if ($request->hasFile('avatar')) {
            $old = Student::find($id)?->avatar;
            if ($old && str_starts_with($old, 'storage/')) {
                Storage::disk('public')->delete(substr($old, strlen('storage/')));
            }
            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/students', 'public');
        }

        $student = DB::transaction(function () use ($data, $id) {
            $record = Student::findOrFail($id);
            $record->update($data);

            return $record;
        });

        $this->syncProfile($student, $validated);
        $this->storeDocuments($student, $request);

        flash(Str::singular($module_title).' Updated Successfully')->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$student->id}");

        return redirect()->route("backend.{$module_name}.show", $student->id);
    }

    /**
     * Validated keys that are NOT student columns (handled separately):
     * enrolment, avatar, the 1:1 profile fields and the document uploads.
     *
     * @return array<int, string>
     */
    protected function nonStudentKeys(): array
    {
        return array_merge(
            ['courses', 'avatar', 'documents', 'documents_other'],
            StudentProfile::editableFields()
        );
    }

    /**
     * Create/update the student's 1:1 profile row from the validated payload.
     * No-op when nothing was submitted and no profile exists yet.
     */
    protected function syncProfile(Student $student, array $validated): void
    {
        $profileData = collect($validated)->only(StudentProfile::editableFields())->all();

        if ($student->profile()->doesntExist() && collect($profileData)->filter(fn ($v) => filled($v))->isEmpty()) {
            return;
        }

        // hasOne()->updateOrCreate scopes student_id via the relation.
        $student->profile()->updateOrCreate([], $profileData);
    }

    /**
     * Persist uploaded documents. Single-slot types replace any existing file of
     * the same type; "other" certificates are appended.
     */
    protected function storeDocuments(Student $student, Request $request): void
    {
        $dir = 'students/documents/'.$student->id;

        foreach (StudentDocument::singleSlotTypes() as $type) {
            $file = $request->file("documents.$type");
            if (! $file) {
                continue;
            }

            // Replace the previous file of this type (model deleting hook removes it from disk).
            $student->documents()->where('type', $type)->get()->each->delete();

            $student->documents()->create([
                'type'          => $type,
                'file_path'     => 'storage/'.$file->store($dir, 'public'),
                'original_name' => $file->getClientOriginalName(),
            ]);
        }

        foreach ((array) $request->file('documents_other', []) as $file) {
            if (! $file) {
                continue;
            }

            $student->documents()->create([
                'type'          => 'other',
                'file_path'     => 'storage/'.$file->store($dir, 'public'),
                'original_name' => $file->getClientOriginalName(),
            ]);
        }
    }
}
