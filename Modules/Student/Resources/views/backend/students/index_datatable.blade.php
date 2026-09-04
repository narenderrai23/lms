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
            {{-- Filters in card-header right-content (SmartHR list pattern) --}}
            {{-- Status filter --}}
            <div class="me-3">
                <select id="filter_status" class="form-select form-select-sm" style="min-width:9rem;"
                        aria-label="@lang('student::text.status')">
                    <option value="">@lang('student::text.status') — @lang('All')</option>
                    <option value="1">@lang('Active')</option>
                    <option value="0">@lang('Inactive')</option>
                    <option value="2">@lang('Pending')</option>
                </select>
            </div>

            {{-- Center filter (AJAX) --}}
            <div class="me-3 dt-filter" style="width:14rem;">
                <select id="filter_center" class="form-select form-select-sm select2-ajax" style="width:100%;"
                        data-url="{{ route('backend.students.centers') }}"
                        data-placeholder="@lang('student::text.center')"></select>
            </div>

            {{-- DataTables column-visibility button is relocated here via JS --}}
            <div id="dt-colvis-slot" class="d-flex align-items-center"></div>
        </x-backend.section-header>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table id="datatable" class="table">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>@lang('student::text.name')</th>
                            <th>@lang('student::text.email') / @lang('student::text.mobile')</th>
                            <th>@lang('student::text.preferred_language')</th>
                            {{-- <th>@lang('student::text.enrollment_number')</th> --}}
                            <th>@lang('student::text.center')</th>
                            <th>@lang('student::text.enrolled_courses')</th>
                            <th>@lang('student::text.status')</th>
                            <th>@lang('student::text.updated_at')</th>
                            <th class="text-end">@lang('student::text.action')</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    {{-- ── Assign Course modal (shared; student is set per-row via JS) ──── --}}
    @can('add_enrollments')
        @php
            $assignCourses = \Modules\Course\Models\Course::active()
                ->withCount('modules')
                ->orderBy('title')
                ->get();

            // Compact per-course details for the "show details on select" panel below.
            $assignCourseDetails = $assignCourses->mapWithKeys(fn ($c) => [$c->id => [
                'title'            => $c->title,
                'summary'          => \Illuminate\Support\Str::limit((string) $c->summary, 160),
                'duration_weeks'   => $c->duration_weeks,
                'fee_min'          => $c->fee_min,
                'fee_max'          => $c->fee_max,
                'modules_count'    => $c->modules_count,
                'language_default' => $c->language_default,
                'thumbnail'        => $c->thumbnail_small_url ? asset($c->thumbnail_small_url) : null,
            ]]);
        @endphp
        <div class="modal fade" id="assignCourseModal" tabindex="-1" aria-labelledby="assignCourseModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('backend.enrollments.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="student_id" id="assign_student_id" value="">
                        <input type="hidden" name="redirect" value="students">
                        <input type="hidden" name="status" value="1">

                        <div class="modal-header">
                            <h5 class="modal-title" id="assignCourseModalLabel">
                                <i class="ti ti-book"></i> @lang('course::text.assign_course')
                                <small class="text-muted">— <span class="assign-student-name"></span></small>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                        </div>

                        <div class="modal-body">
                            {{-- Already-enrolled courses for this student (filled per-row via JS). --}}
                            <div class="assign-enrolled-wrap d-none mb-3">
                                <div class="fw-semibold mb-2">
                                    <i class="ti ti-checks"></i> @lang('course::text.enrolled_courses')
                                </div>
                                <div class="assign-enrolled-list list-group"></div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">@lang('course::text.course')</label>
                                    {!! field_required('required') !!}
                                    <select name="course_id" id="assign_course_id" class="form-select"
                                            style="width:100%;" data-placeholder="{{ __('course::text.select_course') }}" required>
                                        <option value="">{{ __('course::text.select_course') }}</option>
                                        @foreach($assignCourses as $course)
                                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                                        @endforeach
                                    </select>

                                    {{-- Details of the picked course (filled via JS on select). --}}
                                    <div id="assign_course_details" class="d-none mt-3 border rounded p-3 bg-body-tertiary">
                                        <div class="d-flex gap-3">
                                            <img class="acd-thumb rounded d-none" width="72" height="72"
                                                 style="object-fit:cover;" alt="">
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold acd-title"></div>
                                                <p class="text-muted small mb-2 acd-summary"></p>
                                                <div class="d-flex flex-wrap gap-3 small text-muted">
                                                    <span class="acd-duration"><i class="ti ti-calendar-week me-1"></i><span></span></span>
                                                    <span class="acd-modules"><i class="ti ti-list-check me-1"></i><span></span></span>
                                                    <span class="acd-fee"><i class="ti ti-cash me-1"></i><span></span></span>
                                                    <span class="acd-language"><i class="ti ti-language me-1"></i><span></span></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">@lang('course::text.started_at')</label>
                                    <input type="date" name="started_at" class="form-control" value="{{ now()->toDateString() }}">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">@lang('course::text.expires_at')</label>
                                    <input type="date" name="expires_at" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-plus"></i> @lang('course::text.assign')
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
    @include('backend.includes.magic_link_modal')
    {{-- select2 (+ AJAX initialiser) for the breadcrumb Center filter --}}
    <x-library.select2 />
    <script type="module">
        const table = initDataTable('#datatable', {
            ajax: {
                url: '{{ route("backend.$module_name.index_data") }}',
                // Send the breadcrumb filter values with every datatable request.
                data: function (d) {
                    d.filter_status = $('#filter_status').val() || '';
                    d.filter_center = $('#filter_center').val() || '';
                }
            },
            order: [[0, 'desc']],
            columnDefs: [
                {
                    "targets": [3, 5], // Hides the language + courses columns (zero-based index)
                    "visible": false,
                }
            ],
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                // Email + mobile share one cell; StudentsController::index_data
                // renders both and its filterColumn searches both.
                { data: 'email', name: 'email' },
                { data: 'preferred_language', name: 'preferred_language', orderable: false, searchable: false },
                // { data: 'enrollment_number', name: 'enrollment_number' },
                { data: 'center', name: 'center', orderable: false, searchable: false },
                { data: 'courses', name: 'courses', orderable: false, searchable: false },
                { data: 'status_label', name: 'status', searchable: false },
                { data: 'updated_at', name: 'updated_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });

        // Reload the table whenever a breadcrumb filter changes.
        $('#filter_status, #filter_center').on('change', function () {
            table.ajax.reload();
        });

        // Populate the shared Assign Course modal from the clicked row's button.
        // Bootstrap delegates [data-bs-toggle="modal"] on document, so this works
        // for the datatable's dynamically-rendered rows too.
        const assignModal = document.getElementById('assignCourseModal');
        // Snapshot the full course list once, so the dropdown can be rebuilt per row
        // (dropping courses the student already has) even after select2 wraps it.
        const $assignCourseSelect = $('#assign_course_id');
        const allCourseOptions = $assignCourseSelect.find('option').map(function () {
            return { value: this.value, text: this.textContent };
        }).get();
        if (assignModal) {
            // Per-course details, rendered into #assign_course_details on select.
            const courseDetails = @json($assignCourseDetails ?? (object) []);
            const LBL = {
                weeks: @json(__('weeks')),
                modules: @json(__('course::text.modules')),
                fee: @json(__('Fee')),
                language: @json(__('Language')),
            };
            const detailsPanel = document.getElementById('assign_course_details');

            function setMeta(sel, text) {
                const el = detailsPanel && detailsPanel.querySelector(sel);
                if (!el) return;
                el.querySelector('span').textContent = text || '';
                el.classList.toggle('d-none', !text);
            }

            function renderCourseDetails(id) {
                if (!detailsPanel) return;
                const d = id ? courseDetails[id] : null;
                if (!d) { detailsPanel.classList.add('d-none'); return; }

                const img = detailsPanel.querySelector('.acd-thumb');
                if (d.thumbnail) { img.src = d.thumbnail; img.classList.remove('d-none'); }
                else { img.removeAttribute('src'); img.classList.add('d-none'); }

                detailsPanel.querySelector('.acd-title').textContent = d.title || '';
                const summaryEl = detailsPanel.querySelector('.acd-summary');
                summaryEl.textContent = d.summary || '';
                summaryEl.classList.toggle('d-none', !d.summary);

                setMeta('.acd-duration', d.duration_weeks ? `${d.duration_weeks} ${LBL.weeks}` : '');
                setMeta('.acd-modules', (d.modules_count != null) ? `${d.modules_count} ${LBL.modules}` : '');

                const min = parseFloat(d.fee_min) || 0, max = parseFloat(d.fee_max) || 0;
                let feeText = '';
                if (min || max) {
                    const lo = Math.min(min || max, max || min), hi = Math.max(min, max);
                    feeText = `${LBL.fee}: ` + (lo !== hi
                        ? `${lo.toLocaleString()} – ${hi.toLocaleString()}`
                        : hi.toLocaleString());
                }
                setMeta('.acd-fee', feeText);
                setMeta('.acd-language', d.language_default ? `${LBL.language}: ${d.language_default}` : '');

                detailsPanel.classList.remove('d-none');
            }

            // select2 fires a native (bubbling) change on the underlying select.
            $(assignModal).on('change', '#assign_course_id', function () {
                renderCourseDetails(this.value);
            });

            assignModal.addEventListener('show.bs.modal', function (event) {
                const btn = event.relatedTarget;
                if (!btn) return;

                assignModal.querySelector('#assign_student_id').value = btn.getAttribute('data-student-id') || '';
                assignModal.querySelector('.assign-student-name').textContent = btn.getAttribute('data-student-name') || '';

                // Already-enrolled courses for the clicked student.
                let enrolled = [];
                try {
                    enrolled = JSON.parse(btn.getAttribute('data-enrolled-courses') || '[]');
                } catch (e) {
                    enrolled = [];
                }
                const enrolledIds = new Set(enrolled.map(c => String(c.id)));

                // Show each enrolled course with its details on top (or hide the
                // panel when the student has no enrollments yet).
                const L = {
                    started: @json(__('course::text.started_at')),
                    expires: @json(__('course::text.expires_at')),
                    expired: @json(__('course::text.expired')),
                };
                const wrap = assignModal.querySelector('.assign-enrolled-wrap');
                const list = assignModal.querySelector('.assign-enrolled-list');
                if (list) {
                    list.replaceChildren(...enrolled.map(c => {
                        const item = document.createElement('div');
                        item.className = 'list-group-item';

                        const top = document.createElement('div');
                        top.className = 'd-flex justify-content-between align-items-center';

                        const title = document.createElement('span');
                        title.className = 'fw-semibold';
                        title.textContent = c.title; // textContent => no HTML injection

                        const status = document.createElement('span');
                        status.className = 'badge bg-' + (c.expired ? 'danger' : (c.status_class || 'secondary'));
                        status.textContent = c.expired ? L.expired : c.status;

                        top.append(title, status);

                        const meta = document.createElement('small');
                        meta.className = 'text-muted d-block mt-1';
                        meta.textContent = [
                            c.started_at ? `${L.started}: ${c.started_at}` : null,
                            `${L.expires}: ${c.expires_at || '—'}`,
                        ].filter(Boolean).join(' · ');

                        item.append(top, meta);
                        return item;
                    }));
                }
                if (wrap) wrap.classList.toggle('d-none', enrolled.length === 0);

                // Rebuild the select2 dropdown for this row, dropping courses the
                // student already has so the same course can't be assigned twice.
                if ($assignCourseSelect.length) {
                    if ($assignCourseSelect.data('select2')) {
                        $assignCourseSelect.select2('destroy');
                    }
                    $assignCourseSelect.empty();
                    allCourseOptions.forEach(o => {
                        if (o.value && enrolledIds.has(o.value)) return; // hide taken
                        $assignCourseSelect.append(new Option(o.text, o.value, false, false));
                    });
                    $assignCourseSelect.select2({
                        dropdownParent: $(assignModal),
                        width: '100%',
                        placeholder: $assignCourseSelect.data('placeholder'),
                    });
                    $assignCourseSelect.val('').trigger('change.select2');
                    renderCourseDetails(''); // reset the details panel for the new row
                }
            });
        }
    </script>
@endpush
