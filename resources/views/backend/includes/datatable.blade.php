{{--
    Shared DataTable bootstrap.

    @include this once inside the page's @push('after-scripts') stack, then call
    the global factory to build a server-side table with the project-wide defaults
    (processing + serverSide + responsive) and the ColVis "Columns" button already
    wired in. Each page only supplies what is unique to its table:

        @push('after-scripts')
            @include('backend.includes.datatable')
            <script type="module">
                initDataTable('#datatable', {
                    ajax: '{{ route("backend.$module_name.index_data") }}',
                    columns: [
                        { data: 'id',     name: 'id' },
                        { data: 'name',   name: 'name' },
                        { data: 'action', name: 'action', orderable: false, searchable: false },
                    ],
                    // ...any per-table overrides (order, autoWidth, ...) merge on top of the defaults
                });
            </script>
        @endpush

    Everything is loaded here once: the DataTables core CSS/JS, the Buttons + ColVis
    extension (CDN, matching the bundled DataTables 2.x), a GLOBAL default layout that
    gives every table a Bootstrap-styled "Columns" show/hide button next to the
    page-length control, and the initDataTable() factory. Pages no longer need their
    own @push('after-styles') asset block.

    @param bool $module  true (default) => load the scripts as <script type="module">
                         (the per-page module loader most backend pages use); false =>
                         classic <script> for the few pages that init DataTables inside
                         $(document).ready().
--}}
@once
    @php $isModule = $module ?? true; @endphp

    @push('after-styles')
        <link rel="stylesheet" href="{{ asset('vendor/datatable/datatables.min.css') }}">
        <style>
            /* The ColVis trigger button and dropdown container use Bootstrap classes
               (applied via the Buttons `className`/`collectionLayout` options below).
               These rules only cover the collection items, which DataTables still
               renders as `.dt-button`, mapping them onto Bootstrap's dropdown-item
               look using Bootstrap variables. */
            div.dt-buttons {
                margin-right: .5rem;
            }

            .dt-button-collection.dropdown-menu {
                display: block;
                min-width: 12rem;
            }

            .dt-button-collection.dropdown-menu .dt-button {
                display: block;
                width: 100%;
                text-align: left;
                border: 0;
                background: transparent;
                color: var(--bs-body-color);
                padding: var(--bs-dropdown-item-padding-y, .25rem) var(--bs-dropdown-item-padding-x, 1rem);
            }

            .dt-button-collection.dropdown-menu .dt-button:hover {
                background: var(--bs-tertiary-bg);
            }

            .dt-button-collection.dropdown-menu .dt-button.dt-button-active {
                color: var(--bs-primary-text-emphasis);
                background: var(--bs-primary-bg-subtle);
            }
        </style>
    @endpush

    @push('after-scripts')
        {{-- DataTables core, then the Buttons + ColVis extension. --}}
        <script @if($isModule) type="module" @endif src="{{ asset('vendor/datatable/datatables.min.js') }}"></script>
        <script @if($isModule) type="module" @endif src="https://cdn.datatables.net/buttons/3.0.2/js/dataTables.buttons.min.js"></script>
        <script @if($isModule) type="module" @endif src="https://cdn.datatables.net/buttons/3.0.2/js/buttons.colVis.min.js"></script>

        <script @if($isModule) type="module" @endif>
            (function () {
                if (!window.DataTable) {
                    return;
                }

                var current = DataTable.defaults.layout || {};

                // Keep the default page-length control and append a Bootstrap-styled
                // Column Visibility button to every table on the page.
                DataTable.defaults.layout = Object.assign({}, current, {
                    topStart: ['pageLength', {
                        buttons: [{
                            extend: 'colvis',
                            text: '<i class="ti ti-columns"></i> {{ __('Columns') }}',
                            className: 'btn btn-outline-secondary btn-sm',
                            collectionLayout: 'dropdown-menu'
                        }]
                    }]
                });
            })();

            // Single factory used by every backend datatable. Per-table options are
            // merged on top of the shared defaults (later keys win), so a page can
            // override `order`, add `autoWidth`, etc. just by passing them in.
            window.initDataTable = function (selector, options = {}) {
                return $(selector).DataTable(Object.assign({
                    processing: true,
                    serverSide: true,
                    responsive: true,
                }, options));
            };
        </script>
    @endpush
@endonce
