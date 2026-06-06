<?php

namespace Modules\MailManager\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailTemplateRequest extends FormRequest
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
        // Resource route param is {email_template}; ignore it for the unique key check.
        $templateId = $this->route('email_template');

        return [
            'name'    => ['required', 'string', 'max:255'],
            'key'     => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/', Rule::unique('email_templates', 'key')->ignore($templateId)],
            'subject' => ['required', 'string', 'max:255'],
            'body'    => ['required', 'string'],
            'status'  => ['required', 'integer', 'in:0,1'],
        ];
    }
}
