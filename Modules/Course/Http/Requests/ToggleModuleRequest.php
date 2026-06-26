<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleModuleRequest extends FormRequest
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
            'course_module_id' => ['required', 'integer', 'exists:course_modules,id'],
            'action'           => ['required', 'in:complete,reset,approve,unapprove,unlock,lock'],
        ];
    }
}
