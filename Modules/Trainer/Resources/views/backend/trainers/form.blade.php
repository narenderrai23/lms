{{-- ── Profile image ──────────────────────────────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="avatar" class="form-label">{{ __('Profile Image') }}</label>
            <input type="file" name="avatar" id="avatar" class="form-control" accept="image/*">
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
            <label for="name" class="form-label">@lang('trainer::text.name')</label>
            {!! field_required('required') !!}

            <input type="text"
                   name="name"
                   id="name"
                   class="form-control"
                   placeholder="@lang('trainer::text.name')"
                   required
                   value="{{ old('name', $data->name ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="email" class="form-label">@lang('trainer::text.email')</label>
            {!! field_required('required') !!}

            <input type="email"
                   name="email"
                   id="email"
                   class="form-control"
                   placeholder="@lang('trainer::text.email')"
                   required
                   value="{{ old('email', $data->email ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="status" class="form-label">@lang('trainer::text.status')</label>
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

{{-- ── Centers (a trainer can belong to many) ─────────────────── --}}
@php
    $centers = \Modules\Center\Models\Center::where('status', 1)->orderBy('name')->get(['id', 'name', 'code']);

    // Eager-load explicitly so this is safe under strict (no-lazy-loading) mode.
    if (!empty($data)) {
        $data->loadMissing(['centers', 'roles']);
    }
    $selectedCenterIds = collect(old('centers', !empty($data) ? $data->centers->pluck('id')->all() : []))
        ->map(fn ($id) => (string) $id)->all();
@endphp
<div class="row">
    <div class="col-12 mb-3">
        <div class="form-group">
            <label for="centers" class="form-label">@lang('trainer::text.centers')</label>

            <select name="centers[]" id="centers" class="form-select select2" multiple
                    data-placeholder="@lang('trainer::text.select_centers')" style="width:100%;">
                @foreach ($centers as $center)
                    <option value="{{ $center->id }}" {{ in_array((string) $center->id, $selectedCenterIds, true) ? 'selected' : '' }}>
                        {{ $center->name }}@if($center->code) ({{ $center->code }})@endif
                    </option>
                @endforeach
            </select>
            <small class="form-text text-muted">@lang('trainer::text.centers_help')</small>
        </div>
    </div>
</div>

{{-- ── Portal roles ───────────────────────────────────────────── --}}
@include('backend.includes.panel_roles_field', [
    'guard'    => 'trainer',
    'selected' => old('roles', !empty($data) ? $data->roles->pluck('name')->all() : ['trainer']),
    'help'     => __('What this trainer can do in the trainer portal. Defaults to Trainer.'),
])

{{-- ── Row 2: Mobile / Gender / Date of Birth ─────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="mobile" class="form-label">@lang('trainer::text.mobile')</label>

            <input type="text"
                   name="mobile"
                   id="mobile"
                   class="form-control"
                   maxlength="20"
                   placeholder="@lang('trainer::text.mobile')"
                   value="{{ old('mobile', $data->mobile ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="gender" class="form-label">@lang('trainer::text.gender')</label>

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
            <label for="date_of_birth" class="form-label">@lang('trainer::text.date_of_birth')</label>

            <input type="date"
                   name="date_of_birth"
                   id="date_of_birth"
                   class="form-control"
                   value="{{ old('date_of_birth', isset($data->date_of_birth) ? $data->date_of_birth?->format('Y-m-d') : '') }}">
        </div>
    </div>
</div>

{{-- ── Row 3: Specialization / Qualification / Experience ─────── --}}
<div class="row">
    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="specialization" class="form-label">@lang('trainer::text.specialization')</label>

            <input type="text"
                   name="specialization"
                   id="specialization"
                   class="form-control"
                   placeholder="@lang('trainer::text.specialization')"
                   value="{{ old('specialization', $data->specialization ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="qualification" class="form-label">@lang('trainer::text.qualification')</label>

            <input type="text"
                   name="qualification"
                   id="qualification"
                   class="form-control"
                   placeholder="@lang('trainer::text.qualification')"
                   value="{{ old('qualification', $data->qualification ?? '') }}">
        </div>
    </div>

    <div class="col-12 col-sm-4 mb-3">
        <div class="form-group">
            <label for="experience_years" class="form-label">@lang('trainer::text.experience_years')</label>

            <input type="number"
                   name="experience_years"
                   id="experience_years"
                   class="form-control"
                   min="0"
                   max="80"
                   placeholder="0"
                   value="{{ old('experience_years', $data->experience_years ?? '') }}">
        </div>
    </div>
</div>

{{-- ── Row 4: Address / Bio ───────────────────────────────────── --}}
<div class="row">
    <div class="col-12 col-sm-6 mb-3">
        <div class="form-group">
            <label for="address" class="form-label">@lang('trainer::text.address')</label>

            <textarea name="address"
                      id="address"
                      rows="3"
                      class="form-control"
                      placeholder="@lang('trainer::text.address')">{{ old('address', $data->address ?? '') }}</textarea>
        </div>
    </div>

    <div class="col-12 col-sm-6 mb-3">
        <div class="form-group">
            <label for="bio" class="form-label">@lang('trainer::text.bio')</label>

            <textarea name="bio"
                      id="bio"
                      rows="3"
                      class="form-control"
                      placeholder="@lang('trainer::text.bio')">{{ old('bio', $data->bio ?? '') }}</textarea>
        </div>
    </div>
</div>

@empty($data)
    <div class="alert alert-info">
        <i class="ti ti-info-circle"></i>
        A random password is generated automatically. The trainer should use the password-reset flow to set their own.
    </div>
@endempty

<x-library.select2 />

{{-- ── "Select all" entry for the Centers dropdown ─────────────── --}}
@push('after-scripts')
    <script>
        // Puts a bulk toggle at the top of the #centers list: "Select all centers"
        // until everything is picked, then "Clear all centers".
        //
        // Injected from JS rather than rendered in the markup so the sentinel value
        // can never reach centers()->sync() if scripts fail to load. Each relabel
        // swaps in a fresh <option> because select2 caches an option's data against
        // its data-select2-id, so editing .text() in place would not re-render.
        $(function () {
            var $centers = $('#centers');

            if (!$centers.length || !$centers.data('select2')) {
                return;
            }

            var SENTINEL = '__all__';
            var LABEL_SELECT = @json(__('trainer::text.select_all_centers'));
            var LABEL_CLEAR = @json(__('trainer::text.clear_all_centers'));

            var $toggle = $('<option>', { value: SENTINEL, text: LABEL_SELECT }).prependTo($centers);

            /** Every real center id, sentinel excluded. */
            function centerIds() {
                return $centers.find('option').map(function () {
                    return this.value;
                }).get().filter(function (id) {
                    return id !== SENTINEL;
                });
            }

            /** Currently picked center ids, sentinel excluded. */
            function pickedIds() {
                return ($centers.val() || []).filter(function (id) {
                    return id !== SENTINEL;
                });
            }

            function allPicked() {
                var ids = centerIds();

                return ids.length > 0 && pickedIds().length === ids.length;
            }

            function refreshToggle() {
                var label = allPicked() ? LABEL_CLEAR : LABEL_SELECT;

                if ($toggle.text() === label) {
                    return;
                }

                $toggle = $('<option>', { value: SENTINEL, text: label }).replaceAll($toggle);
            }

            $centers.on('select2:select', function (e) {
                if (e.params.data.id !== SENTINEL) {
                    return;
                }

                // Assigning the whole value deselects the sentinel along the way.
                $centers.val(allPicked() ? [] : centerIds()).trigger('change');
                $centers.select2('close');
            });

            $centers.on('change', refreshToggle);

            // Safety net: the sentinel is never a valid center id, so keep it out
            // of the payload even if a handler above did not run.
            $centers.closest('form').on('submit', function () {
                $toggle.prop('selected', false);
            });
        });
    </script>
@endpush
