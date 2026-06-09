@extends('backend.layouts.app')

@section("title")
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

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.create") }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section("content")
    <div class="card">
            <x-backend.section-header :title="__($module_title)" :icon="$module_icon">
                    <a
                        href="{{ route("backend.$module_name.index") }}"
                        class="btn btn-outline-secondary btn-sm mt-1"
                        data-toggle="tooltip"
                        title="{{ __(ucwords($module_name)) }} List"
                    >
                        <i class="ti ti-list"></i>
                        List
                    </a>
            </x-backend.section-header>
        <div class="card-body">
            <div class="row">
                <div class="col">
                    <div class="table-responsive">
                        <table class="table-bordered table">
                            <?php $data = json_decode($$module_name_singular->data); ?>

                            <tbody>
                                <tr>
                                    <th>Title</th>
                                    <th>
                                        {{ $data->title }}
                                    </th>
                                </tr>
                                <tr>
                                    <th>Text</th>
                                    <td>
                                        {!! $data->text !!}
                                    </td>
                                </tr>
                                @if ($data->url_backend != "")
                                    <tr>
                                        <th>URL Backend</th>
                                        <td>
                                            Backend:
                                            <a href="{{ $data->url_backend }}">{{ $data->url_backend }}</a>
                                        </td>
                                    </tr>
                                @endif

                                @if ($data->url_frontend != "")
                                    <tr>
                                        <th>URL Frontend</th>
                                        <td>
                                            Frontend:
                                            <a href="{{ $data->url_frontend }}">{{ $data->url_frontend }}</a>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer">
            <div class="row">
                <div class="col">
                    <small class="text-muted float-end">
                        Updated: {{ $$module_name_singular->updated_at->diffForHumans() }}, Created at:
                        {{ $$module_name_singular->created_at->isoFormat("LLLL") }}
                    </small>
                </div>
            </div>
        </div>
    </div>
@endsection

