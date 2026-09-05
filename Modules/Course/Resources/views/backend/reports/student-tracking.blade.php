@extends('backend.layouts.app')

@section('title', __('Student Tracking Report'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Student Tracking Report')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-user-search">{{ __('Student Tracking') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
@php
    $activityTones = ['active' => 'success', 'idle' => 'warning', 'never' => 'secondary'];
@endphp

<div class="card">
    <x-backend.section-header :title="__('Student Tracking Report')" icon="ti ti-user-search" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __('One row per student rather than per enrollment — engagement across every course they hold, and how long since they last watched anything. A student counts as idle once :days days pass with no watch activity.', ['days' => $idleDays]) }}
        </p>

        {{-- Filters --}}
        <form method="GET" action="{{ route('backend.reports.student-tracking') }}" class="row g-2 mb-3">
            <div class="col-sm-6 col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control"
                           placeholder="{{ __('Name, enrollment no. or email') }}…">
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <select name="course" class="form-select">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected($filters['course'] === $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <select name="center" class="form-select">
                    <option value="">{{ __('All centers') }}</option>
                    @foreach ($centers as $center)
                        <option value="{{ $center->id }}" @selected($filters['center'] === $center->id)>{{ $center->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <select name="activity" class="form-select">
                    <option value="">{{ __('Any activity') }}</option>
                    @foreach ($activityStates as $code => $label)
                        <option value="{{ $code }}" @selected($filters['activity'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                <a href="{{ route('backend.reports.student-tracking') }}" class="btn btn-white">@lang('course::text.reset')</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('backend.reports.student-tracking.export', request()->query()) }}"
                   class="btn btn-outline-success d-inline-flex align-items-center gap-1">
                    <i class="ti ti-file-spreadsheet"></i>{{ __('Export') }}
                </a>
            </div>
        </form>

        @if ($filters['activity'] !== null)
            {{-- Activity is derived from watch data, so it narrows each page after
                 it is fetched. Saying so beats a page that looks short for no reason. --}}
            <div class="alert alert-light border py-2 fs-12">
                <i class="ti ti-filter"></i>
                {{ __('Filtering by activity is applied per page, so a page may show fewer than 25 rows. The export applies it across every row.') }}
            </div>
        @endif

        @if ($students->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('No students match these filters.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th>@lang('course::text.center')</th>
                            <th class="text-center">{{ __('Courses') }}</th>
                            <th style="min-width: 150px;">{{ __('Lesson progress') }}</th>
                            <th class="text-center">{{ __('Modules') }}</th>
                            <th class="text-center">{{ __('Videos') }}</th>
                            <th class="text-center">{{ __('Watch time') }}</th>
                            <th class="text-center">{{ __('Assessments') }}</th>
                            <th class="text-center">{{ __('Last activity') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $student->name }}</div>
                                    <div class="fs-10 text-muted">{{ $student->enrollment_number ?: '—' }}</div>
                                </td>
                                <td class="text-muted fs-12">{{ $student->center?->name ?? '—' }}</td>
                                <td class="text-center">{{ $student->courses_count }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-fill" style="height: 6px;">
                                            <div class="progress-bar" role="progressbar"
                                                 style="width: {{ $student->avg_progress }}%;"
                                                 aria-valuenow="{{ $student->avg_progress }}"
                                                 aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <span class="fs-12 text-muted">{{ $student->avg_progress }}%</span>
                                    </div>
                                </td>
                                <td class="text-center fs-12">
                                    {{ $student->modules_complete }} / {{ $student->modules_total }}
                                </td>
                                <td class="text-center fs-12">
                                    {{ $student->videos_watched }} / {{ $student->videos_total }}
                                </td>
                                <td class="text-center fs-12">
                                    {{ \Modules\Course\Models\ContentView::secondsForHumans($student->watch_seconds) }}
                                </td>
                                <td class="text-center fs-12">
                                    @if ($student->attempts > 0)
                                        {{ $student->attempts_passed }} / {{ $student->attempts }}
                                        <div class="fs-10 text-muted">{{ __('passed') }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $activityTones[$student->activity_state] ?? 'secondary' }}">
                                        {{ $activityStates[$student->activity_state] ?? '' }}
                                    </span>
                                    @if ($student->last_activity)
                                        <div class="fs-10 text-muted">{{ $student->last_activity->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('backend.students.show', $student->id) }}"
                                       class="btn btn-sm btn-white" title="{{ __('Open student') }}">
                                        <i class="ti ti-external-link"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $students->links() }}</div>
        @endif
    </div>
</div>
@endsection
