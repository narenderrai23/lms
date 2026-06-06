<?php

namespace Modules\Settings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Settings\Models\Setting;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rules are sourced dynamically from the settings config.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Setting::getValidationRules();
    }
}
