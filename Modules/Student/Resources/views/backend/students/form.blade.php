{{-- ── Row 1: Name / Email / Status ───────────────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="name" class="form-label">@lang('student::text.name')</label>
            {!! field_required('required') !!}

            <input type="text"
                   name="name"
                   id="name"
                   class="form-control"
                   placeholder="@lang('student::text.name')"
                   required
                   value="{{ old('name', $data->name ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="email" class="form-label">@lang('student::text.email')</label>
            {!! field_required('required') !!}

            <input type="email"
                   name="email"
                   id="email"
                   class="form-control"
                   placeholder="@lang('student::text.email')"
                   required
                   value="{{ old('email', $data->email ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="status" class="form-label">@lang('student::text.status')</label>
            {!! field_required('required') !!}

            <select name="status" id="status" class="form-select select2" required>
                <option value="">-- Select --</option>
                <option value="1" {{ old('status', $data->status ?? '1') == '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ old('status', $data->status ?? '') == '0' ? 'selected' : '' }}>Inactive</option>
                <option value="2" {{ old('status', $data->status ?? '') == '2' ? 'selected' : '' }}>Pending</option>
            </select>
        </div>
    </div>
</div>

{{-- ── Row 2: Mobile / Gender / Date of Birth ─────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="mobile" class="form-label">@lang('student::text.mobile')</label>
            {!! field_required('required') !!}

            <input type="text"
                   name="mobile"
                   id="mobile"
                   class="form-control"
                   maxlength="20"
                   placeholder="@lang('student::text.mobile')"
                   required
                   value="{{ old('mobile', $data->mobile ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="gender" class="form-label">@lang('student::text.gender')</label>

            <select name="gender" id="gender" class="form-select select2">
                <option value="">-- Select --</option>
                <option value="male" {{ old('gender', $data->gender ?? '') == 'male' ? 'selected' : '' }}>Male</option>
                <option value="female" {{ old('gender', $data->gender ?? '') == 'female' ? 'selected' : '' }}>Female</option>
                <option value="other" {{ old('gender', $data->gender ?? '') == 'other' ? 'selected' : '' }}>Other</option>
            </select>
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="date_of_birth" class="form-label">@lang('student::text.date_of_birth')</label>

            <input type="date"
                   name="date_of_birth"
                   id="date_of_birth"
                   class="form-control"
                   value="{{ old('date_of_birth', isset($data->date_of_birth) ? $data->date_of_birth?->format('Y-m-d') : '') }}">
        </div>
    </div>
</div>

{{-- ── Row 3: Enrollment No. / Center ──────────────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="enrollment_number" class="form-label">@lang('student::text.enrollment_number')</label>

            <input type="text"
                   id="enrollment_number"
                   class="form-control"
                   value="{{ $data->enrollment_number ?? '' }}"
                   placeholder="Auto-generated"
                   readonly>
            <small class="form-text text-muted">Assigned automatically — cannot be edited.</small>
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="center" class="form-label">@lang('student::text.center')</label>
            {!! field_required('required') !!}

            {{-- Stores center_id; the label is resolved for the saved/old value so
                 select2 shows it without an extra AJAX round-trip. --}}
            @php
                $selectedCenterId = old('center_id', $data->center_id ?? '');
                $selectedCenterName = $selectedCenterId
                    ? optional(\Modules\Center\Models\Center::find($selectedCenterId))->name
                    : '';
            @endphp
            <select name="center_id" id="center" class="form-select select2-ajax" style="width:100%;" required>
                <option value=""></option>
                @if ($selectedCenterId !== '' && $selectedCenterName)
                    <option value="{{ $selectedCenterId }}" selected>{{ $selectedCenterName }}</option>
                @endif
            </select>
        </div>
    </div>
</div>

{{-- ── Row 4: Address ─────────────────────────────────────────── --}}
<div class="row">
    <div class="col-12 mb-3">
        <div class="form-group">
            <label for="address" class="form-label">@lang('student::text.address')</label>

            <textarea name="address"
                      id="address"
                      rows="2"
                      class="form-control"
                      placeholder="@lang('student::text.address')">{{ old('address', $data->address ?? '') }}</textarea>
        </div>
    </div>
</div>

@empty($data)
    {{-- ── Course enrolments (create only) ─────────────────────────────
         Selected courses become course_enrollments rows for the new student.
         On edit, enrolments are managed from the student show page. --}}
    <div class="row">
        <div class="col-12 mb-3">
            <div class="form-group">
                <label for="courses" class="form-label">@lang('student::text.courses')</label>
                {!! field_required('required') !!}

                @php $selectedCourses = collect(old('courses', [])); @endphp
                <select name="courses[]" id="courses" class="form-select select2" multiple required
                        data-placeholder="@lang('student::text.courses')">
                    @foreach (\Modules\Course\Models\Course::active()->orderBy('title')->get(['id', 'title']) as $course)
                        <option value="{{ $course->id }}" {{ $selectedCourses->contains($course->id) ? 'selected' : '' }}>{{ $course->title }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted">@lang('student::text.courses_help')</small>
            </div>
        </div>
    </div>
@endempty

@empty($data)
    <div class="alert alert-info">
        <i class="ti ti-info-circle"></i>
        A random password is generated automatically. The student should use the password-reset flow to set their own.
    </div>
@endempty

<x-library.select2 />

@push('after-scripts')
    <script>
        $(function () {
            // Initialise an AJAX-backed select2. `select2-ajax` is deliberately
            // NOT `select2`, so the global initialiser skips these and we control
            // the remote data source here.
            function ajaxSelect2(selector, url, placeholder) {
                $(selector).select2({
                    theme: 'default',
                    width: '100%',
                    placeholder: placeholder,
                    allowClear: true,
                    minimumInputLength: 0,
                    ajax: {
                        url: url,
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return { q: params.term, page: params.page || 1 };
                        },
                        processResults: function (data, params) {
                            params.page = params.page || 1;
                            return {
                                results: data.results,
                                pagination: { more: data.pagination.more }
                            };
                        },
                        cache: true
                    }
                });
            }

            ajaxSelect2('#center', '{{ route('backend.students.centers') }}', '@lang('student::text.center')');
        });
    </script>
@endpush