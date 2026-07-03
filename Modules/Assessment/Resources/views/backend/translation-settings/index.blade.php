@extends('backend.layouts.app')

@section('title', __('Translation Settings'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Translation Settings')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-language">{{ __('Translation Settings') }}</x-backend.breadcrumb-item>

        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>
            @if (Route::has('backend.languages.index'))
                <div class="mb-2 ms-2">
                    <a href="{{ route('backend.languages.index') }}" class="btn btn-white d-flex align-items-center">
                        <i class="ti ti-language me-2"></i>{{ __('Languages') }}
                    </a>
                </div>
            @endif
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <x-backend.section-header :title="__('Assessment Translation')" icon="ti ti-language" />

        <div class="card-body">
            <p class="text-muted">
                {{ __('Assessment Test questions are auto-translated via the Laravel AI SDK. Configure everything here — enable/disable, provider, model, the provider API key and (for Ollama) the server URL. Keys are stored encrypted and override config/ai.php.') }}
            </p>

            <form action="{{ route('backend.translation-settings.update') }}" method="POST" class="mt-3">
                @csrf
                @method('PUT')

                {{-- Enable / disable --}}
                <div class="row mb-4">
                    <div class="col-12 col-md-8">
                        <label class="form-label d-block mb-1"><strong>{{ __('Enable Translation') }}</strong></label>
                        <div class="form-check form-switch">
                            <input type="hidden" name="enabled" value="0">
                            <input type="checkbox" class="form-check-input" role="switch" id="enabled" name="enabled" value="1"
                                   @checked(old('enabled', $enabled ? '1' : '0') == '1')>
                            <label class="form-check-label" for="enabled">{{ __('Auto-translate questions when their English content is saved') }}</label>
                        </div>
                        @error('enabled') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Provider / driver --}}
                <div class="row mb-4">
                    <div class="col-12 col-md-6">
                        <label for="driver" class="form-label"><strong>{{ __('Provider (AI)') }}</strong></label>
                        <select name="driver" id="driver" class="form-select @error('driver') is-invalid @enderror">
                            @foreach ($drivers as $value => $label)
                                <option value="{{ $value }}" @selected(old('driver', $driver) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('driver') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <small class="text-muted">{{ __('Set the provider API key below (Ollama needs none — it is local).') }}</small>

                        {{-- Which provider keys are currently configured (setting or config/ai.php) --}}
                        <div class="mt-2 d-flex flex-wrap gap-2">
                            @foreach ($keyStatus as $prov => $set)
                                <span class="badge bg-{{ $set ? 'success' : 'secondary' }}-subtle text-{{ $set ? 'success' : 'secondary' }} border">
                                    <i class="ti ti-{{ $set ? 'key' : 'key-off' }}"></i> {{ ucfirst($prov) }} {{ __('key') }}: {{ $set ? __('set') : __('missing') }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    {{-- Model — a provider-dependent dropdown (options injected by JS) --}}
                    <div class="col-12 col-md-6">
                        <label for="model" class="form-label"><strong>{{ __('Model') }}</strong></label>
                        <select name="model" id="model" class="form-select @error('model') is-invalid @enderror"
                                data-current="{{ old('model', $model) }}"></select>
                        <input type="text" name="model_custom" id="model_custom" class="form-control mt-2"
                               style="display:none" value="{{ old('model_custom') }}"
                               placeholder="{{ __('Custom model id') }}">
                        <small class="text-muted">{{ __('Models depend on the selected provider. Blank = provider default.') }}</small>
                        @error('model') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- API key + Ollama URL (shown per provider) --}}
                <div class="row mb-4">
                    <div class="col-12 col-md-6" id="api-key-field">
                        <label for="api_key" class="form-label"><strong>{{ __('API Key') }}</strong>
                            <span class="text-muted small" id="api-key-provider"></span></label>
                        <div class="input-group">
                            <input type="password" name="api_key" id="api_key" autocomplete="off" readonly
                                   class="form-control @error('api_key') is-invalid @enderror"
                                   placeholder="{{ __('Locked — click the lock to change the key') }}"
                                   data-edit-placeholder="{{ __('Enter a new key — leave blank to keep the current one') }}">
                            <button type="button" class="btn btn-outline-secondary" id="api-key-edit"
                                    title="{{ __('Edit key') }}"><i class="ti ti-lock"></i></button>
                            <button type="button" class="btn btn-outline-secondary" id="api-key-toggle" tabindex="-1"
                                    title="{{ __('Show / hide') }}"><i class="ti ti-eye"></i></button>
                        </div>
                        <small class="text-muted">{{ __('Stored encrypted. Overrides the key in config/ai.php for this provider. Leave blank to keep the current one.') }}</small>
                        @error('api_key') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6 driver-field" data-driver="ollama" id="ollama-url-field">
                        <label for="ollama_url" class="form-label"><strong>{{ __('Ollama Server URL') }}</strong></label>
                        <input type="text" name="ollama_url" id="ollama_url" class="form-control @error('ollama_url') is-invalid @enderror"
                               value="{{ old('ollama_url', $ollamaUrl) }}" placeholder="http://localhost:11434">
                        <small class="text-muted">{{ __('Base URL of the Ollama server (on WSL, the Windows host IP).') }}</small>
                        @error('ollama_url') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Read-only language summary (managed in the Languages module) --}}
                <div class="alert alert-light border small">
                    <i class="ti ti-info-circle me-1"></i>
                    {{ __('Source language') }}: <strong>{{ $source }}</strong> ·
                    {{ __('Target languages') }}: <strong>{{ implode(', ', $locales) ?: '—' }}</strong>
                    @if (Route::has('backend.languages.index'))
                        — <a href="{{ route('backend.languages.index') }}">{{ __('manage languages') }}</a>
                    @endif
                    <div class="text-muted mt-1">{{ __('Tip: verify the provider with') }} <code>php artisan assessment:translation-test</code></div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-device-floppy"></i> {{ __('Save Settings') }}
                    </button>
                    <button type="button" class="btn btn-outline-info" id="test-translation-btn"
                            data-url="{{ route('backend.translation-settings.test') }}">
                        <i class="ti ti-flask"></i> {{ __('Test translation') }}
                    </button>
                </div>

                {{-- Live AI test result --}}
                <div id="test-result" class="mt-3" style="display:none;"></div>
            </form>
        </div>
    </div>
