<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
        return [
            'name' => 'required|max:100|unique:roles,name',
            'permissions' => 'nullable|array',
        ];
    }
}
