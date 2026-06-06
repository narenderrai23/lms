<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only the dates and status are editable; student/course are immutable here.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status'     => ['required', 'integer', 'in:0,1,2,3'],
        ];
    }
}
