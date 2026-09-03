<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Resource route param is {role}; ignore it for the unique name check.
        $roleId = $this->route('role');

        // A role's guard is fixed at creation: changing it would orphan every
        // permission the role holds, since permissions are guard-scoped too.
        $guard = Role::query()->whereKey($roleId)->value('guard_name') ?? 'web';

        return [
            'name' => [
                'required',
                'max:100',
                Rule::unique('roles', 'name')
                    ->ignore($roleId)
                    ->where(fn ($q) => $q->where('guard_name', $guard)),
            ],
            'permissions' => 'nullable|array',
        ];
    }
}
