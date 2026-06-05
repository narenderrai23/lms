@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs :title="__($module_title)">
    <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item route='{{ route("backend.$module_name.index") }}' icon='{{ $module_icon }}'>
        {{ __($module_title) }}
    </x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item type="active">{{ __($module_action) }}</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header>
        <i class="{{ $module_icon }}"></i>
        {{ __('course::text.enroll_student') }}
        <small class="text-muted">{{ __($module_action) }}</small>

        <x-slot name="toolbar">
            <x-backend.buttons.return-back :small="true" />
        </x-slot>
    </x-backend.section-header>

    <div class="card-body">
        <form action="{{ route("backend.$module_name.store") }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label">@lang('course::text.student')</label>
                    {!! field_required('required') !!}
                    <select name="student_id" class="form-select" required>
                        <option value="">{{ __('course::text.select_student') }}</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}"
                                @selected(old('student_id', $selectedStudent) == $student->id)>
                                {{ $student->name }}
                                @if($student->enrollment_number) ({{ $student->enrollment_number }}) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('student_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">@lang('course::text.course')</label>
                    {!! field_required('required') !!}
                    <select name="course_id" class="form-select" required>
                        <option value="">{{ __('course::text.select_course') }}</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}"
                                @selected(old('course_id', $selectedCourse) == $course->id)>
                                {{ $course->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('course_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">@lang('course::text.started_at')</label>
                    <input type="date" name="started_at" class="form-control"
                           value="{{ old('started_at', now()->toDateString()) }}">
                    @error('started_at') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">@lang('course::text.expires_at')</label>
                    <input type="date" name="expires_at" class="form-control" value="{{ old('expires_at') }}">
                    @error('expires_at') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">@lang('course::text.status')</label>
                    {!! field_required('required') !!}
                    <select name="status" class="form-select" required>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', 1) == $value)>
                                {{ __('course::text.status_' . strtolower($label)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-device-floppy"></i> @lang('course::text.enroll_student')
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
