{{-- ── Row 1: Name / Key / Status ─────────────────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="name" class="form-label">@lang('mailmanager::text.name')</label>
            {!! field_required('required') !!}

            <input type="text"
                   name="name"
                   id="name"
                   class="form-control"
                   placeholder="@lang('mailmanager::text.name')"
                   required
                   value="{{ old('name', $data->name ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="key" class="form-label">@lang('mailmanager::text.key')</label>
            {!! field_required('required') !!}

            <input type="text"
                   name="key"
                   id="key"
                   class="form-control"
                   placeholder="welcome"
                   pattern="[a-z0-9_]+"
                   required
                   value="{{ old('key', $data->key ?? '') }}">
            <small class="form-text text-muted">@lang('mailmanager::text.key_help')</small>
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="status" class="form-label">@lang('mailmanager::text.status')</label>
            {!! field_required('required') !!}

            <select name="status" id="status" class="form-select select2" required>
                <option value="1" {{ old('status', $data->status ?? '1') == '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ old('status', $data->status ?? '') === '0' || (isset($data) && (int) ($data->status ?? 1) === 0) ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
    </div>
</div>

{{-- ── Row 2: Subject ─────────────────────────────────────────── --}}
<div class="row">
    <div class="col-12 mb-3">
        <div class="form-group">
            <label for="subject" class="form-label">@lang('mailmanager::text.subject')</label>
            {!! field_required('required') !!}

            <input type="text"
                   name="subject"
                   id="subject"
                   class="form-control"
                   placeholder="@lang('mailmanager::text.subject')"
                   required
                   value="{{ old('subject', $data->subject ?? '') }}">
        </div>
    </div>
</div>

{{-- ── Row 3: Body ────────────────────────────────────────────── --}}
<div class="row">
    <div class="col-12 mb-3">
        <div class="form-group">
            <label for="body" class="form-label">@lang('mailmanager::text.body')</label>
            {!! field_required('required') !!}

            <textarea name="body"
                      id="body"
                      rows="12"
                      class="form-control font-monospace"
                      placeholder="<p>Hello &#123;&#123; name &#125;&#125;,</p>"
                      required>{{ old('body', $data->body ?? '') }}</textarea>

            <small class="form-text text-muted">
                @lang('mailmanager::text.body_help')
                <code>&#123;&#123; name &#125;&#125;</code>,
                <code>&#123;&#123; email &#125;&#125;</code>,
                <code>&#123;&#123; app_name &#125;&#125;</code>,
                <code>&#123;&#123; reset_url &#125;&#125;</code>
            </small>
        </div>
    </div>
</div>

<x-library.select2 />
