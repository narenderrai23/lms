<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a drag-and-drop reorder payload {"order": [id, id, ...]} for both
 * course-module and module-content reordering (identical shape).
 */
class ReorderRequest extends FormRequest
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
        return [
            'order'   => ['required', 'array', 'min:1'],
            'order.*' => ['integer'],
        ];
    }
}
