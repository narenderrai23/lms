<?php

namespace Modules\Student\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('student')->check();
    }

    public function rules(): array
    {
        $student = Auth::guard('student')->user();

        return [
            // ── Core ──────────────────────────────────────────────────
            'name'              => ['required', 'string', 'max:255'],
            'mobile'            => ['nullable', 'string', 'max:20'],
            'gender'            => ['nullable', 'in:male,female,other'],
            'date_of_birth'     => ['nullable', 'date', 'before:today'],
            'address'           => ['nullable', 'string', 'max:500'],
            'preferred_language'=> ['nullable', 'string', 'max:10'],
            'avatar'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // ── Education ─────────────────────────────────────────────
            'school_qualification'   => ['nullable', 'string', 'max:255'],
            'school_board'           => ['nullable', 'string', 'max:255'],
            'school_year_of_passing' => ['nullable', 'integer', 'min:1970', 'max:' . date('Y')],
            'school_grade'           => ['nullable', 'string', 'max:50'],
            'qualification'          => ['nullable', 'string', 'max:255'],
            'specialization'         => ['nullable', 'string', 'max:255'],
            'institution'            => ['nullable', 'string', 'max:255'],
            'board_university'       => ['nullable', 'string', 'max:255'],
            'year_of_passing'        => ['nullable', 'integer', 'min:1970', 'max:' . date('Y')],
            'grade'                  => ['nullable', 'string', 'max:50'],

            // ── Extended profile ───────────────────────────────────────
            'alternate_mobile'        => ['nullable', 'string', 'max:20'],
            'personal_email'          => ['nullable', 'email', 'max:255'],
            'permanent_address'       => ['nullable', 'string', 'max:500'],
            'correspondence_address'  => ['nullable', 'string', 'max:500'],
            'blood_group'             => ['nullable', 'string', 'max:10'],
            'allergies'               => ['nullable', 'string', 'max:500'],
            'medical_notes'           => ['nullable', 'string', 'max:1000'],

            // ── Password change (all three required together) ──────────
            'current_password' => [
                'nullable', 'string',
                // Only validate if new_password is being set.
                function ($attr, $value, $fail) use ($student) {
                    if (request()->filled('new_password') && empty($value)) {
                        $fail(__('Current password is required to set a new one.'));
                    }
                    if ($value && !Hash::check($value, $student->getAuthPassword())) {
                        $fail(__('The current password is incorrect.'));
                    }
                },
            ],
            'new_password'     => ['nullable', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'                   => __('Full name'),
            'mobile'                 => __('Mobile'),
            'gender'                 => __('Gender'),
            'date_of_birth'          => __('Date of birth'),
            'address'                => __('Address'),
            'preferred_language'     => __('Preferred language'),
            'avatar'                 => __('Profile photo'),
            'school_qualification'   => __('School qualification'),
            'school_board'           => __('School board'),
            'school_year_of_passing' => __('School year of passing'),
            'school_grade'           => __('School grade'),
            'qualification'          => __('Qualification'),
            'specialization'         => __('Specialization'),
            'institution'            => __('Institution'),
            'board_university'       => __('Board / University'),
            'year_of_passing'        => __('Year of passing'),
            'grade'                  => __('Grade'),
            'alternate_mobile'       => __('Alternate mobile'),
            'personal_email'         => __('Personal email'),
            'permanent_address'      => __('Permanent address'),
            'correspondence_address' => __('Correspondence address'),
            'blood_group'            => __('Blood group'),
            'allergies'              => __('Allergies'),
            'medical_notes'          => __('Medical notes'),
            'current_password'       => __('Current password'),
            'new_password'           => __('New password'),
        ];
    }
}
