<?php

namespace Modules\Course\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseContentRequest extends FormRequest
{
    /**
     * Allowed content types and the upload validation rule applied to the file
     * for each. Files are kept on the private "local" disk and served only via
     * the signed-URL streamer (ContentStreamController).
     */
    public const TYPE_FILE_RULES = [
        'video'   => 'mimetypes:video/mp4,video/webm,video/quicktime',
        'reel'    => 'mimetypes:video/mp4,video/webm,video/quicktime',
        'audio'   => 'mimetypes:audio/mpeg,audio/mp4,audio/wav,audio/x-wav',
        'pdf'     => 'mimes:pdf',
        // "Course Slides" accepts either a PDF (flipbook) or a video (player).
        'ppt'     => 'mimetypes:application/pdf,video/mp4,video/webm,video/quicktime',
        'mindmap' => 'mimes:pdf,png,jpg,jpeg',
        'notes'   => 'mimes:pdf,png,jpg,jpeg',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Base-field validation. The conditional file/vimeo rules stay in the
     * controller because they depend on control-flow guards (the early
     * vimeo-on-non-video redirect and the Vimeo id parse).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'        => ['required', 'string', 'max:255'],
            'type'         => ['required', 'in:'.implode(',', array_keys(self::TYPE_FILE_RULES))],
            'source'       => ['required', 'in:upload,vimeo'],
            'summary'      => ['nullable', 'string', 'max:1000'],
            'release_day'  => ['nullable', 'integer', 'min:1', 'max:3650'],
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
