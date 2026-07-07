@extends('student::portal.layouts.app')

@section('title', __('My Profile'))

@section('content')

<x-portal.breadcrumb :items="[
    ['label' => __('Dashboard'), 'url' => route('student.dashboard')],
    ['label' => __('My Profile')],
]" />

<div class="lms-page-head animate-fade-up">
    <h1>{{ __('My Profile') }}</h1>
</div>

<form method="POST" action="{{ route('student.profile.update') }}" enctype="multipart/form-data"
      class="space-y-6 animate-fade-up" style="animation-delay:60ms">
    @csrf
    @method('PUT')

    {{-- ═══════════════ AVATAR + BASIC INFO ═══════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
            <i class="ti ti-user-circle text-brand-500 text-xl"></i>
            <h2 class="font-bold text-sm text-brand-500 uppercase tracking-wide">{{ __('Personal Information') }}</h2>
        </div>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">

            {{-- Avatar --}}
            {{-- @dd(asset($student->avatar)) --}}
            <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-5">
                <div class="relative group shrink-0">
                    <img id="avatar-preview"
                         src="{{ $student->avatar ? asset($student->avatar) : asset('img/default-avatar.jpg') }}"
                         alt="{{ $student->name }}"
                         class="w-20 h-20 rounded-2xl object-cover ring-2 ring-brand-100">

                    <label for="avatar-input"
                           class="absolute inset-0 flex items-center justify-center rounded-2xl
                                  bg-black/40 text-white opacity-0 group-hover:opacity-100
                                  cursor-pointer transition-opacity">
                        <i class="ti ti-camera text-xl"></i>
                    </label>
                </div>
                <div class="min-w-0">
                    <p class="font-semibold text-slate-800 truncate">{{ $student->name }}</p>
                    <p class="text-xs text-slate-500">{{ $student->enrollment_number }}</p>
                    <label for="avatar-input"
                           class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium
                                  text-brand-500 cursor-pointer hover:underline">
                        <i class="ti ti-upload text-sm"></i>{{ __('Change photo') }}
                    </label>
                    <input id="avatar-input" type="file" name="avatar" accept="image/*"
                           class="hidden"
                           onchange="document.getElementById('avatar-preview').src = URL.createObjectURL(this.files[0])">
                    @error('avatar')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Name --}}
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Full Name') }} <span class="text-rose-400">*</span></label>
                <input type="text" name="name" value="{{ old('name', $student->name) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400
                              @error('name') border-rose-400 @enderror">
                @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Mobile --}}
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Mobile') }}</label>
                <input type="tel" name="mobile" value="{{ old('mobile', $student->mobile) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400
                              @error('mobile') border-rose-400 @enderror">
                @error('mobile') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Gender --}}
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Gender') }}</label>
                <select name="gender"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                               focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                    <option value="">— {{ __('Select') }} —</option>
                    @foreach(['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')] as $val => $label)
                        <option value="{{ $val }}" @selected(old('gender', $student->gender) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('gender') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Date of birth --}}
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Date of Birth') }}</label>
                <input type="date" name="date_of_birth"
                       value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                @error('date_of_birth') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Preferred language --}}
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Preferred Language') }}</label>
                <select name="preferred_language"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                               focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                    <option value="">— {{ __('Select') }} —</option>
                    @foreach(\Modules\Student\Models\Student::LANGUAGES as $code => $label)
                        <option value="{{ $code }}" @selected(old('preferred_language', $student->preferred_language) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('preferred_language') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Address --}}
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Address') }}</label>
                <textarea name="address" rows="2"
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                                 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400 resize-none">{{ old('address', $student->address) }}</textarea>
                @error('address') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- ═══════════════ EDUCATION ═══════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
            <i class="ti ti-school text-brand-500 text-xl"></i>
            <h2 class="font-bold text-sm text-brand-500 uppercase tracking-wide">{{ __('Education') }}</h2>
        </div>

        <div class="p-6 space-y-5">
            {{-- School --}}
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('School') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach([
                    ['school_qualification', __('Qualification')],
                    ['school_board',         __('Board')],
                    ['school_year_of_passing', __('Year of Passing')],
                    ['school_grade',         __('Grade / Marks')],
                ] as [$field, $label])
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">{{ $label }}</label>
                    <input type="{{ $field === 'school_year_of_passing' ? 'number' : 'text' }}"
                           name="{{ $field }}"
                           value="{{ old($field, $student->$field) }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                                  focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400
                                  @error($field) border-rose-400 @enderror">
                    @error($field) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                @endforeach
            </div>

            {{-- Higher education --}}
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest pt-2">{{ __('Higher Education') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach([
                    ['qualification',    __('Qualification')],
                    ['specialization',   __('Specialization')],
                    ['institution',      __('Institution')],
                    ['board_university', __('Board / University')],
                    ['year_of_passing',  __('Year of Passing')],
                    ['grade',            __('Grade / Marks')],
                ] as [$field, $label])
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">{{ $label }}</label>
                    <input type="{{ $field === 'year_of_passing' ? 'number' : 'text' }}"
                           name="{{ $field }}"
                           value="{{ old($field, $student->$field) }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                                  focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400
                                  @error($field) border-rose-400 @enderror">
                    @error($field) <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ═══════════════ EXTENDED PROFILE ═══════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
            <i class="ti ti-id-badge text-brand-500 text-xl"></i>
            <h2 class="font-bold text-sm text-brand-500 uppercase tracking-wide">{{ __('Additional Details') }}</h2>
        </div>

        @php $profile = $student->profile; @endphp

        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Alternate Mobile') }}</label>
                <input type="tel" name="alternate_mobile" value="{{ old('alternate_mobile', $profile?->alternate_mobile) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                @error('alternate_mobile') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Personal Email') }}</label>
                <input type="email" name="personal_email" value="{{ old('personal_email', $profile?->personal_email) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                @error('personal_email') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Blood Group') }}</label>
                <select name="blood_group"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                               focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                    <option value="">— {{ __('Select') }} —</option>
                    @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg)
                        <option value="{{ $bg }}" @selected(old('blood_group', $profile?->blood_group) === $bg)>{{ $bg }}</option>
                    @endforeach
                </select>
                @error('blood_group') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Permanent Address') }}</label>
                <textarea name="permanent_address" rows="2"
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                                 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400 resize-none">{{ old('permanent_address', $profile?->permanent_address) }}</textarea>
                @error('permanent_address') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Correspondence Address') }}</label>
                <textarea name="correspondence_address" rows="2"
                          class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                                 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400 resize-none">{{ old('correspondence_address', $profile?->correspondence_address) }}</textarea>
                @error('correspondence_address') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Allergies') }}</label>
                <input type="text" name="allergies" value="{{ old('allergies', $profile?->allergies) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                @error('allergies') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Medical Notes') }}</label>
                <input type="text" name="medical_notes" value="{{ old('medical_notes', $profile?->medical_notes) }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
                @error('medical_notes') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- ═══════════════ CHANGE PASSWORD ═══════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
            <i class="ti ti-lock text-brand-500 text-xl"></i>
            <h2 class="font-bold text-sm text-brand-500 uppercase tracking-wide">{{ __('Change Password') }}</h2>
        </div>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Current Password') }}</label>
                <input type="password" name="current_password" autocomplete="current-password"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400
                              @error('current_password') border-rose-400 @enderror">
                @error('current_password') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('New Password') }}</label>
                <input type="password" name="new_password" autocomplete="new-password"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400
                              @error('new_password') border-rose-400 @enderror">
                @error('new_password') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">{{ __('Confirm New Password') }}</label>
                <input type="password" name="new_password_confirmation" autocomplete="new-password"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm
                              focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400">
            </div>
        </div>
    </div>

    {{-- ═══════════════ SUBMIT ═══════════════ --}}
    <div class="flex items-center gap-3">
        <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-brand-grad text-white
                       font-semibold text-sm shadow-lg shadow-brand-500/25 hover:opacity-90 transition">
            <i class="ti ti-device-floppy text-base"></i>
            {{ __('Save Changes') }}
        </button>
        <a href="{{ route('student.dashboard') }}"
           class="text-sm text-slate-500 hover:text-brand-500 transition">{{ __('Cancel') }}</a>
    </div>

</form>

@endsection
