<?php

namespace Modules\SmsManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SmsSettingRequest extends FormRequest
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
            'sms_url'      => ['nullable', 'url', 'max:255'],
            'sms_username' => ['nullable', 'string', 'max:255'],
            'sms_password' => ['nullable', 'string', 'max:255'],
            'sms_sender'   => ['nullable', 'string', 'max:255'],
            'sms_accusage' => ['nullable', 'string', 'max:255'],

            'interakt_api_key'              => ['nullable', 'string', 'max:255'],
            'interakt_login_otp_template'   => ['nullable', 'string', 'max:255'],
            'interakt_default_country_code' => ['nullable', 'string', 'max:5'],
        ];
    }
}
