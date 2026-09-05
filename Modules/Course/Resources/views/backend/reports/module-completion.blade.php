@extends('backend.layouts.app')

@section('title', __('Module Completion Report'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Module Completion Report')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-checklist">{{ __('Module Completion') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
@php
    // Matrix cell rendering, shared by every module column.
    $cell = [
        'complete' => ['icon' => 'ti ti-circle-check', 'class' => 'text-success', 'title' => __('Complete')],
        'awaiting' => ['icon' => 'ti ti-clock', 'class' => 'text-warning', 'title' => __('Awaiting trainer approval')],
        'none' => ['icon' => 'ti ti-minus', 'class' => 'text-muted opacity-50', 'title' => __('Not complete')],
    ];
@endphp

<div class="card">
    <x-backend.section-header :title="__('Module Completion Report')" icon="ti ti-checklist" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __('Which modules staff have actually signed off for each student — the figure certificate eligibility is decided on. The Course Completion report covers the other half: what students have watched.') }}
        </p>

        {{-- Filters --}}
        <form method="GET" action="{{ route('backend.reports.module-completion') }}" class="row g-2 mb-3">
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
                <select name="state" class="form-select">
                    <option value="">{{ __('Any completion') }}</option>
                    <option value="none" @selected($filters['state'] === 'none')>{{ __('Nothing complete') }}</option>
                    <option value="partial" @selected($filters['state'] === 'partial')>{{ __('Partly complete') }}</option>
                    <option value="complete" @selected($filters['state'] === 'complete')>{{ __('Fully complete') }}</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                <a href="{{ route('backend.reports.module-completion') }}" class="btn btn-white">@lang('course::text.reset')</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('backend.reports.module-completion.export', request()->query()) }}"
                   class="btn btn-outline-success d-inline-flex align-items-center gap-1">
                    <i class="ti ti-file-spreadsheet"></i>{{ __('Export') }}
                </a>
            </div>
        </form>

        @if ($modules->isEmpty())
            <div class="alert alert-light border py-2 fs-12">
                <i class="ti ti-info-circle"></i>
                {{ __('Pick a single course to see the per-module matrix — modules differ between courses, so there is no shared set of columns to show.') }}
            </div>
        @endif

        @if ($filters['state'] !== null)
            <div class="alert alert-light border py-2 fs-12">
                <i class="ti ti-filter"></i>
                {{ __('Filtering by completion is applied per page, so a page may show fewer than 25 rows. The export applies it across every row.') }}
            </div>
        @endif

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
                            @if ($modules->isEmpty())
                                <th>@lang('course::text.course')</th>
                            @endif
                            <th style="min-width: 150px;">{{ __('Progress') }}</th>
                            <th class="text-center">{{ __('Modules') }}</th>
                            @foreach ($modules as $module)
                                <th class="text-center fs-10" style="min-width: 44px;"
                                    title="{{ $module->title }}">
                                    {{ $module->position }}
                                    @if ($module->requires_trainer_approval)
                                        <i class="ti ti-user-check text-muted"
                                           title="{{ __('Needs trainer approval') }}"></i>
                                    @endif
                                </th>
                            @endforeach
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enrollments as $e)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $e->student?->name ?? '—' }}</div>
                                    <div class="fs-10 text-muted">{{ $e->student?->enrollment_number ?: '—' }}</div>
                                </td>
                                <td class="text-muted fs-12">{{ $e->student?->center?->name ?? '—' }}</td>
                                @if ($modules->isEmpty())
                                    <td>{{ $e->course?->title ?? '—' }}</td>
                                @endif
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-fill" style="height: 6px;">
                                            <div class="progress-bar bg-success" role="progressbar"
                                                 style="width: {{ $e->module_percent }}%;"
                                                 aria-valuenow="{{ $e->module_percent }}"
                                                 aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <span class="fs-12 text-muted">{{ $e->module_percent }}%</span>
                                    </div>
                                </td>
                                <td class="text-center fs-12">
                                    {{ $e->modules_complete }} / {{ $e->modules_total }}
                                    @if ($e->modules_awaiting > 0)
                                        <div class="fs-10 text-warning">
                                            {{ __(':n awaiting', ['n' => $e->modules_awaiting]) }}
                                        </div>
                                    @endif
                                </td>
                                @foreach ($modules as $module)
                                    @php($state = $cell[$e->module_states[$module->id] ?? 'none'])
                                    <td class="text-center">
                                        <i class="{{ $state['icon'] }} {{ $state['class'] }}"
                                           title="{{ $module->title }} — {{ $state['title'] }}"></i>
                                    </td>
                                @endforeach
                                <td class="text-center fs-12">{{ $statuses[$e->status] ?? __('Unknown') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('backend.enrollments.show', $e->id) }}"
                                       class="btn btn-sm btn-white" title="{{ __('Open enrollment') }}">
                                        <i class="ti ti-external-link"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $enrollments->links() }}</div>
        @endif
    </div>
</div>
@endsection
