{{--
    Reusable module-content manager: add-content form + the content list with a
    per-row inline edit form. Drives the same .content-* classes the shared
    upload/type-toggle/markmap scripts hook into (see partials/content-scripts).

    Expects: $course, $courseModule and the $humanSize helper defined by the host
    view's @php block. Icons/colours come from the ContentType enum.
--}}
@use('Modules\Course\Enums\ContentType')
<div class="card mt-3" id="module-contents">
    <x-backend.section-header :title="__('course::text.module_contents')" icon="ti ti-files">
        <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
            data-bs-target="#add-content-{{ $courseModule->id }}">
            <i class="ti ti-plus"></i> @lang('course::text.add_content')
        </button>
    </x-backend.section-header>

    {{-- Add content to this module --}}
    <div class="collapse" id="add-content-{{ $courseModule->id }}">
        <div class="p-3 border-bottom">
            <form action="{{ route('backend.courses.modules.contents.store', [$course->id, $courseModule->id]) }}"
                method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label">@lang('course::text.content_title')</label>
                        {!! field_required('required') !!}
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label">@lang('course::text.type')</label>
                        {!! field_required('required') !!}
                        <select name="type" class="form-select content-type-select" required>
                            <option value="video">@lang('course::text.type_video')</option>
                            <option value="reel">@lang('course::text.type_reel')</option>
                            <option value="audio">@lang('course::text.type_audio')</option>
                            <option value="pdf">@lang('course::text.type_pdf')</option>
                            <option value="mindmap">@lang('course::text.type_mindmap')</option>
                            <option value="notes">@lang('course::text.type_notes')</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 content-source-wrap">
                        <label class="form-label">@lang('course::text.source')</label>
                        {!! field_required('required') !!}
                        <select name="source" class="form-select content-source-select" required>
                            <option value="upload">@lang('course::text.source_upload')</option>
                            <option value="vimeo" class="src-vimeo">@lang('course::text.source_vimeo')</option>
                            <option value="markmap" class="src-markmap">@lang('course::text.source_markmap')</option>
                            <option value="text" class="src-text">@lang('course::text.source_text')</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-5 content-file-wrap">
                        <label class="form-label">@lang('course::text.file')</label>
                        {!! field_required('required') !!}
                        <input type="hidden" name="upload_token" class="content-upload-token">
                        <div class="content-uppy"></div>
                    </div>
                    <div class="col-12 content-markmap-wrap" style="display:none;">
                        <label class="form-label">@lang('course::text.mindmap_outline')</label>
                        {!! field_required('required') !!}
                        <textarea name="body" rows="8" class="form-control content-markmap-input"
                            placeholder="# Pico Laser&#10;## Primary Uses&#10;- Pigmentation&#10;- Tattoo Removal&#10;  - Black Tattoos&#10;## What it is NOT for&#10;- Hair Reduction"
                            disabled>{{ old('body') }}</textarea>
                        <small class="text-muted">@lang('course::text.mindmap_outline_hint')</small>
                        <div class="mt-2 d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm content-markmap-preview-btn">
                                <i class="ti ti-eye"></i> @lang('course::text.preview')
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm content-markmap-expand-btn">
                                <i class="ti ti-arrows-maximize"></i> @lang('course::text.fullscreen')
                            </button>
                        </div>
                    </div>
                    <div class="col-12 content-text-wrap" style="display:none;">
                        <label class="form-label">@lang('course::text.notes_text')</label>
                        {!! field_required('required') !!}
                        <textarea name="body" rows="8" class="form-control content-text-input"
                            disabled>{{ old('body') }}</textarea>
                        <small class="text-muted">@lang('course::text.notes_text_hint')</small>
                    </div>
                    <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
                        <label class="form-label">@lang('course::text.vimeo_url')</label>
                        {!! field_required('required') !!}
                        <input type="text" name="vimeo_url" class="form-control content-vimeo-input"
                            placeholder="https://vimeo.com/123456789" disabled>
                        <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">@lang('course::text.release_day')</label>
                        <input type="number" name="release_day" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="ti ti-upload"></i> @lang('course::text.upload_content')
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Content list (drag the handle to reorder) --}}
    <div class="p-3 contents-sortable"
        data-reorder-url="{{ route('backend.courses.modules.contents.reorder', [$course->id, $courseModule->id]) }}">
        @forelse($courseModule->contents as $content)
            @php $accent = ContentType::colorFor($content->type); @endphp
            <div class="content-item content-row" data-content-id="{{ $content->id }}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center min-w-0">
                        <i class="ti ti-grip-vertical content-drag-handle" role="button"
                            title="@lang('course::text.drag_to_reorder')"></i>
                        <span class="content-row__icon" style="background:{{ $accent }}1a;color:{{ $accent }};">
                            <i class="{{ ContentType::iconFor($content->type) }}"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <strong class="text-truncate">{{ $content->title }}</strong>
                                <span class="badge content-type-badge"
                                    style="background:{{ $accent }}1a;color:{{ $accent }};">{{ ucfirst($content->type) }}</span>
                                @if ($content->source === 'vimeo')
                                    <span class="badge bg-primary-subtle text-primary"><i class="ti ti-brand-vimeo"></i>
                                        @lang('course::text.source_vimeo')</span>
                                @endif
                            </div>
                            <small class="text-muted">
                                <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'):
                                {{ $content->release_day }}
                                @if ($content->source === 'vimeo')
                                    · <a href="{{ $content->external_url }}" target="_blank"
                                        rel="noopener">@lang('course::text.vimeo_url')</a>
                                @else
                                    · {{ $humanSize($content->size_bytes) }}
                                @endif
                            </small>
                        </div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        @if ($content->source === 'upload' && $content->storage_path)
                            <button class="btn btn-outline-secondary btn-sm content-preview-btn" type="button"
                                data-bs-toggle="modal" data-bs-target="#contentPreviewModal"
                                data-preview-url="{{ route('backend.courses.modules.contents.preview', [$course->id, $courseModule->id, $content->id]) }}"
                                data-preview-title="{{ $content->title }}"
                                title="{{ __('course::text.preview') }}">
                                <i class="ti ti-eye"></i>
                            </button>
                        @endif
                        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse"
                            data-bs-target="#edit-content-{{ $content->id }}"
                            title="{{ __('course::text.edit_content') }}">
                            <i class="ti ti-pencil"></i>
                        </button>
                        <form
                            action="{{ route('backend.courses.modules.contents.destroy', [$course->id, $courseModule->id, $content->id]) }}"
                            method="POST"
                            onsubmit="return confirm('{{ __('course::text.confirm_delete_content') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="ti ti-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Edit this content. Reuses the .content-* classes so the same
                     type/source toggle script drives this form too. --}}
                <div class="collapse pb-3" id="edit-content-{{ $content->id }}">
                    <div class="border rounded p-3 bg-light">
                        <form
                            action="{{ route('backend.courses.modules.contents.update', [$course->id, $courseModule->id, $content->id]) }}"
                            method="POST" enctype="multipart/form-data" data-file-optional>
                            @csrf
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-4">
                                    <label class="form-label">@lang('course::text.content_title')</label>
                                    {!! field_required('required') !!}
                                    <input type="text" name="title" class="form-control" required
                                        value="{{ old('title', $content->title) }}">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">@lang('course::text.type')</label>
                                    {!! field_required('required') !!}
                                    <select name="type" class="form-select content-type-select" required>
                                        @foreach (['video', 'reel', 'audio', 'pdf', 'mindmap', 'notes'] as $t)
                                            <option value="{{ $t }}" @selected(old('type', $content->type) === $t)>
                                                @lang('course::text.type_' . $t)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-2 content-source-wrap">
                                    <label class="form-label">@lang('course::text.source')</label>
                                    {!! field_required('required') !!}
                                    <select name="source" class="form-select content-source-select" required>
                                        <option value="upload" @selected(old('source', $content->source) === 'upload')>
                                            @lang('course::text.source_upload')</option>
                                        <option value="vimeo" class="src-vimeo" @selected(old('source', $content->source) === 'vimeo')>
                                            @lang('course::text.source_vimeo')</option>
                                        <option value="markmap" class="src-markmap" @selected(old('source', $content->source) === 'markmap')>
                                            @lang('course::text.source_markmap')</option>
                                        <option value="text" class="src-text" @selected(old('source', $content->source) === 'text')>
                                            @lang('course::text.source_text')</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-5 content-file-wrap">
                                    <label class="form-label">@lang('course::text.file')</label>
                                    <input type="hidden" name="upload_token" class="content-upload-token">
                                    <div class="content-uppy"></div>
                                    @if ($content->source === 'upload' && $content->storage_path)
                                        <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                                            <button type="button" class="btn btn-outline-secondary btn-sm content-preview-btn"
                                                data-bs-toggle="modal" data-bs-target="#contentPreviewModal"
                                                data-preview-url="{{ route('backend.courses.modules.contents.preview', [$course->id, $courseModule->id, $content->id]) }}"
                                                data-preview-title="{{ $content->title }}">
                                                <i class="ti ti-eye"></i> @lang('course::text.preview')
                                            </button>
                                            <small class="text-muted">@lang('course::text.keep_file_hint')</small>
                                        </div>
                                    @endif
                                </div>
                                <div class="col-12 content-markmap-wrap" style="display:none;">
                                    <label class="form-label">@lang('course::text.mindmap_outline')</label>
                                    {!! field_required('required') !!}
                                    <textarea name="body" rows="8" class="form-control content-markmap-input"
                                        disabled>{{ old('body', $content->body) }}</textarea>
                                    <small class="text-muted">@lang('course::text.mindmap_outline_hint')</small>
                                    <div class="mt-2 d-flex gap-2">
                                        <button type="button"
                                            class="btn btn-outline-secondary btn-sm content-markmap-preview-btn">
                                            <i class="ti ti-eye"></i> @lang('course::text.preview')
                                        </button>
                                        <button type="button"
                                            class="btn btn-outline-secondary btn-sm content-markmap-expand-btn">
                                            <i class="ti ti-arrows-maximize"></i> @lang('course::text.fullscreen')
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 content-text-wrap" style="display:none;">
                                    <label class="form-label">@lang('course::text.notes_text')</label>
                                    {!! field_required('required') !!}
                                    <textarea name="body" rows="8" class="form-control content-text-input"
                                        disabled>{{ old('body', $content->body) }}</textarea>
                                    <small class="text-muted">@lang('course::text.notes_text_hint')</small>
                                </div>
                                <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
                                    <label class="form-label">@lang('course::text.vimeo_url')</label>
                                    {!! field_required('required') !!}
                                    <input type="text" name="vimeo_url" class="form-control content-vimeo-input"
                                        placeholder="https://vimeo.com/123456789"
                                        value="{{ old('vimeo_url', $content->external_url) }}" disabled>
                                    <small class="text-muted">@lang('course::text.vimeo_hint')</small>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">@lang('course::text.release_day')</label>
                                    <input type="number" name="release_day" class="form-control" min="1"
                                        value="{{ old('release_day', $content->release_day) }}">
                                </div>
                                <div class="col-12 mt-2">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="ti ti-device-floppy"></i> @lang('course::text.save_changes')
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted mb-0">@lang('course::text.no_content')</p>
        @endforelse
    </div>
</div>

{{-- Shared content preview popup. The .content-preview-btn buttons above set the
     iframe src (to the self-contained preview page) via content-scripts. --}}
<div class="modal fade" id="contentPreviewModal" tabindex="-1" aria-labelledby="contentPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="contentPreviewModalLabel">
                    <i class="ti ti-eye me-1"></i> <span class="content-preview-title">@lang('course::text.preview')</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
            </div>
            <div class="modal-body p-0">
                <iframe class="content-preview-frame" src="about:blank" title="@lang('course::text.preview')"
                    style="width:100%;height:80vh;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>
