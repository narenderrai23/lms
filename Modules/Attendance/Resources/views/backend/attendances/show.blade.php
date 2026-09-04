@extends('backend.layouts.app')

@section('title') @lang('attendance::text.day_detail') @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs>
    <x-backend.breadcrumb-item icon="ti ti-fingerprint" route="{{ route('backend.attendances.index') }}">@lang('attendance::text.title')</x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item type="active">@lang('attendance::text.day_detail')</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <div class="card-body">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="card-title mb-1">
                    {{ $attendance->student?->name ?? '—' }}
                    @if ($attendance->student?->enrollment_number)
                        <span class="text-muted fs-6">({{ $attendance->student->enrollment_number }})</span>
                    @endif
                </h4>
                <div class="text-muted">{{ $attendance->date->format('l, j F Y') }} {!! $attendance->status_label !!}
                    @if ($attendance->source === 'manual')
                        <span class="badge bg-info">@lang('attendance::text.manual')</span>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('backend.attendances.edit', $attendance->id) }}" class="btn btn-outline-secondary">
                    <i class="ti ti-pencil"></i> @lang('attendance::text.override')
                </a>
                <form action="{{ route('backend.attendances.recalculate', $attendance->id) }}" method="POST"
                      onsubmit="return confirm('@lang('attendance::text.recalculate_confirm')');">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="ti ti-refresh"></i> @lang('attendance::text.recalculate')
                    </button>
                </form>
            </div>
        </div>

        <div class="row mt-4 g-3">
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fw-bold fs-5">{{ $attendance->check_in?->format('h:i:s A') ?? '—' }}</div>
                    <div class="text-muted small">@lang('attendance::text.check_in')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fw-bold fs-5">{{ $attendance->check_out?->format('h:i:s A') ?? '—' }}</div>
                    <div class="text-muted small">@lang('attendance::text.check_out')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fw-bold fs-5">{{ $attendance->worked_label }}</div>
                    <div class="text-muted small">@lang('attendance::text.worked')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fw-bold fs-5">{{ intdiv((int) config('attendance.full_day_minutes'), 60) }}h</div>
                    <div class="text-muted small">@lang('attendance::text.full_day_requirement')</div>
                </div>
            </div>
        </div>

        @if ($attendance->remarks)
            <div class="alert alert-secondary mt-3 mb-0">
                <strong>@lang('attendance::text.remarks'):</strong> {{ $attendance->remarks }}
            </div>
        @endif

        <h5 class="mt-4">@lang('attendance::text.punch_log')</h5>
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>#</th>
                    <th>@lang('attendance::text.punched_at')</th>
                    <th>@lang('attendance::text.direction')</th>
                    <th>@lang('attendance::text.device')</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($punches as $punch)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $punch->punched_at->format('h:i:s A') }}</td>
                        <td>{{ $punch->direction ? strtoupper($punch->direction) : '—' }}</td>
                        <td>{{ $punch->device_id ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">@lang('attendance::text.no_punches')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    </div>
</div>
@endsection
