@extends('backend.layouts.app')

@section('title') {{ $student->name }} — @lang('attendance::text.title') @endsection

{{-- Trainer portal, one student's month (trainer.attendance.show): the same grid
     the student sees in their own portal, in the backend theme. --}}

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="$student->name">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('trainer.attendance.index') }}" icon="ti ti-fingerprint">@lang('attendance::text.trainer_title')</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active">{{ $student->name }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="$student->name" icon="ti ti-calendar-stats">
        <div class="d-flex align-items-center gap-1 ms-auto">
            <a href="{{ route('trainer.attendance.show', ['student' => $student->id, 'month' => $prevMonth]) }}"
               class="btn btn-sm btn-outline-secondary" aria-label="{{ __('Previous month') }}"><i class="ti ti-chevron-left"></i></a>
            <span class="fw-semibold px-2">{{ $monthLabel }}</span>
            <a href="{{ route('trainer.attendance.show', ['student' => $student->id, 'month' => $nextMonth]) }}"
               class="btn btn-sm btn-outline-secondary" aria-label="{{ __('Next month') }}"><i class="ti ti-chevron-right"></i></a>
            @unless ($isCurrentMonth)
                <a href="{{ route('trainer.attendance.show', $student->id) }}" class="btn btn-sm btn-link">{{ __('Today') }}</a>
            @endunless
        </div>
    </x-backend.section-header>

    <div class="card-body">
        <p class="text-muted small">
            @if ($student->enrollment_number)<code>{{ $student->enrollment_number }}</code> · @endif
            @lang('attendance::text.off_day_note')
        </p>

        {{-- Monthly summary --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold text-success">{{ $present }}</div>
                    <div class="text-muted small">@lang('attendance::text.present')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold text-warning">{{ $half }}</div>
                    <div class="text-muted small">@lang('attendance::text.half_day')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold text-danger">{{ $absent }}</div>
                    <div class="text-muted small">@lang('attendance::text.absent')</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-3 text-center">
                    <div class="fs-3 fw-bold">{{ $percentage === null ? __('No data') : $percentage . '%' }}</div>
                    <div class="text-muted small">{{ __('Attendance') }}</div>
                </div>
            </div>
        </div>

        {{-- Legend --}}
        <div class="d-flex flex-wrap gap-3 small text-muted mb-2">
            <span><span class="badge bg-success">&nbsp;</span> @lang('attendance::text.present')</span>
            <span><span class="badge bg-warning">&nbsp;</span> @lang('attendance::text.half_day')</span>
            <span><span class="badge bg-danger">&nbsp;</span> @lang('attendance::text.absent')</span>
            <span><span class="badge bg-secondary">&nbsp;</span> {{ __('No record') }}</span>
            <span><span class="badge bg-light text-muted border">&nbsp;</span> {{ __('Off') }}</span>
        </div>

        {{-- Month grid --}}
        <div class="table-responsive">
            <table class="table table-bordered align-top mb-0 text-center">
                <thead>
                    <tr>
                        @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $wd)
                            <th class="text-muted small text-uppercase">{{ __($wd) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($weeks as $week)
                        <tr>
                            @foreach ($week as $day)
                                @php
                                    $record   = $day['record'];
                                    $isOffDay = $day['isOff'] && $day['inMonth'];
                                    $tone = match (true) {
                                        $isOffDay => 'off',
                                        ! $day['inMonth'] || $day['isFuture'] => null,
                                        $record === null => 'none',
                                        (int) $record->status === \Modules\Attendance\Models\StudentAttendance::STATUS_PRESENT => 'success',
                                        (int) $record->status === \Modules\Attendance\Models\StudentAttendance::STATUS_HALF_DAY => 'warning',
                                        default => 'danger',
                                    };
                                    $statusLabel = $record ? (\Modules\Attendance\Models\StudentAttendance::statuses()[(int) $record->status] ?? '') : null;
                                    $tip = match (true) {
                                        $isOffDay => __('Off day — not counted in the attendance %') . ($statusLabel ? ' (' . __($statusLabel) . ')' : ''),
                                        (bool) $record => __($statusLabel)
                                            . ($record->check_in ? ' · ' . __('In') . ' ' . $record->check_in->format('h:i A') : '')
                                            . ($record->check_out ? ' · ' . __('Out') . ' ' . $record->check_out->format('h:i A') : '')
                                            . ($record->worked_minutes > 0 ? ' · ' . $record->worked_label : ''),
                                        $day['isFuture'] => '',
                                        default => __('No record'),
                                    };
                                @endphp
                                <td style="min-width:5.5rem;height:5rem;" class="{{ $day['inMonth'] ? '' : 'bg-body-secondary' }}"
                                    @if ($tip) title="{{ $tip }}" @endif>
                                    <div class="{{ $day['isToday'] ? 'fw-bold text-primary' : ($day['inMonth'] ? '' : 'text-muted') }}">
                                        {{ $day['date']->day }}
                                    </div>
                                    @if ($tone === 'off')
                                        <span class="badge bg-light text-muted border mt-1">{{ __('Off') }}</span>
                                    @elseif ($tone === 'none')
                                        <span class="badge bg-secondary mt-1">{{ __('No record') }}</span>
                                    @elseif ($tone)
                                        <span class="badge bg-{{ $tone }} {{ $tone === 'warning' ? 'text-dark' : '' }} mt-1">{{ __($statusLabel) }}</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
