<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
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
        // Resource route param is {course}; ignore it for the unique slug check.
        $courseId = $this->route('course');

        return [
            'title'          => ['required', 'max:191'],
            'slug'           => ['nullable', 'max:191', Rule::unique('courses', 'slug')->ignore($courseId)],
            'cover_image'    => ['nullable', 'image', 'max:5120'],
            'duration_weeks' => ['nullable', 'integer', 'min:1'],
            'fee_min'        => ['nullable', 'numeric', 'min:0'],
            'fee_max'        => ['nullable', 'numeric', 'min:0'],
            'status'         => ['required', 'in:0,1'],
        ];
    }
}
