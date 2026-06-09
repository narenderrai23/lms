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

            /* Collection items — the colvis click handler converts `.dt-button`
               into `.dropdown-item`, so style both and keep room for a checkbox. */
            .dt-button-collection.dropdown-menu .dt-button,
            .dt-button-collection.dropdown-menu .dropdown-item {
                position: relative;
                display: block;
                width: 100%;
                text-align: left;
                border: 0;
                background: transparent;
                color: var(--bs-body-color);
                padding: .375rem 1rem .375rem 2.25rem;
            }

            .dt-button-collection.dropdown-menu .dt-button:hover,
            .dt-button-collection.dropdown-menu .dropdown-item:hover {
                background: var(--bs-tertiary-bg);
            }

            /* Checkbox indicator — checked (filled + tick) means the column is visible
               (DataTables marks visible columns with `.dt-button-active`). */
            .dt-button-collection.dropdown-menu .dt-button::before,
            .dt-button-collection.dropdown-menu .dropdown-item::before {
                content: "";
                position: absolute;
                left: .75rem;
                top: 50%;
                width: 1rem;
                height: 1rem;
                margin-top: -.5rem;
                border: 1px solid var(--bs-border-color, #dee2e6);
                border-radius: .25rem;
                background: #fff;
            }

            .dt-button-collection.dropdown-menu .dt-button.dt-button-active::before,
            .dt-button-collection.dropdown-menu .dropdown-item.dt-button-active::before {
                border-color: var(--bs-primary, #0d6efd);
                background: var(--bs-primary, #0d6efd);
            }

            .dt-button-collection.dropdown-menu .dt-button.dt-button-active::after,
            .dt-button-collection.dropdown-menu .dropdown-item.dt-button-active::after {
                content: "";
                position: absolute;
                left: 1.13rem;
                top: 50%;
                width: .3rem;
                height: .6rem;
                margin-top: -.42rem;
                border: solid #fff;
                border-width: 0 2px 2px 0;
                transform: rotate(45deg);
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
                            className: 'btn btn-soft-primary btn-sm dropdown me-3',
                            collectionLayout: 'dropdown-menu p-3',
                            // Align the dropdown to the button's right edge so it opens
                            // leftward and doesn't overflow the viewport when the button
                            // sits on the right (e.g. relocated into a card header).
                            align: 'button-right'
                        }]
                    }]
                });

                 // Style ColVis dropdown as Bootstrap dropdown
                $(document).on('click', '.buttons-collection', function () {
                    setTimeout(function () {
                        $('.dt-button-collection')
                            .addClass('dropdown-menu dropdown-menu-end show');

                        $('.dt-button-collection .dt-button')
                            .addClass('dropdown-item')
                            .removeClass('dt-button');
                    }, 10);
                });
            })();

            // Single factory used by every backend datatable. Per-table options are
            // merged on top of the shared defaults (later keys win), so a page can
            // override `order`, add `autoWidth`, etc. just by passing them in.
            window.initDataTable = function (selector, options = {}) {
                const table = $(selector).DataTable(Object.assign({
                    processing: true,
                    serverSide: true,
                    responsive: true,
                }, options));

                // Relocate the DataTables column-visibility ("Columns") button from
                // the table's top control area into the card header. Each page opts
                // in by placing a `<div id="dt-colvis-slot">` in its section-header;
                // if absent, the button stays where DataTables drew it.
                const tableId = $(selector).attr('id');
                const colvis = tableId
                    ? document.querySelector('#' + tableId + '_wrapper .dt-buttons')
                    : null;
                const colvisSlot = document.getElementById('dt-colvis-slot');
                if (colvis && colvisSlot) {
                    colvisSlot.appendChild(colvis);
                }

                return table;
            };
        </script>
    @endpush
@endonce
