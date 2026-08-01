<?php

namespace Modules\Student\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Student\Http\Requests\Concerns\StudentExtraRules;

class UpdateStudentRequest extends FormRequest
{
    use StudentExtraRules;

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

        return array_merge([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', Rule::unique('students', 'email')->ignore($studentId)],
            'mobile'        => ['required', 'string', 'max:20'],
            // Enrolment id on the biometric machine; drives Attendance module ingest.
            'biometric_id'  => ['nullable', 'string', 'max:50', Rule::unique('students', 'biometric_id')->ignore($studentId)],
            // Regional / preferred language — optional, validated against the
            // active language codes managed in the Language module.
            'preferred_language' => ['nullable', 'string', 'in:'.implode(',', array_keys(\Modules\Language\Models\Language::options()))],
            // Optional — leave blank to keep the current password.
            'password'      => ['nullable', 'string', 'min:8', 'confirmed'],
            // Optional profile image — leave empty to keep the current one.
            'avatar'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gender'        => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'address'       => ['nullable', 'string', 'max:500'],
            // Education details — all optional/supplementary.
            // Before higher qualification (schooling: 10th / 12th).
            'school_qualification'   => ['nullable', 'string', 'max:255'],
            'school_board'           => ['nullable', 'string', 'max:255'],
            'school_year_of_passing' => ['nullable', 'integer', 'min:1950', 'max:'.(date('Y') + 5)],
            'school_grade'           => ['nullable', 'string', 'max:50'],
            // Higher qualification.
            'qualification'    => ['nullable', 'string', 'max:255'],
            'specialization'   => ['nullable', 'string', 'max:255'],
            'institution'      => ['nullable', 'string', 'max:255'],
            'board_university' => ['nullable', 'string', 'max:255'],
            'year_of_passing'  => ['nullable', 'integer', 'min:1950', 'max:'.(date('Y') + 5)],
            'grade'            => ['nullable', 'string', 'max:50'],
            'center_id'     => ['required', 'integer', 'exists:centers,id'],
            'status'        => ['required', 'integer', 'in:0,1,2'],
            // Course enrolment is managed from the student show page, not on edit.
            'courses'       => ['nullable', 'array'],
            'courses.*'     => ['integer', 'exists:courses,id'],
        ], $this->profileRules(), $this->documentRules());
    }
}
