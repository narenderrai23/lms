@props([
    'data'          => '',
    'module_name'   => '',
    'module_path'   => '',
    'module_title'  => '',
    'module_icon'   => '',
    'module_action' => 'Trash',
])

<div class="card">
    @if ($slot->isNotEmpty())
        <div class="card-body">
            {{ $slot }}
        </div>
    @else
        <div class="card-body">
            <x-backend.section-header>
                <i class="{{ $module_icon }}" aria-hidden="true"></i>
                {{ __($module_title) }}
                <small class="text-muted">{{ __($module_action) }}</small>

                <x-slot name="toolbar">
                    <x-backend.buttons.return-back :small="true" />
                    <a
                        class="btn btn-secondary btn-sm"
                        href="{{ route("backend.$module_name.index") }}"
                        title="{{ __(ucwords($module_name)) }} @lang('List')"
                    >
                        <i class="ti ti-list" aria-hidden="true"></i>
                        @lang('List')
                    </a>
                </x-slot>
            </x-backend.section-header>

            <div class="row mt-4">
                <div class="col-12">
                    @if (count($data) > 0)
                        <form
                            id="trash-bulk-form"
                            method="POST"
                            action="{{ route("backend.$module_name.bulk-restore") }}"
                            onsubmit="return window.trashBulkConfirm(this)"
                        >
                            @csrf

                            {{-- Bulk action toolbar --}}
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <button
                                    type="submit"
                                    class="btn btn-warning btn-sm"
                                    data-trash-action="{{ route("backend.$module_name.bulk-restore") }}"
                                    data-trash-method="PATCH"
                                >
                                    <i class="ti ti-restore" aria-hidden="true"></i>
                                    @lang('Restore Selected')
                                </button>
                                <button
                                    type="submit"
                                    class="btn btn-danger btn-sm"
                                    data-trash-action="{{ route("backend.$module_name.bulk-force-delete") }}"
                                    data-trash-method="DELETE"
                                    data-trash-confirm="@lang('Permanently delete the selected records? This cannot be undone.')"
                                >
                                    <i class="ti ti-trash-x" aria-hidden="true"></i>
                                    @lang('Delete Selected Permanently')
                                </button>
                                <span class="text-muted small ms-2" id="trash-selected-count"></span>
                            </div>

                            <div class="table-responsive">
                                <table class="table-bordered table-hover table" id="datatable">
                                    <thead>
                                        <tr>
                                            <th style="width: 2.5rem;">
                                                <input type="checkbox" id="trash-check-all" aria-label="@lang('Select all')">
                                            </th>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Deleted At</th>
                                            <th>Created By</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($data as $row)
                                            <tr>
                                                <td>
                                                    <input
                                                        type="checkbox"
                                                        class="trash-check"
                                                        name="ids[]"
                                                        value="{{ $row->id }}"
                                                        aria-label="@lang('Select record') {{ $row->id }}"
                                                    >
                                                </td>
                                                <td>{{ $row->id }}</td>
                                                <td><strong>{{ $row->name ?? ($row->title ?? '—') }}</strong></td>
                                                <td>{{ optional($row->deleted_at)->isoFormat('llll') ?? $row->updated_at->isoFormat('llll') }}</td>
                                                <td>{{ $row->getAttributeValue('created_by') ?? '—' }}</td>
                                                <td class="text-end">
                                                    <a
                                                        class="btn btn-warning btn-sm"
                                                        data-method="PATCH"
                                                        data-token="{{ csrf_token() }}"
                                                        data-toggle="tooltip"
                                                        href="{{ route("backend.$module_name.restore", $row) }}"
                                                        title="{{ __('labels.backend.restore') }}"
                                                    >
                                                        <i class="ti ti-restore" aria-hidden="true"></i>
                                                        &nbsp;{{ __('labels.backend.restore') }}
                                                    </a>
                                                    <a
                                                        class="btn btn-danger btn-sm"
                                                        data-method="DELETE"
                                                        data-token="{{ csrf_token() }}"
                                                        data-confirm="@lang('Permanently delete this record? This cannot be undone.')"
                                                        data-toggle="tooltip"
                                                        href="{{ route("backend.$module_name.force-delete", $row) }}"
                                                        title="@lang('Delete Permanently')"
                                                    >
                                                        <i class="ti ti-trash" aria-hidden="true"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    @else
                        <div class="text-center">
                            <p>@lang('No record found in trash!')</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="card-footer">
        @if (!empty($data))
            <div class="row">
                <div class="col-12 col-sm-7">
                    <div class="float-start">
                        <small>
                            @lang('Total') {{ $data->total() }} {{ ucwords($module_name) }}
                        </small>
                    </div>
                </div>
                <div class="col-12 col-sm-5">
                    <div class="float-end">
                        {!! $data->render() !!}
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@once
    @push('after-scripts')
        <script>
            // Drives the bulk select / restore / force-delete toolbar in the trash view.
            (function () {
                var form = document.getElementById('trash-bulk-form');
                if (!form) return;

                var checkAll  = document.getElementById('trash-check-all');
                var boxes     = function () { return Array.prototype.slice.call(form.querySelectorAll('.trash-check')); };
                var counter   = document.getElementById('trash-selected-count');

                function selected() { return boxes().filter(function (b) { return b.checked; }); }

                function refresh() {
                    var n = selected().length;
                    if (counter) counter.textContent = n ? (n + ' selected') : '';
                    if (checkAll) {
                        var all = boxes();
                        checkAll.checked = all.length > 0 && n === all.length;
                        checkAll.indeterminate = n > 0 && n < all.length;
                    }
                }

                if (checkAll) {
                    checkAll.addEventListener('change', function () {
                        boxes().forEach(function (b) { b.checked = checkAll.checked; });
                        refresh();
                    });
                }
                boxes().forEach(function (b) { b.addEventListener('change', refresh); });

                // Each bulk button points the form at its own action + method, then submits.
                form.querySelectorAll('button[data-trash-action]').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();

                        if (selected().length === 0) {
                            alert('Please select at least one record.');
                            return;
                        }
                        if (btn.dataset.trashConfirm && !confirm(btn.dataset.trashConfirm)) {
                            return;
                        }

                        form.action = btn.dataset.trashAction;

                        // Spoof the HTTP method Laravel expects (PATCH / DELETE).
                        var spoof = form.querySelector('input[name="_method"]');
                        if (!spoof) {
                            spoof = document.createElement('input');
                            spoof.type = 'hidden';
                            spoof.name = '_method';
                            form.appendChild(spoof);
                        }
                        spoof.value = btn.dataset.trashMethod || 'POST';

                        form.submit();
                    });
                });

                // Guard against an empty submit from the Enter key.
                window.trashBulkConfirm = function () {
                    return selected().length > 0;
                };

                refresh();
            })();
        </script>
    @endpush
@endonce
