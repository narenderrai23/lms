@extends('backend.layouts.app')

@section('title')
    {{ __($module_action) }} {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item
            type="active"
            icon="{{ $module_icon }}"
        >
            {{ __($module_title) }}
        </x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">

            <x-backend.section-header>
                <i class="{{ $module_icon }}"></i>
                {{ __($module_title) }}
                <small class="text-muted">{{ __($module_action) }}</small>

                <x-slot name="toolbar">
                    <x-backend.buttons.return-back :small="true" />
                    @can('add_' . $module_name)
                        <x-backend.buttons.create route='{{ route("backend.$module_name.create") }}'
                            title="{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}" :small="true" />
                    @endcan
                </x-slot>
            </x-backend.section-header>

            <div class="row mt-4">
                <div class="col">

                    <form
                        action="{{ route("backend.$module_name.store") }}"
                        method="POST"
                    >
                        @csrf

                        @if (count(config('settings.setting_fields', [])))

                            @foreach (config('settings.setting_fields') as $section => $fields)

                                <div class="card card-accent-primary mb-4">

                                    <div class="card-header">
                                        <i class="{{ Arr::get($fields, 'icon', 'glyphicon glyphicon-flash') }}"></i>
                                        &nbsp;
                                        {{ $fields['title'] }}
                                    </div>

                                    <div class="card-body">

                                        <p class="text-muted">
                                            {{ $fields['desc'] }}
                                        </p>

                                        <div class="row mt-3">
                                            <div class="col">

                                                @foreach ($fields['elements'] as $field)

                                                    @includeIf(
                                                        'settings::backend.settings.fields.' . $field['type']
                                                    )

                                                @endforeach

                                            </div>
                                        </div>

                                    </div>
                                </div>

                            @endforeach

                        @endif

                        <div class="row m-b-md">
                            <div class="col-md-12">

                                <x-backend.buttons.save />

                            </div>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>
@endsection