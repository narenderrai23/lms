<?php

namespace Modules\Trainer\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use App\Http\Controllers\Concerns\SyncsPanelRoles;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Trainer\Http\Requests\StoreTrainerRequest;
use Modules\Trainer\Http\Requests\UpdateTrainerRequest;
use Modules\Trainer\Models\Trainer;
use Yajra\DataTables\DataTables;

class TrainersController extends BackendBaseController
{
    use Authorizable;
    use SyncsPanelRoles;

    public function __construct()
    {
        // Page Title
        $this->module_title = 'Trainers';

        // module name
        $this->module_name = 'trainers';

        // directory path of the module
        $this->module_path = 'trainer::backend';

        // module icon
        $this->module_icon = 'ph-light ph-chalkboard-teacher';

        // module model name, path
        $this->module_model = Trainer::class;
    }

    /**
     * Overview page: every trainer with the centers assigned to them, in a table.
     */
    public function centerAssignments(): \Illuminate\Contracts\View\View
    {
        extract($this->moduleContext());

        $module_action = 'Center Assignments';

        $trainers = Trainer::with('centers:id,name,code')
            ->orderBy('name')
            ->get();

        return view('trainer::backend.trainers.center-assignments', compact(
            'trainers',
            'module_title',
            'module_name',
            'module_path',
            'module_icon',
            'module_action'
        ));
    }

    /**
     * Server-side datatable feed.
     */
    public function index_data(): JsonResponse
    {
        $data = Trainer::select('trainers.*');

        return DataTables::of($data)
            ->addColumn('status_label', fn ($r) => $r->status_label)
            ->addColumn('action', function ($row) {
                $module_name = $this->module_name;

                return view('backend.includes.action_column', compact('module_name'))
                    ->with('data', $row)
                    ->with('magicLinkType', 'trainer')
                    ->with('magicLinkDirect', true);
            })
            ->editColumn('name', fn ($r) => '<strong>'.e($r->name).'</strong>')
            ->editColumn('specialization', fn ($r) => $r->specialization ? e($r->specialization) : '—')
            ->editColumn('updated_at', function ($row) {
                $diff = Carbon::now()->diffInHours($row->updated_at);

                return $diff < 25
                    ? $row->updated_at->diffForHumans()
                    : $row->updated_at->isoFormat('llll');
            })
            ->rawColumns(['name', 'status_label', 'action'])
            ->make(true);
    }

    /**
     * Store a new trainer. Password is auto-generated; admin resets later.
     */
    public function store(Request $request): RedirectResponse
    {
        // The base controller's store() is typed store(Request $request), so we
        // can't method-inject a narrower FormRequest — resolve it from the
        // container, which validates.
        app(StoreTrainerRequest::class);

        extract($this->moduleContext());

        $module_action = 'Store';

        $data = $request->except(['_token', '_method', 'password', 'avatar', 'centers', 'roles', 'roles_submitted']);
        $data['password'] = Str::password(12);

        // Profile image → stored on the public disk; the path lands in the avatar column.
        if ($request->hasFile('avatar')) {
            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/trainers', 'public');
        }

        $trainer = DB::transaction(function () use ($data, $request) {
            $trainer = Trainer::create($data);
            $trainer->centers()->sync($request->input('centers', []));

            return $trainer;
        });

        $this->syncPanelRoles($request, $trainer, 'trainer', 'trainer');

        flash("New '".Str::singular($module_title)."' Added. A random password was generated — use password reset to set credentials.")->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$trainer->id}");

        return redirect("admin/{$module_name}");
    }

    /**
     * Update an existing trainer. Password is never changed here.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        app(UpdateTrainerRequest::class);

        extract($this->moduleContext());

        $module_action = 'Update';

        $data = $request->except(['_token', '_method', 'password', 'avatar', 'centers', 'roles', 'roles_submitted']);

        // Replace the profile image when a new file is uploaded (old file cleaned up).
        if ($request->hasFile('avatar')) {
            $old = Trainer::find($id)?->avatar;
            if ($old && str_starts_with($old, 'storage/')) {
                Storage::disk('public')->delete(substr($old, strlen('storage/')));
            }
            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/trainers', 'public');
        }

        $trainer = DB::transaction(function () use ($data, $request, $id) {
            $record = Trainer::findOrFail($id);
            $record->update($data);
            $record->centers()->sync($request->input('centers', []));

            return $record;
        });

        $this->syncPanelRoles($request, $trainer, 'trainer', 'trainer');

        flash(Str::singular($module_title).' Updated Successfully')->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$trainer->id}");

        return redirect()->route("backend.{$module_name}.show", $trainer->id);
    }
}
