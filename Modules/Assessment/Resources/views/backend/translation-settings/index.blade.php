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
                {{ __('Control how Assessment Test questions are auto-translated. API keys stay in your .env file; this page controls whether translation runs, which provider (AI) is used, and the model.') }}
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
                        <small class="text-muted">{{ __('The matching API key must be set in .env (except Ollama, which is local).') }}</small>

                        {{-- Which provider keys are configured in .env --}}
                        <div class="mt-2 d-flex flex-wrap gap-2">
                            @foreach ($keyStatus as $prov => $set)
                                <span class="badge bg-{{ $set ? 'success' : 'secondary' }}-subtle text-{{ $set ? 'success' : 'secondary' }} border">
                                    <i class="ti ti-{{ $set ? 'key' : 'key-off' }}"></i> {{ ucfirst($prov) }} {{ __('key') }}: {{ $set ? __('set') : __('missing') }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Provider-specific model / endpoint (shown for the active provider) --}}
                <div class="row g-3 mb-4" id="provider-fields">
                    <div class="col-12 col-md-6 driver-field" data-driver="gemini">
                        <label for="gemini_model" class="form-label">{{ __('Gemini Model') }}</label>
                        <input type="text" name="gemini_model" id="gemini_model" class="form-control"
                               value="{{ old('gemini_model', $values['gemini_model']) }}" placeholder="gemini-2.5-flash">
                    </div>
                    <div class="col-12 col-md-6 driver-field" data-driver="openrouter">
                        <label for="openrouter_model" class="form-label">{{ __('OpenRouter Model') }}</label>
                        <input type="text" name="openrouter_model" id="openrouter_model" class="form-control"
                               value="{{ old('openrouter_model', $values['openrouter_model']) }}" placeholder="openai/gpt-4o">
                    </div>
                    <div class="col-12 col-md-6 driver-field" data-driver="ollama">
                        <label for="ollama_endpoint" class="form-label">{{ __('Ollama Endpoint') }}</label>
                        <input type="text" name="ollama_endpoint" id="ollama_endpoint" class="form-control"
                               value="{{ old('ollama_endpoint', $values['ollama_endpoint']) }}" placeholder="http://localhost:11434">
                    </div>
                    <div class="col-12 col-md-6 driver-field" data-driver="ollama">
                        <label for="ollama_model" class="form-label">{{ __('Ollama Model') }}</label>
                        <input type="text" name="ollama_model" id="ollama_model" class="form-control"
                               value="{{ old('ollama_model', $values['ollama_model']) }}" placeholder="llama3.1">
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
        // Show only the model/endpoint fields for the selected provider.
        (function () {
            var driver = document.getElementById('driver');
            var fields = Array.prototype.slice.call(document.querySelectorAll('#provider-fields .driver-field'));
            function sync() {
                var v = driver.value;
                fields.forEach(function (el) {
                    el.style.display = (el.getAttribute('data-driver') === v) ? '' : 'none';
                });
            }
            if (driver) { driver.addEventListener('change', sync); sync(); }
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
                    gemini_model: val('gemini_model'),
                    openrouter_model: val('openrouter_model'),
                    ollama_endpoint: val('ollama_endpoint'),
                    ollama_model: val('ollama_model')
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
