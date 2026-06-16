<?php

namespace Modules\Student\Http\Requests\Concerns;

/**
 * Validation rules shared by the student create & update form requests for the
 * supplementary sections (identity, communication, medical, documents). Kept in
 * one place so the two requests can't drift apart.
 */
trait StudentExtraRules
{
    /**
     * @return array<string, mixed>
     */
    protected function profileRules(): array
    {
        return [
            // Identity & verification.
            'aadhaar_number' => ['nullable', 'string', 'regex:/^\d{4}\s?\d{4}\s?\d{4}$/'],
            'pan_number'     => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            // Communication details.
            'alternate_mobile'       => ['nullable', 'string', 'max:20'],
            'personal_email'         => ['nullable', 'email', 'max:255'],
            'permanent_address'      => ['nullable', 'string', 'max:500'],
            'correspondence_address' => ['nullable', 'string', 'max:500'],
            // Medical information.
            'blood_group'  => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'allergies'    => ['nullable', 'string', 'max:255'],
            'medical_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function documentRules(): array
    {
        return [
            // Single-slot typed uploads: documents[<type>] => file.
            'documents'   => ['nullable', 'array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
            // Repeatable "other certificates".
            'documents_other'   => ['nullable', 'array'],
            'documents_other.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
