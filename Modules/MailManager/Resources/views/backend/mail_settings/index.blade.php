@extends('backend.layouts.app')

@section('title')
    {{ __($module_action) }} {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            @if (Route::has("backend.$module_name.trashed"))
                @can('restore_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.trashed") }}"
                           class="btn btn-white d-flex align-items-center">
                            <i class="ti ti-trash me-2"></i>{{ __('Trashed') }}
                        </a>
                    </div>
                @endcan
            @endif

            @if (Route::has("backend.$module_name.create"))
                @can('add_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.create") }}"
                           class="btn btn-primary d-flex align-items-center">
                            <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                        </a>
                    </div>
                @endcan
            @endif
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <x-backend.section-header :title="__($module_title)" :icon="$module_icon" />

        <div class="card-body">
            <form action="{{ route('backend.mail-settings.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-12 col-sm-4 mb-3">
                        <label for="mailer" class="form-label">@lang('mailmanager::text.mailer')</label>
                        {!! field_required('required') !!}
                        <select name="mailer" id="mailer" class="form-control select2 select" required>
                            @foreach (['smtp', 'log', 'sendmail', 'array', 'ses', 'postmark', 'resend'] as $opt)
                                <option value="{{ $opt }}" {{ old('mailer', $values['mailer'] ?? 'smtp') == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">@lang('mailmanager::text.mailer_help')</small>
                    </div>

                    <div class="col-12 col-sm-4 mb-3">
                        <label for="host" class="form-label">@lang('mailmanager::text.host')</label>
                        <input type="text" name="host" id="host" class="form-control"
                               value="{{ old('host', $values['host'] ?? '') }}" placeholder="smtp.mailgun.org">
                    </div>

                    <div class="col-12 col-sm-4 mb-3">
                        <label for="port" class="form-label">@lang('mailmanager::text.port')</label>
                        <input type="number" name="port" id="port" class="form-control"
                               value="{{ old('port', $values['port'] ?? '') }}" placeholder="587">
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-sm-4 mb-3">
                        <label for="username" class="form-label">@lang('mailmanager::text.username')</label>
                        <input type="text" name="username" id="username" class="form-control" autocomplete="off"
                               value="{{ old('username', $values['username'] ?? '') }}">
                    </div>

                    <div class="col-12 col-sm-4 mb-3">
                        <label for="password" class="form-label">@lang('mailmanager::text.password')</label>
                        <input type="password" name="password" id="password" class="form-control" autocomplete="new-password"
                               value="{{ old('password', $values['password'] ?? '') }}">
                    </div>

                    <div class="col-12 col-sm-4 mb-3">
                        <label for="encryption" class="form-label">@lang('mailmanager::text.encryption')</label>
                        @php $enc = old('encryption', $values['encryption'] ?? ''); $enc = $enc === '' ? 'none' : $enc; @endphp
                        <select name="encryption" id="encryption" class="form-select select2">
                            @foreach (['tls', 'ssl', 'none'] as $opt)
                                <option value="{{ $opt }}" {{ $enc == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-sm-4 mb-3">
                        <label for="from_address" class="form-label">@lang('mailmanager::text.from_address')</label>
                        <input type="email" name="from_address" id="from_address" class="form-control"
                               value="{{ old('from_address', $values['from_address'] ?? '') }}" placeholder="hello@example.com">
                    </div>

                    <div class="col-12 col-sm-4 mb-3">
                        <label for="from_name" class="form-label">@lang('mailmanager::text.from_name')</label>
                        <input type="text" name="from_name" id="from_name" class="form-control"
                               value="{{ old('from_name', $values['from_name'] ?? '') }}" placeholder="{{ config('app.name') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-device-floppy"></i> @lang('Save')
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Send a test email ──────────────────────────────────────────── --}}
    <div class="card mt-3">
        <x-backend.section-header :title="__('mailmanager::text.send_test')" icon="ti ti-send" />

        <div class="card-body">
            <form action="{{ route('backend.mail-settings.test') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-12 col-sm-6 col-md-4">
                    <input type="email" name="test_email" class="form-control"
                           placeholder="you@example.com" value="{{ auth()->user()->email ?? '' }}" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="ti ti-send"></i> @lang('mailmanager::text.send_test')
                    </button>
                </div>
                <div class="col-12">
                    <small class="text-muted">@lang('mailmanager::text.send_test_help')</small>
                </div>
            </form>
        </div>
    </div>

<x-library.select2 />

@endsection
