@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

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

            <div class="mb-2 ms-2">
                <a href="{{ route("backend.$module_name.export") }}"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-file-download me-2"></i>{{ __('language::text.export') }}
                </a>
            </div>

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <button type="button" class="btn btn-white d-flex align-items-center"
                            data-bs-toggle="modal" data-bs-target="#languageImportModal">
                        <i class="ti ti-file-upload me-2"></i>{{ __('language::text.import') }}
                    </button>
                </div>
            @endcan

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

@section('content')
    <div class="card">
        <x-backend.section-header :title="__($module_title)" :icon="$module_icon">
            <div id="dt-colvis-slot" class="d-flex align-items-center"></div>
        </x-backend.section-header>

        <div class="card-body">
            <div class="row mt-4">
                <div class="col">
                    <table id="datatable" class="table table-bordered table-hover table-responsive-sm">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>@lang('language::text.code')</th>
                                <th>@lang('language::text.name')</th>
                                <th>@lang('language::text.native_name')</th>
                                <th>@lang('language::text.source')</th>
                                <th>@lang('language::text.target')</th>
                                <th>@lang('language::text.status')</th>
                                <th>@lang('language::text.updated_at')</th>
                                <th class="text-end">@lang('language::text.action')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
        <div class="card-footer"></div>
    </div>

    {{-- Bulk-import languages (Excel / CSV) --}}
    @can('add_' . $module_name)
        <div class="modal fade" id="languageImportModal" tabindex="-1" aria-labelledby="languageImportLabel"
             aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route("backend.$module_name.import") }}" method="POST"
                          enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="languageImportLabel">
                                <i class="ti ti-file-upload me-2"></i>@lang('language::text.import_title')
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="@lang('Close')"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="import_file">@lang('language::text.import_file')</label>
                            <input type="file" name="import_file" id="import_file" required
                                   accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                   class="form-control @error('import_file') is-invalid @enderror">
                            @error('import_file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="border rounded-3 bg-light p-3 mt-3 small text-muted">
                                <p class="mb-1">@lang('language::text.import_help_intro')</p>
                                <p class="mb-1">@lang('language::text.import_help_required')</p>
                                <p class="mb-2">@lang('language::text.import_help_optional')</p>
                                <a href="{{ route("backend.$module_name.import-template") }}"
                                   class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                                    <i class="ti ti-download"></i> @lang('language::text.import_download_template')
                                </a>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-white" data-bs-dismiss="modal">@lang('Cancel')</button>
                            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1">
                                <i class="ti ti-upload"></i> @lang('language::text.import_button')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('after-scripts')
    @include('backend.includes.datatable')
    <script type="module">
        initDataTable('#datatable', {
            ajax: '{{ route("backend.$module_name.index_data") }}',
            order: [[0, 'asc']],
            columns: [
                { data: 'id', name: 'id' },
                { data: 'code', name: 'code' },
                { data: 'name', name: 'name' },
                { data: 'native_name', name: 'native_name' },
                { data: 'is_source', name: 'is_source', orderable: false, searchable: false },
                { data: 'is_translation_target', name: 'is_translation_target', orderable: false, searchable: false },
                { data: 'status', name: 'status', searchable: false },
                { data: 'updated_at', name: 'updated_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false },
            ]
        });
    </script>

    {{-- Re-open the import modal if the uploaded file failed validation, so the
         inline error is visible instead of being hidden behind a closed modal. --}}
    @if ($errors->has('import_file'))
        <script type="module">
            const el = document.getElementById('languageImportModal');
            if (el && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(el).show();
        </script>
    @endif
@endpush
