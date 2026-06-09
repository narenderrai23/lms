<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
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
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', 'unique:students,email'],
            'mobile'        => ['required', 'string', 'max:20'],
            // Optional — admin may set a password manually, else it stays null.
            'password'      => ['nullable', 'string', 'min:8', 'confirmed'],
            // Optional profile image (create form).
            'avatar'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gender'        => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'address'       => ['nullable', 'string', 'max:500'],
            'center_id'     => ['required', 'integer', 'exists:centers,id'],
            'status'        => ['required', 'integer', 'in:0,1,2'],
            // Required on create — at least one course to enrol the student in.
            'courses'       => ['required', 'array'],
            'courses.*'     => ['integer', 'exists:courses,id'],
        ];
    }
}
