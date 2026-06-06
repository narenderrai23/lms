<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Includes a composite-uniqueness check so a student cannot be enrolled in
     * the same course twice.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => [
                'required', 'integer', 'exists:students,id',
                Rule::unique('course_enrollments')->where(
                    fn ($q) => $q->where('course_id', $this->input('course_id'))
                ),
            ],
            'course_id'  => ['required', 'integer', 'exists:courses,id'],
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status'     => ['required', 'integer', 'in:0,1,2,3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.unique' => __('This student is already enrolled in the selected course.'),
        ];
    }
}
