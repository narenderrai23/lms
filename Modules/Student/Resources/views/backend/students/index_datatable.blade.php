@extends('backend.layouts.app')

@section('title')
    {{ __($module_action) }} {{ __($module_title) }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    <div class="card">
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
                <x-backend.buttons.trashed :module_name="$module_name" :small="true" />
            </x-slot>
        </x-backend.section-header>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table id="datatable" class="table table-bordered table-hover table-responsive-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@lang('student::text.name')</th>
                            <th>@lang('student::text.email')</th>
                            <th>@lang('student::text.mobile')</th>
                            <th>@lang('student::text.enrollment_number')</th>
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
    <script type="module">
        initDataTable('#datatable', {
            ajax: '{{ route("backend.$module_name.index_data") }}',
            order: [[0, 'desc']],
            columnDefs: [
                {
                    "targets": [6, 7], // Hides the 7th and 8th columns (zero-based index)
                    "visible": false,
                }
            ],
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'mobile', name: 'mobile' },
                { data: 'enrollment_number', name: 'enrollment_number' },
                { data: 'center', name: 'center', orderable: false, searchable: false },
                { data: 'courses', name: 'courses', orderable: false, searchable: false },
                { data: 'status_label', name: 'status', searchable: false },
                { data: 'updated_at', name: 'updated_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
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
