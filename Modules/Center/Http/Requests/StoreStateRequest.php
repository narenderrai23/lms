<?php

namespace Modules\Center\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStateRequest extends FormRequest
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
            'name'       => 'required|string|max:191',
            'state_code' => 'nullable|string|max:10',
            'country_id' => 'required|exists:countries,id',
        ];
    }
}
