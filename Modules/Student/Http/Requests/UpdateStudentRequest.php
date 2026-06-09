<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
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
        // Resource route param is {student}; ignore it for the unique email check.
        $studentId = $this->route('student');

        return [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', Rule::unique('students', 'email')->ignore($studentId)],
            'mobile'        => ['required', 'string', 'max:20'],
            // Optional — leave blank to keep the current password.
            'password'      => ['nullable', 'string', 'min:8', 'confirmed'],
            // Optional profile image — leave empty to keep the current one.
            'avatar'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gender'        => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'address'       => ['nullable', 'string', 'max:500'],
            'center_id'     => ['required', 'integer', 'exists:centers,id'],
            'status'        => ['required', 'integer', 'in:0,1,2'],
            // Course enrolment is managed from the student show page, not on edit.
            'courses'       => ['nullable', 'array'],
            'courses.*'     => ['integer', 'exists:courses,id'],
        ];
    }
}
