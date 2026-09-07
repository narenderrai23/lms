@extends('backend.layouts.app')

@section('title') @lang('attendance::text.trainer_title') @endsection

{{-- Trainer portal student attendance (trainer.attendance.index): the biometric
     day rows for the students at this trainer's centers. Read-only. --}}

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('attendance::text.trainer_title')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-fingerprint">@lang('attendance::text.trainer_title')</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('attendance::text.trainer_title')" icon="ti ti-fingerprint" />

    <div class="card-body">
        <p class="text-muted small">@lang('attendance::text.trainer_subtitle')</p>

        {{-- Summary for the filtered range --}}
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold text-success">{{ $summary[1] ?? 0 }}</div>
                    <div class="text-muted small">@lang('attendance::text.present')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold text-warning">{{ $summary[2] ?? 0 }}</div>
                    <div class="text-muted small">@lang('attendance::text.half_day')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold text-danger">{{ $summary[0] ?? 0 }}</div>
                    <div class="text-muted small">@lang('attendance::text.absent')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold">{{ ($summary[0] ?? 0) + ($summary[1] ?? 0) + ($summary[2] ?? 0) }}</div>
                    <div class="text-muted small">@lang('attendance::text.total_days')</div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('trainer.attendance.index') }}" class="row g-2 align-items-end mt-3">
            <div class="col-6 col-md-2">
                <label class="form-label" for="from">@lang('attendance::text.from')</label>
                <input type="date" name="from" id="from" class="form-control" value="{{ $from->toDateString() }}">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="to">@lang('attendance::text.to')</label>
                <input type="date" name="to" id="to" class="form-control" value="{{ $to->toDateString() }}">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="student">@lang('attendance::text.student')</label>
                <input type="text" name="student" id="student" class="form-control"
                       placeholder="@lang('attendance::text.student_search_placeholder')"
                       value="{{ request('student') }}">
            </div>
            @if ($centers->count() > 1)
                <div class="col-6 col-md-2">
                    <label class="form-label" for="center">@lang('attendance::text.center')</label>
                    <select name="center" id="center" class="form-select">
                        <option value="">@lang('attendance::text.all_centers')</option>
                        @foreach ($centers as $center)
                            <option value="{{ $center->id }}" @selected($filterCenter === $center->id)>{{ $center->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-6 col-md-2">
                <label class="form-label" for="status">@lang('attendance::text.status')</label>
                <select name="status" id="status" class="form-select">
                    <option value="">@lang('attendance::text.all_statuses')</option>
                    @foreach (\Modules\Attendance\Models\StudentAttendance::statuses() as $val => $label)
                        <option value="{{ $val }}" @selected(request('status') !== null && request('status') !== '' && (int) request('status') === $val)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-1">
                <button type="submit" class="btn btn-primary w-100" title="@lang('attendance::text.filter')"><i class="ti ti-filter"></i></button>
            </div>
            <div class="col-12">
                <a href="{{ route('trainer.attendance.index') }}" class="btn btn-sm btn-link px-0">@lang('attendance::text.reset')</a>
            </div>
        </form>

        {{-- Rows --}}
        <div class="table-responsive mt-2">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>@lang('attendance::text.date')</th>
                        <th>@lang('attendance::text.student')</th>
                        <th>@lang('attendance::text.check_in')</th>
                        <th>@lang('attendance::text.check_out')</th>
                        <th>@lang('attendance::text.worked')</th>
                        <th>@lang('attendance::text.status')</th>
                        <th class="text-end">@lang('attendance::text.action')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attendances as $row)
                        <tr>
                            <td>{{ $row->date->format('D, j M Y') }}</td>
                            <td>
                                {{ $row->student?->name ?? '—' }}
                                @if ($row->student?->enrollment_number)
                                    <span class="text-muted small">({{ $row->student->enrollment_number }})</span>
                                @endif
                            </td>
                            <td>{{ $row->check_in?->format('h:i A') ?? '—' }}</td>
                            <td>{{ $row->check_out?->format('h:i A') ?? '—' }}</td>
                            <td>{{ $row->worked_label }}</td>
                            <td>{!! $row->status_label !!}</td>
                            <td class="text-end">
                                @if ($row->student)
                                    <a href="{{ route('trainer.attendance.show', ['student' => $row->student_id, 'month' => $row->date->format('Y-m')]) }}"
                                       class="btn btn-sm btn-outline-primary" title="@lang('attendance::text.month_view')"><i class="ti ti-calendar-stats"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">@lang('attendance::text.no_records')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $attendances->links() }}</div>
    </div>
</div>
@endsection
