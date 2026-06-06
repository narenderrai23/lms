<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        // Resource route param is {user}; ignore it for the unique email check.
        $userId = $this->route('user');

        return [
            'first_name' => 'required|min:3|max:191',
            'last_name' => 'required|min:3|max:191',
            'email' => ['required', 'email:rfc,dns', 'regex:/(.+)@(.+)\.(.+)/i', 'max:191', Rule::unique('users', 'email')->ignore($userId)],
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'mobile' => 'nullable|max:191',
            'gender' => 'nullable|max:191',
            'date_of_birth' => 'nullable|date',
            'address' => 'nullable',
            'bio' => 'nullable',
            'social_profiles' => 'nullable|array',
            'roles' => 'nullable|array',
            'permissions' => 'nullable|array',
        ];
    }
}
