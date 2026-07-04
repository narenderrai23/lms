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
     * Normalise the ids to integers before validation. The client builds the
     * order array from each row's data-*-id attribute, so every id arrives as a
     * string ("12"); the controllers compare them strictly (===) against the
     * integer ids from pluck('id'), which would never match otherwise and make
     * the reorder a silent no-op.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('order'))) {
            $this->merge([
                'order' => array_map(static fn ($id) => (int) $id, $this->input('order')),
            ]);
        }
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
