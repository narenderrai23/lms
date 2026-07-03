@extends('backend.layouts.app')

@section('title', __('Class Attendance'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Theory Class')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('trainer.classes.index') }}">{{ __('Theory Classes') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-clipboard-check">{{ $session->topic }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="container-fluid">

    {{-- Session header --}}
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-start gap-3">
            <span class="avatar avatar-lg rounded bg-info-subtle text-info"><i class="ti ti-calendar-event fs-3"></i></span>
            <div class="flex-grow-1">
                <h5 class="mb-1">{{ $session->topic }} {!! $session->status_label !!}</h5>
                <div class="text-muted small">
                    <i class="ti ti-clock me-1"></i>{{ $session->scheduled_at->format('d M Y, g:i A') }} · {{ $session->duration_min }} {{ __('min') }}
                    <span class="mx-2">|</span>
                    <i class="ti ti-book me-1"></i>{{ $session->batch?->course?->title }}
                    @if ($session->module) · {{ $session->module->title }} @endif
                    <span class="mx-2">|</span>
                    <i class="ti ti-users-group me-1"></i>{{ $session->batch?->name }}
                    @if ($session->mode === 'online')
                        <span class="mx-2">|</span><i class="ti ti-video me-1"></i>
                        @if ($session->meeting_link)<a href="{{ $session->meeting_link }}" target="_blank" rel="noopener">{{ __('Join link') }}</a>@else {{ __('Online') }} @endif
                    @elseif ($session->room)
                        <span class="mx-2">|</span><i class="ti ti-building me-1"></i>{{ $session->room }}
                    @endif
                </div>
                @if ($session->notes)<p class="text-muted small mb-0 mt-2">{{ $session->notes }}</p>@endif
            </div>
            {{-- Status controls --}}
            <form action="{{ route('trainer.classes.status', $session->id) }}" method="POST" class="d-flex align-items-center gap-2">
                @csrf @method('PATCH')
                <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    @foreach (\Modules\Course\Models\ClassSession::statuses() as $val => $label)
                        <option value="{{ $val }}" @selected($session->status === $val)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- Attendance --}}
    <div class="card">
        <x-backend.section-header :title="__('Attendance')" icon="ti ti-clipboard-check" />
        <div class="card-body">
            @if ($roster->isEmpty())
                <div class="alert alert-light border mb-0">
                    <i class="ti ti-info-circle"></i>
                    {{ __('No students are enrolled in this batch\'s course at this center yet.') }}
                </div>
            @else
                <form action="{{ route('trainer.classes.attendance', $session->id) }}" method="POST">
                    @csrf
                    <div class="d-flex justify-content-end mb-2 gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success" id="markAllPresent">
                            <i class="ti ti-checks me-1"></i>{{ __('All present') }}
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>@lang('course::text.student')</th>
                                    <th class="text-center" style="width: 320px;">{{ __('Attendance') }}</th>
                                    <th style="width: 220px;">{{ __('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($roster as $student)
                                    @php $mark = $marks->get($student->id); $current = $mark?->status ?? 1; @endphp
                                    <tr>
                                        <td>
                                            <i class="ti ti-user me-1 text-muted"></i>{{ $student->name }}
                                            @if ($student->enrollment_number)<small class="text-muted">({{ $student->enrollment_number }})</small>@endif
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                @foreach (['1' => ['Present','success'], '2' => ['Late','warning'], '0' => ['Absent','danger']] as $val => $meta)
                                                    <input type="radio" class="btn-check" name="attendance[{{ $student->id }}]"
                                                           id="att_{{ $student->id }}_{{ $val }}" value="{{ $val }}" @checked((string) $current === $val)>
                                                    <label class="btn btn-outline-{{ $meta[1] }}" for="att_{{ $student->id }}_{{ $val }}">{{ __($meta[0]) }}</label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" name="remarks[{{ $student->id }}]" maxlength="255"
                                                   value="{{ $mark?->remarks }}" class="form-control form-control-sm" placeholder="—">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-3 flex-wrap gap-2">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="mark_completed" value="1" id="mark_completed"
                                   @checked($session->status === 1)>
                            <label class="form-check-label" for="mark_completed">{{ __('Mark this class as completed') }}</label>
                        </div>
                        <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1">
                            <i class="ti ti-device-floppy"></i>{{ __('Save Attendance') }}
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

</div>
@endsection

@push('after-scripts')
<script type="module">
    const btn = document.getElementById('markAllPresent');
    if (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('input.btn-check[value="1"]').forEach(r => { r.checked = true; });
        });
    }
</script>
@endpush
