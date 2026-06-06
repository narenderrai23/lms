<?php

namespace App\Http\Requests;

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

        return [
            'name' => ['required', 'max:100', Rule::unique('roles', 'name')->ignore($roleId)],
            'permissions' => 'nullable|array',
        ];
    }
}
