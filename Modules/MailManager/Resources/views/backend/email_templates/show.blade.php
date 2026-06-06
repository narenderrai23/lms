@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route='{{ route("backend.$module_name.index") }}' icon='{{ $module_icon }}'>
            {{ __($module_title) }}
        </x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active">{{ __($module_action) }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <x-backend.layouts.show :data="$email_template" :module_name="$module_name" :module_path="$module_path"
        :module_title="$module_title" :module_icon="$module_icon" :module_action="$module_action" />

    @php
        $sample = [
            'name'      => 'John Doe',
            'email'     => 'john@example.com',
            'app_name'  => config('app.name'),
            'reset_url' => url('/password/reset/sample-token'),
        ];
        $preview = $email_template->render($sample);
    @endphp

    {{-- ── Live preview (rendered with sample data) ───────────────────── --}}
    <div class="card mt-3">
        <x-backend.section-header>
            <i class="ti ti-eye"></i>
            @lang('mailmanager::text.preview')
            <small class="text-muted">({{ __('sample data') }})</small>
        </x-backend.section-header>

        <div class="card-body">
            <p class="mb-2"><strong>@lang('mailmanager::text.subject'):</strong> {{ $preview['subject'] }}</p>
            <iframe class="w-100 border rounded" style="min-height: 320px;"
                    srcdoc="{{ $preview['body'] }}" title="Email preview"></iframe>
        </div>
    </div>

    {{-- ── Send a test email ──────────────────────────────────────────── --}}
    <div class="card mt-3">
        <x-backend.section-header>
            <i class="ti ti-send"></i>
            @lang('mailmanager::text.send_test')
        </x-backend.section-header>

        <div class="card-body">
            <form action="{{ route("backend.$module_name.test", $email_template->id) }}" method="POST" class="row g-2">
                @csrf
                <div class="col-12 col-sm-6 col-md-4">
                    <input type="email" name="test_email" class="form-control"
                           placeholder="you@example.com" value="{{ auth()->user()->email ?? '' }}" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-send"></i> @lang('mailmanager::text.send_test')
                    </button>
                </div>
                <div class="col-12">
                    <small class="text-muted">@lang('mailmanager::text.send_test_help')</small>
                </div>
            </form>
        </div>
    </div>
@endsection
