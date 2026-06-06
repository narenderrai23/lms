<?php

namespace Modules\Center\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCountryRequest extends FormRequest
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
            'name'      => 'required|string|max:191|unique:countries,name',
            'iso2'      => 'nullable|string|max:2',
            'iso3'      => 'nullable|string|max:3',
            'phonecode' => 'nullable|string|max:20',
            'currency'  => 'nullable|string|max:10',
        ];
    }
}