@endsection

@push('after-scripts')
    <script>
        // ── Provider-dependent Model dropdown ──────────────────────────────────
        (function () {
            var PROVIDER_MODELS = @json($providerModels);
            var driverEl = document.getElementById('driver');
            var modelEl  = document.getElementById('model');
            var customEl = document.getElementById('model_custom');
            if (!driverEl || !modelEl) { return; }

            var DEFAULT_LABEL = @json(__('Provider default'));
            var OTHER_LABEL   = @json(__('Other (custom)…'));

            function syncCustom() {
                customEl.style.display = (modelEl.value === '__other__') ? '' : 'none';
            }

            function build(keep) {
                var list = PROVIDER_MODELS[driverEl.value] || [];
                modelEl.innerHTML = '';
                modelEl.add(new Option(DEFAULT_LABEL, ''));
                list.forEach(function (m) { modelEl.add(new Option(m, m)); });
                modelEl.add(new Option(OTHER_LABEL, '__other__'));

                var inList = keep && Array.prototype.some.call(modelEl.options, function (o) { return o.value === keep; });
                if (inList) {
                    modelEl.value = keep;
                } else if (keep) {
                    modelEl.value = '__other__';
                    customEl.value = keep;
                } else {
                    modelEl.value = '';
                }
                syncCustom();
            }

            // Changing the provider resets the model to its default.
            driverEl.addEventListener('change', function () { build(''); });
            modelEl.addEventListener('change', syncCustom);

            // Initial load keeps the currently-saved model.
            build(modelEl.getAttribute('data-current') || '');
        })();

        // ── API key + Ollama URL visibility (per provider) + password toggle ───
        (function () {
            var driverEl = document.getElementById('driver');
            var keyField = document.getElementById('api-key-field');
            var keyHint  = document.getElementById('api-key-provider');
            var urlField = document.getElementById('ollama-url-field');
            if (!driverEl) { return; }

            function sync() {
                var p = driverEl.value;
                if (keyField) keyField.style.display = (p === 'null') ? 'none' : '';
                if (keyHint)  keyHint.textContent = (p && p !== 'null') ? '(' + p + ')' : '';
                if (urlField) urlField.style.display = (p === 'ollama') ? '' : 'none';
            }
            driverEl.addEventListener('change', sync);
            sync();

            var toggle = document.getElementById('api-key-toggle');
            var input  = document.getElementById('api_key');
            if (toggle && input) {
                toggle.addEventListener('click', function () {
                    input.type = (input.type === 'password') ? 'text' : 'password';
                    var i = toggle.querySelector('i');
                    if (i) i.className = (input.type === 'password') ? 'ti ti-eye' : 'ti ti-eye-off';
                });
            }

            // API key is read-only on load so a saved key is never overwritten by
            // accident. The lock button unlocks it for editing; clicking again
            // re-locks and clears whatever was typed.
            var editBtn  = document.getElementById('api-key-edit');
            if (editBtn && input) {
                var lockedPh = input.getAttribute('placeholder') || '';
                var editPh   = input.getAttribute('data-edit-placeholder') || '';
                editBtn.addEventListener('click', function () {
                    var icon = editBtn.querySelector('i');
                    if (input.readOnly) {
                        input.readOnly = false;
                        input.placeholder = editPh;
                        if (icon) icon.className = 'ti ti-lock-open';
                        input.focus();
                    } else {
                        input.readOnly = true;
                        input.value = '';
                        input.type = 'password';
                        input.placeholder = lockedPh;
                        if (icon) icon.className = 'ti ti-lock';
                        var eye = toggle && toggle.querySelector('i');
                        if (eye) eye.className = 'ti ti-eye';
                    }
                });
            }
        })();

        // ── Live "Test translation" — runs a sample translation with the current
        //    (unsaved) provider selection and shows the result inline. ──────────
        (function () {
            var btn = document.getElementById('test-translation-btn');
            var out = document.getElementById('test-result');
            if (!btn || !out) { return; }

            var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
            var LABEL = btn.innerHTML;

            function esc(s) {
                return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                });
            }

            function val(id) { var el = document.getElementById(id); return el ? el.value : ''; }

            btn.addEventListener('click', function () {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> {{ __('Testing…') }}';
                out.style.display = 'block';
                out.innerHTML = '<div class="alert alert-light border mb-0"><span class="spinner-border spinner-border-sm"></span> {{ __('Contacting the provider…') }}</div>';

                var body = new URLSearchParams({
                    driver: val('driver'),
                    model: val('model'),
                    model_custom: val('model_custom'),
                    api_key: val('api_key'),
                    ollama_url: val('ollama_url')
                });

                fetch(btn.getAttribute('data-url'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: body.toString()
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.ok) {
                        out.innerHTML =
                            '<div class="alert alert-success mb-0">' +
                            '<div class="fw-semibold mb-2"><i class="ti ti-circle-check"></i> {{ __('Translation succeeded') }} ' +
                            '<span class="badge bg-success">' + esc(d.driver) + '</span> ' +
                            '<span class="badge bg-light text-dark border">' + esc(d.from) + ' → ' + esc(d.to) + '</span></div>' +
                            '<div class="small text-muted">{{ __('Question') }}</div><div>' + esc(d.question) + '</div>' +
                            '<div class="small text-muted mt-2">{{ __('Option') }} A</div><div>' + esc(d.option_a) + '</div>' +
                            '</div>';
                    } else {
                        out.innerHTML =
                            '<div class="alert alert-danger mb-0">' +
                            '<div class="fw-semibold"><i class="ti ti-alert-triangle"></i> {{ __('Translation failed') }} ' +
                            '<span class="badge bg-danger">' + esc(d.driver) + '</span></div>' +
                            '<div class="mt-1">' + esc(d.error) + '</div></div>';
                    }
                })
                .catch(function (e) {
                    out.innerHTML = '<div class="alert alert-danger mb-0"><i class="ti ti-alert-triangle"></i> ' + esc(e.message || e) + '</div>';
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.innerHTML = LABEL;
                });
            });
        })();
    </script>
@endpush
