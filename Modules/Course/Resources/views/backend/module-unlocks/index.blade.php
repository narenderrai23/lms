@extends('backend.layouts.app')

@section('title', __('course::text.module_unlocks'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.module_unlocks')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-lock-open">{{ __('course::text.module_unlocks') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.module_unlocks')" icon="ti ti-lock-open" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i> {{ __('course::text.module_unlocks_admin_help') }}
        </p>

        {{-- Free-text search plus exact Student / Course / Center filters. --}}
        @php $filtered = $q !== '' || $studentId || $courseId || $centerId; @endphp
        <form method="GET" action="{{ route('backend.module-unlocks.index') }}" class="row g-2 mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="q" value="{{ $q }}" class="form-control"
                           placeholder="{{ __('course::text.search_enrollments') }}">
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <select name="student" class="form-select" onchange="this.form.submit()">
                    <option value="">{{ __('All students') }}</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected($studentId == $student->id)>
                            {{ $student->name }}@if ($student->enrollment_number) ({{ $student->enrollment_number }})@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <select name="course" class="form-select" onchange="this.form.submit()">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected($courseId == $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <select name="center" class="form-select" onchange="this.form.submit()">
                    <option value="">{{ __('All centers') }}</option>
                    @foreach ($centers as $center)
                        <option value="{{ $center->id }}" @selected($centerId == $center->id)>{{ $center->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                @if ($filtered)
                    <a href="{{ route('backend.module-unlocks.index') }}" class="btn btn-white">@lang('course::text.reset')</a>
                @endif
            </div>
        </form>

        @if ($enrollments->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('course::text.no_enrollments') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th>@lang('course::text.center')</th>
                            <th>@lang('course::text.course')</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enrollments as $enrollment)
                            <tr>
                                <td>
                                    <i class="ti ti-user me-1 text-muted"></i>{{ $enrollment->student?->name ?? '—' }}
                                    @if ($enrollment->student?->enrollment_number)
                                        <small class="text-muted">({{ $enrollment->student->enrollment_number }})</small>
                                    @endif
                                </td>
                                <td>{{ $enrollment->student?->center?->name ?? '—' }}</td>
                                <td>{{ $enrollment->course?->title ?? '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('backend.module-unlocks.show', $enrollment->id) }}"
                                       class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                        <i class="ti ti-adjustments"></i>@lang('course::text.manage_modules')
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $enrollments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
