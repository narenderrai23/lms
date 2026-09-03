<?php

namespace Modules\Center\Http\Controllers\Backend;

use App\Http\Controllers\Concerns\SyncsPanelRoles;
use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use App\Http\Controllers\Concerns\ProvidesSelect2Feed;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Center\Http\Requests\StoreCenterRequest;
use Modules\Center\Http\Requests\UpdateCenterRequest;
use Modules\Center\Models\Center;
use Yajra\DataTables\DataTables;

class CentersController extends BackendBaseController
{
    use Authorizable;
    use ProvidesSelect2Feed;
    use SyncsPanelRoles;

    public function __construct()
    {
        $this->module_title = 'Centers';
        $this->module_name  = 'centers';
        $this->module_path  = 'center::backend';
        $this->module_icon  = 'ph-light ph-buildings';
        $this->module_model = Center::class;
    }

    /**
     * Select2 AJAX feed of centers (id => center id, text => name).
     */
    public function select2(Request $request): JsonResponse
    {
        return $this->select2Feed(Center::orderBy('name'), 'name', $request, 'id');
    }

    /** @override */
    public function store(Request $request): RedirectResponse
    {
        // Validation handled by StoreCenterRequest (resolved from the container so
        // we can keep the BackendBaseController-compatible Request signature).
        // prepareForValidation() uppercases code/gst_no before validation.
        $data = collect(app(StoreCenterRequest::class)->validated())->except('avatar')->all();

        extract($this->moduleContext());

        $module_action = 'Store';

        // Profile/logo image → stored on the public disk; the path lands in the avatar column.
        if ($request->hasFile('avatar')) {
            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/centers', 'public');
        }

        $center = DB::transaction(fn () => Center::create($data));

        $this->syncPanelRoles($request, $center, 'center', 'center');

        flash("New '".Str::singular($module_title)."' Added")->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$center->id}");

        return redirect("admin/{$module_name}");
    }

    /** @override */
    public function update(Request $request, $id): RedirectResponse
    {
        // Validation handled by UpdateCenterRequest (resolved from the container so
        // we can keep the BackendBaseController-compatible Request signature).
        // prepareForValidation() uppercases code/gst_no before validation.
        $data = collect(app(UpdateCenterRequest::class)->validated())->except('avatar')->all();

        extract($this->moduleContext());

        $module_action = 'Update';

        // Replace the profile/logo image when a new file is uploaded (old file cleaned up).
        if ($request->hasFile('avatar')) {
            $old = Center::find($id)?->avatar;
            if ($old && str_starts_with($old, 'storage/')) {
                Storage::disk('public')->delete(substr($old, strlen('storage/')));
            }
            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/centers', 'public');
        }

        $center = DB::transaction(function () use ($data, $id) {
            $record = Center::findOrFail($id);
            $record->update($data);

            return $record;
        });

        $this->syncPanelRoles($request, $center, 'center', 'center');

        flash(Str::singular($module_title)." Updated Successfully")->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$center->id}");

        return redirect()->route("backend.{$module_name}.show", $center->id);
    }

    public function edit($id): View
    {
        extract($this->moduleContext());

        $module_action = 'Edit';

        $$module_name_singular = $module_model::with('state.country')->findOrFail($id);

        logUserAccess("{$module_title} {$module_action} | Id: ".$$module_name_singular->id);

        return view(
            view: "{$module_path}.{$module_name}.edit",
            data: compact('module_title', 'module_name', 'module_path', 'module_icon', 'module_action', 'module_name_singular', "{$module_name_singular}")
        );
    }

    public function index_data(): JsonResponse
    {
        $data = Center::with('state')
            ->select('centers.*');

        return DataTables::of($data)
            ->addColumn('state',        fn ($r) => $r->state?->name    ?? '—')
            ->addColumn('status_label', fn ($r) => $r->status_label)
            ->addColumn('action', function ($row) {
                $module_name = $this->module_name;
                return view('backend.includes.action_column', compact('module_name'))
                    ->with('data', $row)
                    ->with('magicLinkType', 'center');
            })
            ->editColumn('name', fn ($r) => '<strong>' . e($r->name) . '</strong>')
            ->editColumn('code', fn ($r) => $r->code
                ? '<span class="badge bg-secondary">' . e($r->code) . '</span>'
                : '—')
            ->editColumn('updated_at', function ($row) {
                $diff = Carbon::now()->diffInHours($row->updated_at);
                return $diff < 25
                    ? $row->updated_at->diffForHumans()
                    : $row->updated_at->isoFormat('llll');
            })
            ->rawColumns(['name', 'code', 'status_label', 'action'])
            ->make(true);
    }
}
