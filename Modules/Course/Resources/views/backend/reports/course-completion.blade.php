@extends('backend.layouts.app')

@section('title', __('Course Completion Report'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Course Completion Report')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-report-analytics">{{ __('Course Completion') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Course Completion Report')" icon="ti ti-report-analytics" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __('Per-student video-watch progress across every course — videos watched, unique % viewed and total time spent. A video counts as watched once 90% of its timeline has been viewed.') }}
        </p>

        {{-- Filters --}}
        <form method="GET" action="{{ route('backend.reports.course-completion') }}" class="row g-2 mb-3">
            <div class="col-sm-6 col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control"
                           placeholder="{{ __('Student or course') }}…">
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
                <select name="status" class="form-select">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $code => $label)
                        <option value="{{ $code }}" @selected($filters['status'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                <a href="{{ route('backend.reports.course-completion') }}" class="btn btn-white">@lang('course::text.reset')</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('backend.reports.course-completion.export', request()->query()) }}"
                   class="btn btn-outline-success d-inline-flex align-items-center gap-1">
                    <i class="ti ti-file-spreadsheet"></i>{{ __('Export') }}
                </a>
            </div>
        </form>

        @if ($enrollments->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('No enrollments match these filters.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th>@lang('course::text.center')</th>
                            <th>@lang('course::text.course')</th>
                            <th style="min-width: 160px;">{{ __('Progress') }}</th>
                            <th class="text-center">{{ __('Videos watched') }}</th>
                            <th class="text-center">{{ __('Watch time') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enrollments as $e)
                            @php($stats = $e->video_stats)
                            <tr>
                                <td>
                                    <i class="ti ti-user me-1 text-muted"></i>{{ $e->student?->name ?? '—' }}
                                    @if ($e->student?->enrollment_number)
                                        <small class="text-muted">({{ $e->student->enrollment_number }})</small>
                                    @endif
                                </td>
                                <td>{{ $e->student?->center?->name ?? '—' }}</td>
                                <td>{{ $e->course?->title ?? '—' }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-{{ $e->progress_percent >= 100 ? 'success' : 'primary' }}"
                                                 style="width: {{ $e->progress_percent }}%"></div>
                                        </div>
                                        <small class="text-muted" style="min-width: 34px;">{{ $e->progress_percent }}%</small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="fw-semibold">{{ $stats['completed'] }}</span>
                                    <span class="text-muted">/ {{ $stats['total'] }}</span>
                                    @if ($stats['total'] > 0)
                                        <small class="d-block text-muted">{{ $stats['percent'] }}% {{ __('viewed') }}</small>
                                    @endif
                                </td>
                                <td class="text-center">{{ \Modules\Course\Models\ContentView::secondsForHumans($stats['watchTime']) }}</td>
                                <td class="text-center">{!! $e->status_label !!}</td>
                                <td class="text-end">
                                    <a href="{{ route('backend.reports.course-completion.show', $e->id) }}"
                                       class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                        <i class="ti ti-eye"></i>{{ __('View') }}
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
