@extends('backend.layouts.app')

@section('title', __('course::text.retake_assignments'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.retake_assignments')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-refresh">{{ __('course::text.retake_assignments') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.retake_assignments')" icon="ti ti-refresh" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __("A student's first attempt is free. Grant a retake to let a student take an Assessment Test again — each grant allows one more attempt.") }}
        </p>

        {{-- Grant a retake --}}
        <form action="{{ route('trainer.retakes.store') }}" method="POST" class="row g-2 align-items-end mb-4">
            @csrf
            <div class="col-12 col-md-5">
                <label class="form-label text-muted">@lang('course::text.assessment_test')</label>
                <select name="module_assessment_id" class="form-select form-select-sm" required>
                    <option value="">{{ __('Select') }}…</option>
                    @foreach ($quizzes as $q)
                        <option value="{{ $q->id }}">{{ $q->course?->title }} — {{ $q->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label text-muted">@lang('course::text.student')</label>
                <select name="student_id" class="form-select form-select-sm" required>
                    <option value="">{{ __('Select') }}…</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">
                            {{ $student->name }}@if($student->enrollment_number) ({{ $student->enrollment_number }})@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label text-muted">@lang('course::text.note')</label>
                <input type="text" name="note" maxlength="255" class="form-control form-control-sm" placeholder="@lang('course::text.retake_note_ph')">
            </div>
            <div class="col-12 col-md-1">
                <button type="submit" class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                    <i class="ti ti-plus"></i>@lang('course::text.grant')
                </button>
            </div>
        </form>

        {{-- Outstanding grants --}}
        @if ($grants->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_pending_retakes')
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th>@lang('course::text.assessment_test')</th>
                            <th>@lang('course::text.granted_by')</th>
                            <th>@lang('course::text.granted_on')</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($grants as $grant)
                            <tr>
                                <td>
                                    <i class="ti ti-user me-1 text-muted"></i>{{ $grant->student?->name ?? '—' }}
                                    @if ($grant->student?->enrollment_number)
                                        <small class="text-muted">({{ $grant->student->enrollment_number }})</small>
                                    @endif
                                </td>
                                <td>
                                    {{ $grant->quiz?->title ?? '—' }}
                                    <small class="text-muted d-block">{{ $grant->quiz?->course?->title }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $grant->granted_by_type === 'trainer' ? 'info' : 'secondary' }}">{{ ucfirst($grant->granted_by_type) }}</span>
                                    {{ $grant->granted_by_name }}
                                    @if ($grant->note)<i class="ti ti-message-2 ms-1 text-muted" title="{{ $grant->note }}"></i>@endif
                                </td>
                                <td>{{ $grant->created_at?->format('d M Y, g:i A') }}</td>
                                <td class="text-end">
                                    <form action="{{ route('trainer.retakes.destroy', $grant->id) }}" method="POST"
                                          onsubmit="return confirm('{{ __('course::text.confirm_revoke_retake') }}');" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                                            <i class="ti ti-x"></i>@lang('course::text.revoke')
                                        </button>
                                    </form>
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
