<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Language\Models\Language;

/**
 * Validation for the billing → LMS "create student" API.
 *
 * Access is controlled by the billing.key middleware, so authorize() just lets
 * the validated request through. center_id is required because students.center_id
 * is a NOT NULL foreign key. Passwords are never accepted here — the student sets
 * one via the welcome email / reset flow.
 */
class StoreStudentApiRequest extends FormRequest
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
            'name'               => ['required', 'string', 'max:255'],
            // Optional: a student can be created without an email (identified by mobile).
            // When present it must be a valid, unique address; the welcome email is only
            // sent when an email is given.
            'email'              => ['nullable', 'email', 'max:255', 'unique:students,email'],
            // Mobile is the primary identifier for API-created students, so it must be unique.
            'mobile'             => ['required', 'string', 'max:20', 'unique:students,mobile'],
            // Billing passes the human-readable center code; the controller resolves
            // it to the students.center_id that is actually stored.
            'center_code'        => ['required', 'string', 'exists:centers,code'],
            'preferred_language' => ['nullable', 'string', 'in:'.implode(',', array_keys(Language::options()))],
            'gender'             => ['nullable', 'in:male,female,other'],
            'date_of_birth'      => ['nullable', 'date'],
            'address'            => ['nullable', 'string', 'max:500'],
            // Optional: enrol the new student in one or more courses, passed by course code.
            'course_codes'       => ['nullable', 'array'],
            'course_codes.*'     => ['string', 'exists:courses,code'],
            // Optional: the billing system's own reference id, echoed back for traceability.
            'external_ref'       => ['nullable', 'string', 'max:191'],
        ];
    }
}
