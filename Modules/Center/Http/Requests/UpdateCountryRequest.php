<?php

namespace Modules\Center\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCountryRequest extends FormRequest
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
        // Resource route param is {country}; ignore it for the unique name check.
        $countryId = $this->route('country');

        return [
            'name'      => ['required', 'string', 'max:191', Rule::unique('countries', 'name')->ignore($countryId)],
            'iso2'      => ['nullable', 'string', 'max:2'],
            'iso3'      => ['nullable', 'string', 'max:3'],
            'phonecode' => ['nullable', 'string', 'max:20'],
            'currency'  => ['nullable', 'string', 'max:10'],
        ];
    }
}
