<?php

namespace Modules\SmsManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendTestWhatsAppRequest extends FormRequest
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
            'test_mobile' => ['required', 'string', 'min:7', 'max:20'],
        ];
    }
}
