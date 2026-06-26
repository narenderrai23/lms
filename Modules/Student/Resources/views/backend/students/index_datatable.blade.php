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
                            <th>@lang('student::text.email')</th>
                            <th>@lang('student::text.mobile')</th>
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
                                    <select name="course_id" class="form-select" required>
                                        <option value="">{{ __('course::text.select_course') }}</option>
                                        @foreach(\Modules\Course\Models\Course::active()->orderBy('title')->get(['id', 'title']) as $course)
                                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                                        @endforeach
                                    </select>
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
                    "targets": [4, 6], // Hides the courses + status columns (zero-based index)
                    "visible": false,
                }
            ],
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'mobile', name: 'mobile' },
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
        if (assignModal) {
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

                // Reset the dropdown and hide courses the student already has, so the
                // same course can't be assigned twice.
                const courseSelect = assignModal.querySelector('select[name="course_id"]');
                if (courseSelect) {
                    courseSelect.value = '';
                    Array.from(courseSelect.options).forEach(opt => {
                        if (!opt.value) return; // keep the placeholder
                        const taken = enrolledIds.has(opt.value);
                        opt.hidden = taken;
                        opt.disabled = taken;
                    });
                }
            });
        }
    </script>
@endpush
