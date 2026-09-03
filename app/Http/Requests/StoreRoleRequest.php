<?php

namespace App\Http\Requests;

use App\Http\Controllers\Backend\RolesController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    /**
     * Authorization is handled by the route middleware + the Authorizable trait
     * on the controller, so allow the request through here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $guard = RolesController::resolveGuard($this->input('guard_name'));

        return [
            // Spatie keys roles on (name, guard_name), so the same name may exist
            // once per guard — the uniqueness check has to be composite.
            'name' => [
                'required',
                'max:100',
                Rule::unique('roles', 'name')->where(fn ($q) => $q->where('guard_name', $guard)),
            ],
            'guard_name' => ['required', Rule::in(RolesController::guards())],
            'permissions' => 'nullable|array',
        ];
    }
}
