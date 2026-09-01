<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    /** Validation errors return to the contact section of the single page. */
    protected $redirect = '/#contact';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:20'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            // Honeypot — validated loosely so a bot never sees an error for it.
            'website' => ['nullable', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'course_id' => __('course'),
        ];
    }
}
