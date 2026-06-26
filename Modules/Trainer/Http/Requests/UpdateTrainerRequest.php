<?php

namespace Modules\Trainer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTrainerRequest extends FormRequest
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
        // Resource route param is {trainer}; ignore it for the unique email check.
        $trainerId = $this->route('trainer');

        return [
            'centers'          => ['nullable', 'array'],
            'centers.*'        => ['integer', 'exists:centers,id'],
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', Rule::unique('trainers', 'email')->ignore($trainerId)],
            'mobile'           => ['nullable', 'string', 'max:20'],
            'avatar'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gender'           => ['nullable', 'in:male,female,other'],
            'date_of_birth'    => ['nullable', 'date'],
            'address'          => ['nullable', 'string', 'max:500'],
            'specialization'   => ['nullable', 'string', 'max:255'],
            'qualification'    => ['nullable', 'string', 'max:255'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'bio'              => ['nullable', 'string', 'max:2000'],
            'status'           => ['required', 'integer', 'in:0,1,2'],
        ];
    }
}
