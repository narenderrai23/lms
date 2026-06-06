<?php

namespace Modules\MailManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmailTemplateRequest extends FormRequest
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
            'name'    => ['required', 'string', 'max:255'],
            'key'     => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/', 'unique:email_templates,key'],
            'subject' => ['required', 'string', 'max:255'],
            'body'    => ['required', 'string'],
            'status'  => ['required', 'integer', 'in:0,1'],
        ];
    }
}
