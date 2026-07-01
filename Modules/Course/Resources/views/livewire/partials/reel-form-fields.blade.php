{{--
    Shared reel add/edit fields (Livewire reels manager). Bound to r* props.
    Reuses the .content-* hooks so the shared Uppy + source-toggle JS drives it.
    Params: $submitAction (saveReel|updateReel), $modules, $showFilePreview, $previewUrl
--}}
<form wire:submit="{{ $submitAction }}" class="lms-content-form" data-token-prop="rUploadToken"
    @if (!empty($showFilePreview)) data-file-optional="1" @endif>
    {{-- Type is fixed to reel; kept as a .content-type-select so the toggle script runs. --}}
    <select class="content-type-select d-none"><option value="reel" selected>reel</option></select>

    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label">@lang('course::text.content_title')</label>
            {!! field_required('required') !!}
            <input type="text" wire:model="rTitle" class="form-control @error('rTitle') is-invalid @enderror">
            @error('rTitle')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label">@lang('course::text.modules_and_content')</label>
            {!! field_required('required') !!}
            <select wire:model="rModuleId" class="form-select @error('rModuleId') is-invalid @enderror">
                @foreach ($modules as $m)
                    <option value="{{ $m->id }}">{{ $m->position }}. {{ $m->title }}</option>
                @endforeach
            </select>
            @error('rModuleId')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-2 content-source-wrap">
            <label class="form-label">@lang('course::text.source')</label>
            {!! field_required('required') !!}
            <select wire:model="rSource" class="form-select content-source-select">
                <option value="upload">@lang('course::text.source_upload')</option>
                <option value="vimeo" class="src-vimeo">@lang('course::text.source_vimeo')</option>
            </select>
            @error('source')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-5 content-file-wrap">
            <label class="form-label">@lang('course::text.file')</label>
            {!! field_required('required') !!}
            <div wire:ignore>
                <input type="hidden" class="content-upload-token">
                <div class="content-uppy"></div>
            </div>
            @if (!empty($showFilePreview) && $previewUrl)
                <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-eye"></i> @lang('course::text.preview')
                    </a>
                    <small class="text-muted">@lang('course::text.keep_file_hint')</small>
                </div>
            @endif
            @error('file')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-5 content-vimeo-wrap" style="display:none;">
            <label class="form-label">@lang('course::text.vimeo_url')</label>
            {!! field_required('required') !!}
            <input type="text" wire:model="rVimeoUrl" class="form-control content-vimeo-input"
                placeholder="https://vimeo.com/123456789" disabled>
            <small class="text-muted">@lang('course::text.vimeo_hint')</small>
            @error('vimeo_url')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.release_day')</label>
            <input type="number" wire:model="rReleaseDay" class="form-control" min="1">
        </div>
        <div class="col-12 mt-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                <i class="ti ti-upload"></i> @lang('course::text.upload_content')
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="cancelReelForm">{{ __('Cancel') }}</button>
        </div>
    </div>
</form>
