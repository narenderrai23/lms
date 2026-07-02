{{--
    Shared content add/edit fields for the Livewire modules manager.
    Bound to the component's c* properties. The type/source show-hide, the Uppy
    uploader and the markmap preview are driven by window.LmsContentForms (see
    the @script block in modules-manager.blade.php).

    Params:
      $submitAction   — Livewire action to call on submit (saveContent|updateContent)
      $showFilePreview (bool)  — show the "keep existing file" preview link (edit only)
      $previewUrl (string|null) — preview route for the existing file
--}}
<form wire:submit="{{ $submitAction }}" class="lms-content-form" data-token-prop="cUploadToken"
    @if (!empty($showFilePreview)) data-file-optional="1" @endif>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label">@lang('course::text.content_title')</label>
            {!! field_required('required') !!}
            <input type="text" wire:model="cTitle" class="form-control @error('cTitle') is-invalid @enderror">
            @error('cTitle')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label">@lang('course::text.type')</label>
            {!! field_required('required') !!}
            <select wire:model="cType" class="form-select content-type-select">
                <option value="video" @selected($cType === 'video')>@lang('course::text.type_video')</option>
                <option value="reel" @selected($cType === 'reel')>@lang('course::text.type_reel')</option>
                <option value="audio" @selected($cType === 'audio')>@lang('course::text.type_audio')</option>
                <option value="pdf" @selected($cType === 'pdf')>@lang('course::text.type_pdf')</option>
                <option value="mindmap" @selected($cType === 'mindmap')>@lang('course::text.type_mindmap')</option>
                <option value="notes" @selected($cType === 'notes')>@lang('course::text.type_notes')</option>
            </select>
            @error('cType')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-2 content-source-wrap">
            <label class="form-label">@lang('course::text.source')</label>
            {!! field_required('required') !!}
            <select wire:model="cSource" class="form-select content-source-select">
                <option value="upload" @selected($cSource === 'upload')>@lang('course::text.source_upload')</option>
                <option value="vimeo" class="src-vimeo" @selected($cSource === 'vimeo')>@lang('course::text.source_vimeo')</option>
                <option value="markmap" class="src-markmap" @selected($cSource === 'markmap')>@lang('course::text.source_markmap')</option>
                <option value="text" class="src-text" @selected($cSource === 'text')>@lang('course::text.source_text')</option>
            </select>
            @error('source')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-5 content-file-wrap">
            <label class="form-label">@lang('course::text.file')</label>
            {!! field_required('required') !!}
            {{-- Uppy owns this subtree; keep Livewire from morphing it. --}}
            <div wire:ignore>
                <input type="hidden" class="content-upload-token">
                <div class="content-uppy"></div>
            </div>
            @if (!empty($showFilePreview) && $previewUrl)
                <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                        class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-eye"></i> @lang('course::text.preview')
                    </a>
                    <small class="text-muted">@lang('course::text.keep_file_hint')</small>
                </div>
            @endif
            @error('file')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 content-markmap-wrap" style="display:none;">
            <label class="form-label">@lang('course::text.mindmap_outline')</label>
            {!! field_required('required') !!}
            <textarea wire:model="cBody" rows="8" class="form-control content-markmap-input"
                placeholder="# Pico Laser&#10;## Primary Uses&#10;- Pigmentation&#10;- Tattoo Removal" disabled></textarea>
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
            <textarea wire:model="cBody" rows="8" class="form-control content-text-input" disabled></textarea>
            <small class="text-muted">@lang('course::text.notes_text_hint')</small>
        </div>
        <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
            <label class="form-label">@lang('course::text.vimeo_url')</label>
            {!! field_required('required') !!}
            <input type="text" wire:model="cVimeoUrl" class="form-control content-vimeo-input"
                placeholder="https://vimeo.com/123456789" disabled>
            <small class="text-muted">@lang('course::text.vimeo_hint')</small>
            @error('vimeo_url')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        @error('body')<div class="col-12"><div class="text-danger small">{{ $message }}</div></div>@enderror
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.release_day')</label>
            <input type="number" wire:model="cReleaseDay" class="form-control" min="1">
        </div>
        <div class="col-12 mt-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                <i class="ti ti-upload"></i>
                <span wire:loading.remove wire:target="{{ $submitAction }}">@lang('course::text.upload_content')</span>
                <span wire:loading wire:target="{{ $submitAction }}">…</span>
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="cancelContentForm">
                {{ __('Cancel') }}
            </button>
        </div>
    </div>
</form>
