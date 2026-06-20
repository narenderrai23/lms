@props([
    'type' => '',
    'document' => null,
])

@php
    $label = \Modules\Student\Models\StudentDocument::TYPES[$type] ?? ucfirst(str_replace('_', ' ', $type));
@endphp

<div class="form-group">
    <label for="doc_{{ $type }}" class="form-label">{{ __($label) }}</label>
    <input type="file" name="documents[{{ $type }}]" id="doc_{{ $type }}" class="form-control has-preview" accept=".pdf,image/*">

    @if ($document)
        <small class="form-text text-muted d-block mt-1">
            @lang('student::text.current_file'):
            <a href="{{ $document->url }}" target="_blank">
                <i class="ti ti-file me-1"></i>{{ $document->original_name ?? basename($document->file_path) }}
            </a>
            <br>@lang('student::text.replace_file_help')
        </small>
    @endif
</div>
