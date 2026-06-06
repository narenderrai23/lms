<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseModuleRequest extends FormRequest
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
            'title'                     => ['required', 'string', 'max:255'],
            'summary'                   => ['nullable', 'string', 'max:1000'],
            'kind'                      => ['required', 'in:theory,practical,live,assessment'],
            'requires_trainer_approval' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Module title is required.',
            'kind.in'        => 'Please select a valid module kind.',
        ];
    }
}
