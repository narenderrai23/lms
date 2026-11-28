<?php

namespace App\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laracasts\Flash\Flash;
use Modules\Center\Models\Center;
use Modules\Trainer\Models\Trainer;

class RolesController extends Controller
{
    use Authorizable;

    public $module_title;

    public $module_name;

    public $module_path;

    public $module_icon;

    public $module_model;

    public function __construct()
    {
        // Page Title
        $this->module_title = 'Roles';

        // module name
        $this->module_name = 'roles';

        // directory path of the module
        $this->module_path = 'roles';

        // module icon
        $this->module_icon = 'ti ti-shield-lock';

        // module model name, path
        $this->module_model = "App\Models\Role";
    }

    /**
     * Retrieves all the records from the database and displays them in a paginated list.
     *
     * @return View
     */
    public function index()
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'List';

        // One table per panel, so hand the view a guard => roles map. Roles are a
        // small bounded set (one per job function per panel), so paginating would
        // only split a panel's group across pages for no benefit.
        $$module_name = $module_model::with('permissions')->withCount('users')
            ->orderBy('name')
            ->get()
            ->groupBy('guard_name');

        $guards = self::guards();

        logUserAccess($module_title.' '.$module_action);

        return view(
            view: "backend.{$module_path}.index",
            data: compact('module_title', 'module_name', "{$module_name}", 'module_icon', 'module_name_singular', 'module_action', 'guards')
        );
    }

    /**
     * Guards a role may belong to. The student panel is excluded: students have
     * no differentiated privileges (docs/ROLES_AND_PERMISSIONS.md §1).
     *
     * @return array<int, string>
     */
    public static function guards(): array
    {
        return ['web', 'center', 'trainer'];
    }

    /**
     * Coerce a requested guard to one we actually issue roles for.
     */
    public static function resolveGuard(?string $guard): string
    {
        return in_array($guard, self::guards(), true) ? $guard : 'web';
    }

    /**
     * Which model holds a guard's roles, where to link one, and what to call them.
     *
     * @return array{0: class-string, 1: string, 2: string}
     */
    public static function roleHolderPanel(string $guard): array
    {
        return match ($guard) {
            'center' => [Center::class, 'backend.centers.show', __('Centers')],
            'trainer' => [Trainer::class, 'backend.trainers.show', __('Trainers')],
            default => [User::class, 'backend.users.show', __('Users')],
        };
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'Create';

        $roles = Role::get();

        // A permission belongs to exactly one guard, and a role may only hold
        // permissions of its own guard — mixing them makes syncPermissions()
        // throw GuardDoesNotMatch. The guard is picked on the form and the page
        // reloads with ?guard=, so the picker only ever offers valid choices.
        $guards = self::guards();
        $guard = self::resolveGuard(request('guard'));
        $permissions = Permission::query()
            ->where('guard_name', $guard)
            ->select('name', 'id')
            ->orderBy('id')
            ->get();

        logUserAccess($module_title.' '.$module_action);

        return view(view: "backend.{$module_name}.create", data: compact('module_title', 'module_name', 'module_icon', 'module_action', 'roles', 'permissions', 'guards', 'guard'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return View
     */
    public function store(Request $request)
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'Store';

        $validated_data = app(StoreRoleRequest::class)->validated();

        // Update Name
        $data = Arr::except($validated_data, ['permissions']);
        $$module_name_singular = Role::create($data);

        // Sync Permissions
        $permissions = isset($validated_data['permissions']) ? $validated_data['permissions'] : [];
        $$module_name_singular->syncPermissions($permissions);

        flash("{$$module_name_singular->name} {$module_name_singular} created successfully!")->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

        return redirect("admin/{$module_name}")->with('flash_success', "{$module_name} added!");
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return Response
     * @return View
     */
    public function show($id)
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'Show';

        $$module_name_singular = $module_model::findOrFail($id);

        // Spatie's role() scope resolves the name against the *querying* model's
        // guard, so User::role('center') throws RoleDoesNotExist. Ask the
        // model that actually authorises on this role's guard instead.
        [$holderModel, $holderRoute, $holderLabel] = self::roleHolderPanel($$module_name_singular->guard_name);

        $users = $holderModel::role($$module_name_singular->name, $$module_name_singular->guard_name)->get();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

        return view(
            view: "backend.{$module_name}.show",
            data: compact('module_title', 'module_name', 'module_path', 'module_icon', 'module_action', 'module_name_singular', "{$module_name_singular}", 'users', 'holderRoute', 'holderLabel')
        );
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     * @return View
     */
    public function edit($id)
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'Edit';

        $$module_name_singular = $module_model::findOrFail($id);

        // Only this role's own guard — see create() above.
        $permissions = Permission::query()
            ->where('guard_name', $$module_name_singular->guard_name)
            ->select('name', 'id')
            ->orderBy('id')
            ->get();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

        return view(view: "backend.{$module_name}.edit", data: compact('module_title', 'module_name', "{$module_name_singular}", 'module_name_singular', 'module_icon', 'module_action', 'permissions'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     * @return View
     */
    public function update(Request $request, $id)
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'Update';

        $$module_name_singular = $module_model::findOrFail($id);

        $validated_data = app(UpdateRoleRequest::class)->validated();

        // Update Name
        $data = Arr::except($validated_data, ['permissions']);
        $$module_name_singular->update($data);

        // Update Permissions
        $permissions = isset($validated_data['permissions']) ? $validated_data['permissions'] : [];
        $$module_name_singular->syncPermissions($permissions);

        flash(label_case($$module_name_singular->name.' '.$module_name_singular).' updated successfully!')->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

        // Update Global Cache Timestamp
        Cache::put('spatie_permissions_last_updated', now()->timestamp);

        return redirect("admin/{$module_name}");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     * @return View
     */
    public function destroy($id)
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_model = $this->module_model;
        $module_name_singular = Str::singular($module_name);

        $module_action = 'Destroy';

        $$module_name_singular = Role::findOrFail($id);
        $role_name = $$module_name_singular->name;

        $user_roles = Auth::user()->getRoleNames();

        $role_users = User::role($role_name)->count();

        if ($id == 1) {
            Flash::warning("You can not delete {$$module_name_singular->name} role!")->important();

            logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

            return redirect()->route("backend.{$module_name}.index");
        } elseif (in_array($role_name, $user_roles->toArray())) {
            Flash::warning('You can not delete your Role!')->important();

            logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

            return redirect()->route("backend.{$module_name}.index");
        } elseif ($role_users) {
            Flash::warning('Can not be deleted! '.$role_users.' user(s) found!')->important();

            logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

            return redirect()->route("backend.{$module_name}.index");
        }

        try {
            if ($$module_name_singular->delete()) {
                Flash::success('Role successfully deleted!')->important();

                logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

                // Update Global Cache Timestamp
                Cache::put('spatie_permissions_last_updated', now()->timestamp);

                return redirect()->route("backend.{$module_name}.index");
            }
        } catch (\Exception $e) {
            logUserAccess($module_title.' '.$module_action.' | Id: '.$$module_name_singular->id);

            Log::error($e);

            Log::error('Can not delete role with id '.$id);
        }

        return redirect()->route("backend.{$module_name}.index");
    }
}
