@php $wizard = $wizard ?? false; @endphp
@if ($wizard)<div class="wizard-step" data-step="1">@endif

{{-- ── Profile image ──────────────────────────────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="avatar" class="form-label">{{ __('Profile Image') }}</label>
            <input type="file" name="avatar" id="avatar" class="form-control has-preview" accept="image/*">
            <small class="form-text text-muted">
                {{ __('JPG, PNG or WEBP. Max 2MB.') }}
                @if (!empty($data) && !empty($data->avatar)) {{ __('Leave empty to keep the current image.') }} @endif
            </small>
        </div>
    </div>
    @if (!empty($data) && !empty($data->avatar))
        <div class="col-auto mb-3">
            <img src="{{ asset($data->avatar) }}" alt="{{ $data->name ?? '' }}"
                 class="img-thumbnail rounded" style="height:74px;width:74px;object-fit:cover;">
        </div>
    @endif
</div>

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
            <label for="biometric_id" class="form-label">@lang('student::text.biometric_id')</label>

            <input type="text"
                   name="biometric_id"
                   id="biometric_id"
                   class="form-control"
                   maxlength="50"
                   placeholder="@lang('student::text.biometric_id_help')"
                   value="{{ old('biometric_id', $data->biometric_id ?? '') }}">
            <small class="form-text text-muted">@lang('student::text.biometric_id_help')</small>
        </div>
    </div>
</div>

<div class="row">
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

            <input type="text"
                   name="date_of_birth"
                   id="date_of_birth"
                   class="form-control flatpickr"
                   autocomplete="off"
                   placeholder="@lang('student::text.date_of_birth')"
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

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="preferred_language" class="form-label">@lang('student::text.preferred_language')</label>

            <select name="preferred_language" id="preferred_language" class="form-select select2">
                <option value="">-- Select --</option>
                @foreach (\Modules\Language\Models\Language::options() as $code => $label)
                    <option value="{{ $code }}" {{ old('preferred_language', $data->preferred_language ?? '') === $code ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

{{-- ── Row 4: Password (create only — admin may set one manually) ──
     Hidden on edit; password changes there go through password reset. --}}
@empty($data)
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="password" class="form-label">@lang('student::text.password')</label>

            <input type="password"
                   name="password"
                   id="password"
                   class="form-control"
                   autocomplete="new-password"
                   placeholder="@lang('student::text.password')">
            <small class="form-text text-muted">
                @lang('student::text.password_help_create')
            </small>
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="password_confirmation" class="form-label">@lang('student::text.password_confirmation')</label>

            <input type="password"
                   name="password_confirmation"
                   id="password_confirmation"
                   class="form-control"
                   autocomplete="new-password"
                   placeholder="@lang('student::text.password_confirmation')">
        </div>
    </div>
</div>
@endempty

{{-- ── Row 5: Address ─────────────────────────────────────────── --}}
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

@if ($wizard)</div><div class="wizard-step d-none" data-step="2">@endif

{{-- ── Education details ───────────────────────────────────────── --}}
<hr class="my-3">
<h6 class="mb-3">@lang('student::text.education_details')</h6>

{{-- Section 1: Before Higher Qualification (schooling — 10th / 12th) --}}
<p class="text-muted text-uppercase fs-12 fw-semibold mb-2">@lang('student::text.before_higher_qualification')</p>
<div class="row">
    <div class="col-12 col-sm-3 mb-3">
        <div class="form-group">
            <label for="school_qualification" class="form-label">@lang('student::text.school_qualification')</label>

            @php $selectedSchoolQualification = old('school_qualification', $data->school_qualification ?? ''); @endphp
            <select name="school_qualification" id="school_qualification" class="form-select select2">
                <option value="">-- Select --</option>
                @foreach (['10th', '12th'] as $sq)
                    <option value="{{ $sq }}" {{ $selectedSchoolQualification === $sq ? 'selected' : '' }}>{{ $sq }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-12 col-sm-3 mb-3">
        <div class="form-group">
            <label for="school_board" class="form-label">@lang('student::text.school_board')</label>

            <input type="text"
                   name="school_board"
                   id="school_board"
                   class="form-control"
                   placeholder="@lang('student::text.school_board')"
                   value="{{ old('school_board', $data->school_board ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-3 mb-3">
        <div class="form-group">
            <label for="school_year_of_passing" class="form-label">@lang('student::text.school_year_of_passing')</label>

            <input type="number"
                   name="school_year_of_passing"
                   id="school_year_of_passing"
                   class="form-control"
                   min="1950"
                   max="{{ date('Y') + 5 }}"
                   placeholder="@lang('student::text.school_year_of_passing')"
                   value="{{ old('school_year_of_passing', $data->school_year_of_passing ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-3 mb-3">
        <div class="form-group">
            <label for="school_grade" class="form-label">@lang('student::text.school_grade')</label>

            <input type="text"
                   name="school_grade"
                   id="school_grade"
                   class="form-control"
                   maxlength="50"
                   placeholder="@lang('student::text.school_grade')"
                   value="{{ old('school_grade', $data->school_grade ?? '') }}">
        </div>
    </div>
</div>

{{-- Section 2: Higher Qualification --}}
<p class="text-muted text-uppercase fs-12 fw-semibold mb-2 mt-2">@lang('student::text.higher_qualification')</p>
{{-- Row 6: Qualification / Specialization / Year of Passing --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="qualification" class="form-label">@lang('student::text.qualification')</label>

            @php $selectedQualification = old('qualification', $data->qualification ?? ''); @endphp
            <select name="qualification" id="qualification" class="form-select select2">
                <option value="">-- Select --</option>
                @foreach (['ITI', 'Diploma', 'Graduate', 'Post Graduate', 'Doctorate', 'Other'] as $q)
                    <option value="{{ $q }}" {{ $selectedQualification === $q ? 'selected' : '' }}>{{ $q }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="specialization" class="form-label">@lang('student::text.specialization')</label>

            <input type="text"
                   name="specialization"
                   id="specialization"
                   class="form-control"
                   placeholder="@lang('student::text.specialization')"
                   value="{{ old('specialization', $data->specialization ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="year_of_passing" class="form-label">@lang('student::text.year_of_passing')</label>

            <input type="number"
                   name="year_of_passing"
                   id="year_of_passing"
                   class="form-control"
                   min="1950"
                   max="{{ date('Y') + 5 }}"
                   placeholder="@lang('student::text.year_of_passing')"
                   value="{{ old('year_of_passing', $data->year_of_passing ?? '') }}">
        </div>
    </div>
</div>

{{-- Row 7: Institution / Board or University / Grade --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="institution" class="form-label">@lang('student::text.institution')</label>

            <input type="text"
                   name="institution"
                   id="institution"
                   class="form-control"
                   placeholder="@lang('student::text.institution')"
                   value="{{ old('institution', $data->institution ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="board_university" class="form-label">@lang('student::text.board_university')</label>

            <input type="text"
                   name="board_university"
                   id="board_university"
                   class="form-control"
                   placeholder="@lang('student::text.board_university')"
                   value="{{ old('board_university', $data->board_university ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="grade" class="form-label">@lang('student::text.grade')</label>

            <input type="text"
                   name="grade"
                   id="grade"
                   class="form-control"
                   maxlength="50"
                   placeholder="@lang('student::text.grade')"
                   value="{{ old('grade', $data->grade ?? '') }}">
        </div>
    </div>
</div>

@php
    // Works whether $data is a saved student, a new model, or empty (create).
    $profile  = !empty($data) ? $data->profile : null;
    $docGroups = !empty($data) ? $data->documents->groupBy('type') : collect();
    $docFor   = fn ($type) => optional($docGroups->get($type))->first();
    $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
@endphp

@if ($wizard)</div><div class="wizard-step d-none" data-step="3">@endif

{{-- ── Identity & Verification ─────────────────────────────────── --}}
<hr class="my-3">
<h6 class="mb-3">@lang('student::text.identity_verification')</h6>
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="aadhaar_number" class="form-label">@lang('student::text.aadhaar_number')</label>
            <input type="text"
                   name="aadhaar_number"
                   id="aadhaar_number"
                   class="form-control"
                   maxlength="14"
                   placeholder="XXXX XXXX XXXX"
                   value="{{ old('aadhaar_number', $profile->aadhaar_number ?? '') }}">
            <small class="form-text text-muted">@lang('student::text.aadhaar_help')</small>
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="pan_number" class="form-label">@lang('student::text.pan_number')</label>
            <input type="text"
                   name="pan_number"
                   id="pan_number"
                   class="form-control text-uppercase"
                   maxlength="10"
                   placeholder="ABCDE1234F"
                   value="{{ old('pan_number', $profile->pan_number ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <x-backend.students.document-input type="aadhaar_pan" :document="$docFor('aadhaar_pan')" />
    </div>
</div>

{{-- ── Communication Details ───────────────────────────────────── --}}
<hr class="my-3">
<h6 class="mb-3">@lang('student::text.communication_details')</h6>
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="alternate_mobile" class="form-label">@lang('student::text.alternate_mobile')</label>
            <input type="text"
                   name="alternate_mobile"
                   id="alternate_mobile"
                   class="form-control"
                   maxlength="20"
                   placeholder="@lang('student::text.alternate_mobile')"
                   value="{{ old('alternate_mobile', $profile->alternate_mobile ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="personal_email" class="form-label">@lang('student::text.personal_email')</label>
            <input type="email"
                   name="personal_email"
                   id="personal_email"
                   class="form-control"
                   placeholder="@lang('student::text.personal_email')"
                   value="{{ old('personal_email', $profile->personal_email ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-6 mb-3">
        <div class="form-group">
            <label for="permanent_address" class="form-label">@lang('student::text.permanent_address')</label>
            <textarea name="permanent_address" id="permanent_address" rows="2" class="form-control"
                      placeholder="@lang('student::text.permanent_address')">{{ old('permanent_address', $profile->permanent_address ?? '') }}</textarea>
        </div>
    </div>

    <div class="col-12 col-sm-6 mb-3">
        <div class="form-group">
            <label for="correspondence_address" class="form-label">@lang('student::text.correspondence_address')</label>
            <textarea name="correspondence_address" id="correspondence_address" rows="2" class="form-control"
                      placeholder="@lang('student::text.correspondence_address')">{{ old('correspondence_address', $profile->correspondence_address ?? '') }}</textarea>
        </div>
    </div>
</div>

@if ($wizard)</div><div class="wizard-step d-none" data-step="4">@endif

{{-- ── Medical Information (if applicable) ─────────────────────── --}}
<hr class="my-3">
<h6 class="mb-3">@lang('student::text.medical_information')</h6>
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="blood_group" class="form-label">@lang('student::text.blood_group')</label>
            @php $selectedBloodGroup = old('blood_group', $profile->blood_group ?? ''); @endphp
            <select name="blood_group" id="blood_group" class="form-select select2">
                <option value="">-- Select --</option>
                @foreach ($bloodGroups as $bg)
                    <option value="{{ $bg }}" {{ $selectedBloodGroup === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-12 col-sm-8 mb-3">
        <div class="form-group">
            <label for="allergies" class="form-label">@lang('student::text.allergies')</label>
            <input type="text"
                   name="allergies"
                   id="allergies"
                   class="form-control"
                   maxlength="255"
                   placeholder="@lang('student::text.allergies')"
                   value="{{ old('allergies', $profile->allergies ?? '') }}">
        </div>
    </div>

    <div class="col-12 mb-3">
        <div class="form-group">
            <label for="medical_notes" class="form-label">@lang('student::text.medical_notes')</label>
            <textarea name="medical_notes" id="medical_notes" rows="2" class="form-control"
                      placeholder="@lang('student::text.medical_notes')">{{ old('medical_notes', $profile->medical_notes ?? '') }}</textarea>
        </div>
    </div>
</div>

{{-- ── Documents ───────────────────────────────────────────────── --}}
<hr class="my-3">
<h6 class="mb-1">@lang('student::text.documents')</h6>
<p class="text-muted fs-12 mb-3">@lang('student::text.documents_help')</p>
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <x-backend.students.document-input type="tenth_marksheet" :document="$docFor('tenth_marksheet')" />
    </div>
    <div class="col-12 col-sm-4 mb-3">
        <x-backend.students.document-input type="twelfth_marksheet" :document="$docFor('twelfth_marksheet')" />
    </div>
    <div class="col-12 col-sm-4 mb-3">
        <x-backend.students.document-input type="graduation_certificate" :document="$docFor('graduation_certificate')" />
    </div>
    <div class="col-12 col-sm-4 mb-3">
        <x-backend.students.document-input type="id_proof" :document="$docFor('id_proof')" />
    </div>
    <div class="col-12 col-sm-4 mb-3">
        <x-backend.students.document-input type="photo" :document="$docFor('photo')" />
    </div>

    <div class="col-12 col-sm-8 mb-3">
        <div class="form-group">
            <label for="documents_other" class="form-label">@lang('student::text.doc_other')</label>
            <input type="file" name="documents_other[]" id="documents_other" class="form-control has-preview" multiple
                   accept=".pdf,image/*">
            @php $others = $docGroups->get('other', collect()); @endphp
            @if ($others->isNotEmpty())
                <div class="mt-2 d-flex flex-wrap gap-2">
                    @foreach ($others as $doc)
                        <a href="{{ $doc->url }}" target="_blank" class="badge bg-light text-dark border">
                            <i class="ti ti-file me-1"></i>{{ $doc->original_name ?? basename($doc->file_path) }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

@if ($wizard)</div>@endif

@empty($data)
    {{-- ── Course enrolments (create only) ─────────────────────────────
         Selected courses become course_enrollments rows for the new student.
         On edit, enrolments are managed from the student show page. --}}
    <div class="row">
        <div class="col-12 mb-3">
            <div class="form-group">
                <label for="courses" class="form-label">@lang('student::text.courses')</label>
                {!! field_required('required') !!}

                {{-- Options are fetched on demand via AJAX (select2-ajax). --}}
                <select name="courses[]" id="courses" class="form-select select2-ajax" multiple required
                        style="width:100%;" data-placeholder="@lang('student::text.courses')">
                </select>
                <small class="form-text text-muted">@lang('student::text.courses_help')</small>
            </div>
        </div>
    </div>
@endempty

<x-library.select2 />
<x-library.flatpickr />
<x-library.file-preview />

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

            // #courses only exists on the create form (enrolments are managed
            // elsewhere on edit); guard so this is a no-op when it's absent.
            if (document.getElementById('courses')) {
                ajaxSelect2('#courses', '{{ route('backend.students.courses') }}', '@lang('student::text.courses')');
            }
        });
    </script>
@endpush