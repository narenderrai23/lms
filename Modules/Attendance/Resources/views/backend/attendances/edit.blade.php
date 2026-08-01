@extends('backend.layouts.app')

@section('title') @lang('attendance::text.override') @endsection

@section('breadcrumbs')
<x-backend.breadcrumbs>
    <x-backend.breadcrumb-item icon="ti ti-fingerprint" route="{{ route('backend.attendances.index') }}">@lang('attendance::text.title')</x-backend.breadcrumb-item>
    <x-backend.breadcrumb-item type="active">@lang('attendance::text.override')</x-backend.breadcrumb-item>
</x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <div class="card-body">

        <h4 class="card-title">
            @lang('attendance::text.override') — {{ $attendance->student?->name }} · {{ $attendance->date->format('j M Y') }}
        </h4>
        <p class="text-muted">@lang('attendance::text.override_help')</p>

        <form action="{{ route('backend.attendances.update', $attendance->id) }}" method="POST" class="row g-3" style="max-width: 640px;">
            @csrf
            @method('PUT')

            <div class="col-12">
                <label class="form-label" for="status">@lang('attendance::text.status') <span class="text-danger">*</span></label>
                <select name="status" id="status" class="form-select" required>
                    @foreach (\Modules\Attendance\Models\StudentAttendance::statuses() as $val => $label)
                        <option value="{{ $val }}" @selected((int) old('status', $attendance->status) === $val)>{{ __($label) }}</option>
                    @endforeach
                </select>
                @error('status') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="col-6">
                <label class="form-label" for="check_in">@lang('attendance::text.check_in')</label>
                <input type="time" name="check_in" id="check_in" class="form-control"
                       value="{{ old('check_in', $attendance->check_in?->format('H:i')) }}">
                @error('check_in') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="col-6">
                <label class="form-label" for="check_out">@lang('attendance::text.check_out')</label>
                <input type="time" name="check_out" id="check_out" class="form-control"
                       value="{{ old('check_out', $attendance->check_out?->format('H:i')) }}">
                @error('check_out') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label class="form-label" for="remarks">@lang('attendance::text.remarks')</label>
                <input type="text" name="remarks" id="remarks" class="form-control" maxlength="255"
                       value="{{ old('remarks', $attendance->remarks) }}"
                       placeholder="@lang('attendance::text.remarks_placeholder')">
                @error('remarks') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> @lang('attendance::text.save')</button>
                <a href="{{ route('backend.attendances.show', $attendance->id) }}" class="btn btn-outline-secondary">@lang('attendance::text.cancel')</a>
            </div>
        </form>

    </div>
</div>
@endsection
