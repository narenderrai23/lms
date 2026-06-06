<?php

namespace Modules\Center\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStateRequest extends FormRequest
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
        // No unique rules here, so nothing to ignore for the {state} route param.
        return [
            'name'       => 'required|string|max:191',
            'state_code' => 'nullable|string|max:10',
            'country_id' => 'required|exists:countries,id',
        ];
    }
}
