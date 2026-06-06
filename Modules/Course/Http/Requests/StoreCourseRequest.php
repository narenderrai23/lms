<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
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
            'title'          => ['required', 'max:191'],
            'slug'           => ['nullable', 'max:191', 'unique:courses,slug'],
            'cover_image'    => ['nullable', 'image', 'max:5120'],
            'duration_weeks' => ['nullable', 'integer', 'min:1'],
            'fee_min'        => ['nullable', 'numeric', 'min:0'],
            'fee_max'        => ['nullable', 'numeric', 'min:0'],
            'status'         => ['required', 'in:0,1'],
        ];
    }
}
