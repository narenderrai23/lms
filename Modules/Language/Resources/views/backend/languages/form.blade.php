@php
    // The edit/create layout components include this partial with $data (the model
    // on edit, an empty string on create). Resolve a safe model reference.
    $lang = is_object($data ?? null) ? $data : null;
@endphp

<div class="row">
    <div class="col-12 col-sm-3 mb-3">
        <label for="code" class="form-label">@lang('language::text.code')</label>
        {!! field_required('required') !!}
        <input type="text" name="code" id="code" maxlength="10"
               class="form-control @error('code') is-invalid @enderror"
               placeholder="e.g. hi" required value="{{ old('code', $lang->code ?? '') }}">
        <small class="text-muted">@lang('language::text.code_hint')</small>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-sm-5 mb-3">
        <label for="name" class="form-label">@lang('language::text.name')</label>
        {!! field_required('required') !!}
        <input type="text" name="name" id="name"
               class="form-control @error('name') is-invalid @enderror"
               placeholder="e.g. Hindi" required value="{{ old('name', $lang->name ?? '') }}">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <label for="native_name" class="form-label">@lang('language::text.native_name')</label>
        <input type="text" name="native_name" id="native_name"
               class="form-control @error('native_name') is-invalid @enderror"
               placeholder="e.g. हिन्दी" value="{{ old('native_name', $lang->native_name ?? '') }}">
        @error('native_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <div class="col-12 col-sm-3 mb-3">
        <label for="status" class="form-label">@lang('language::text.status')</label>
        {!! field_required('required') !!}
        @php $currentStatus = (string) old('status', $lang->status ?? 1); @endphp
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="1" @selected($currentStatus === '1')>@lang('language::text.active')</option>
            <option value="0" @selected($currentStatus === '0')>@lang('language::text.inactive')</option>
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-sm-3 mb-3">
        <label for="sort_order" class="form-label">@lang('language::text.sort_order')</label>
        <input type="number" name="sort_order" id="sort_order" min="0"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $lang->sort_order ?? 0) }}">
        @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-sm-6 mb-3 d-flex align-items-center gap-4 pt-3">
        <div class="form-check form-switch">
            <input type="hidden" name="is_source" value="0">
            <input type="checkbox" class="form-check-input" name="is_source" id="is_source" value="1"
                   @checked(old('is_source', $lang->is_source ?? false))>
            <label class="form-check-label" for="is_source">@lang('language::text.is_source')</label>
        </div>

        <div class="form-check form-switch">
            <input type="hidden" name="is_translation_target" value="0">
            <input type="checkbox" class="form-check-input" name="is_translation_target" id="is_translation_target" value="1"
                   @checked(old('is_translation_target', $lang->is_translation_target ?? false))>
            <label class="form-check-label" for="is_translation_target">@lang('language::text.is_translation_target')</label>
        </div>
    </div>

    <div class="col-12">
        <div class="alert alert-light border small mb-0">
            <i class="ti ti-info-circle me-1"></i>@lang('language::text.flags_hint')
        </div>
    </div>
</div>
