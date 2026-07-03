@extends('backend.layouts.app')

@section('title', __('Monitor Students'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Monitor Students')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-route">{{ __('Student Journey') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Student Journey')" icon="ti ti-route" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __('Track every student\'s module-by-module progress, assessments and attendance across all centers.') }}
        </p>

        {{-- Search by student name / enrollment number / course title. --}}
        <form method="GET" action="{{ route('backend.journey.index') }}" class="row g-2 mb-3">
            <div class="col-sm-6 col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="q" value="{{ $q }}" class="form-control"
                           placeholder="{{ __('Search student or course') }}…">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                @if ($q !== '')
                    <a href="{{ route('backend.journey.index') }}" class="btn btn-white">@lang('course::text.reset')</a>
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
                            <th style="min-width: 180px;">{{ __('Progress') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enrollments as $e)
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
                                    <small class="text-muted">{{ $e->modules_total }} {{ __('modules') }}</small>
                                </td>
                                <td class="text-center">{!! $e->status_label !!}</td>
                                <td class="text-end">
                                    <a href="{{ route('backend.journey.show', $e->id) }}"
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
