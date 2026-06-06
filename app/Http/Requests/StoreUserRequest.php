<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
            'first_name' => 'required|min:3|max:191',
            'last_name' => 'required|min:3|max:191',
            'email' => 'required|email:rfc,dns|regex:/(.+)@(.+)\.(.+)/i|max:191|unique:users',
            'password' => 'required|confirmed|min:6',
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
