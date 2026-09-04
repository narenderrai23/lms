@extends('backend.layouts.app')

@section('title') @lang('attendance::text.title') @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs>
    <x-backend.breadcrumb-item type="active" icon="ti ti-fingerprint">@lang('attendance::text.title')</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <div class="card-body">

        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">
                <i class="ti ti-fingerprint"></i> @lang('attendance::text.title')
            </h4>
        </div>
        <p class="text-muted small mt-1 mb-0">@lang('attendance::text.subtitle')</p>

        {{-- Summary for the filtered range --}}
        <div class="row mt-4 g-3">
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
        <form method="GET" action="{{ route('backend.attendances.index') }}" class="row g-2 align-items-end mt-3">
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
            <div class="col-6 col-md-2">
                <label class="form-label" for="center_id">@lang('attendance::text.center')</label>
                <select name="center_id" id="center_id" class="form-select">
                    <option value="">@lang('attendance::text.all_centers')</option>
                    @foreach ($centers as $center)
                        <option value="{{ $center->id }}" @selected(request('center_id') == $center->id)>{{ $center->name }}</option>
                    @endforeach
                </select>
            </div>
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
                <a href="{{ route('backend.attendances.index') }}" class="btn btn-sm btn-link px-0">@lang('attendance::text.reset')</a>
            </div>
        </form>

        {{-- Rows --}}
        <div class="row mt-2">
            <div class="col">
                <table class="table table-bordered table-hover table-responsive-sm">
                    <thead>
                        <tr>
                            <th>@lang('attendance::text.date')</th>
                            <th>@lang('attendance::text.student')</th>
                            <th>@lang('attendance::text.check_in')</th>
                            <th>@lang('attendance::text.check_out')</th>
                            <th>@lang('attendance::text.worked')</th>
                            <th>@lang('attendance::text.status')</th>
                            <th>@lang('attendance::text.source')</th>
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
                                <td>
                                    @if ($row->source === 'manual')
                                        <span class="badge bg-info">@lang('attendance::text.manual')</span>
                                    @else
                                        <span class="badge bg-light text-dark">@lang('attendance::text.auto')</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('backend.attendances.show', $row->id) }}" class="btn btn-sm btn-outline-primary" title="@lang('attendance::text.view')"><i class="ti ti-eye"></i></a>
                                    <a href="{{ route('backend.attendances.edit', $row->id) }}" class="btn btn-sm btn-outline-secondary" title="@lang('attendance::text.edit')"><i class="ti ti-pencil"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">@lang('attendance::text.no_records')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {{ $attendances->links() }}
            </div>
        </div>

    </div>
</div>
@endsection
