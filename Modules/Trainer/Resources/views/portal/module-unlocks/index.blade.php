@extends('backend.layouts.app')

@section('title', __('course::text.module_unlocks'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.module_unlocks')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-lock-open">{{ __('course::text.module_unlocks') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.module_unlocks')" icon="ti ti-lock-open" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i> {{ __('course::text.module_unlocks_help') }}
        </p>

        @if ($enrollments->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('course::text.no_enrollments_center') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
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
                                <td>{{ $enrollment->course?->title ?? '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('trainer.module-unlocks.show', $enrollment->id) }}"
                                       class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                        <i class="ti ti-adjustments"></i>@lang('course::text.manage_modules')
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
