<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Base-field validation. The conditional file/vimeo rules stay in the
     * controller because they depend on control-flow guards (the early
     * vimeo-on-non-video redirect, the Vimeo id parse) and, for upload source,
     * on the existing content's stored-file state (the "needsFile" check).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'        => ['required', 'string', 'max:255'],
            'type'         => ['required', 'in:'.implode(',', array_keys(StoreCourseContentRequest::TYPE_FILE_RULES))],
            'source'       => ['required', 'in:upload,vimeo'],
            'summary'      => ['nullable', 'string', 'max:1000'],
            'release_day'  => ['nullable', 'integer', 'min:1', 'max:3650'],
            'downloadable' => ['nullable', 'boolean'],
            'language'     => ['nullable', 'string', 'max:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Content title is required.',
            'type.required'  => 'Content type is required.',
            'type.in'        => 'Please select a valid content type.',
            'source.in'      => 'Please select a valid content source.',
        ];
    }
}
