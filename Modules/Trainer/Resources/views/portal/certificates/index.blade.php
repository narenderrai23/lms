@extends('backend.layouts.app')

@section('title', __('Evaluation & Certification'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Evaluation & Certification')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-certificate">{{ __('Certification') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="container-fluid">

    {{-- Eligible students --}}
    <div class="card mb-3">
        <x-backend.section-header :title="__('Ready for Certification')" icon="ti ti-user-check" />
        <div class="card-body">
            <p class="text-muted small">
                <i class="ti ti-info-circle"></i>
                {{ __('Students who have completed every module and passed the course final assessment (where one exists) appear here.') }}
            </p>

            @if ($eligible->isEmpty())
                <div class="alert alert-light border mb-0">
                    <i class="ti ti-info-circle"></i> {{ __('No students are currently eligible for a certificate.') }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>@lang('course::text.student')</th>
                                <th>@lang('course::text.course')</th>
                                <th class="text-center">{{ __('Progress') }}</th>
                                <th class="text-center">{{ __('Final Exam') }}</th>
                                <th class="text-end">@lang('course::text.action')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($eligible as $e)
                                <tr>
                                    <td>
                                        <i class="ti ti-user me-1 text-muted"></i>{{ $e->student?->name }}
                                        @if ($e->student?->enrollment_number)<small class="text-muted">({{ $e->student->enrollment_number }})</small>@endif
                                    </td>
                                    <td>{{ $e->course?->title }}</td>
                                    <td class="text-center"><span class="badge bg-success">100%</span></td>
                                    <td class="text-center">
                                        @if (! $e->has_final_exam)
                                            <span class="text-muted" title="{{ __('No final exam for this course') }}">—</span>
                                        @elseif ($e->final_percentage !== null)
                                            <span class="badge bg-success-subtle text-success">{{ rtrim(rtrim(number_format($e->final_percentage, 2), '0'), '.') }}%</span>
                                        @else
                                            <span class="badge bg-secondary">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <form action="{{ route('trainer.certificates.store') }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('{{ __('Issue a certificate to this student?') }}');">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $e->student_id }}">
                                            <input type="hidden" name="course_id" value="{{ $e->course_id }}">
                                            <button type="submit" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1">
                                                <i class="ti ti-certificate"></i>{{ __('Issue Certificate') }}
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

    {{-- Issued certificates --}}
    <div class="card">
        <x-backend.section-header :title="__('Issued Certificates')" icon="ti ti-certificate" />
        <div class="card-body">
            @if ($certificates->isEmpty())
                <div class="alert alert-light border mb-0">
                    <i class="ti ti-info-circle"></i> {{ __('No certificates issued yet.') }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Certificate No.') }}</th>
                                <th>@lang('course::text.student')</th>
                                <th>@lang('course::text.course')</th>
                                <th>{{ __('Issued') }}</th>
                                <th class="text-center">{{ __('Status') }}</th>
                                <th class="text-end">@lang('course::text.action')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($certificates as $cert)
                                <tr>
                                    <td><code>{{ $cert->certificate_no }}</code></td>
                                    <td>
                                        {{ $cert->student?->name }}
                                        @if ($cert->student?->enrollment_number)<small class="text-muted">({{ $cert->student->enrollment_number }})</small>@endif
                                    </td>
                                    <td>{{ $cert->course?->title }}</td>
                                    <td>
                                        <div>{{ $cert->issued_at?->format('d M Y') }}</div>
                                        <small class="text-muted">{{ $cert->issued_by_name }}</small>
                                    </td>
                                    <td class="text-center">{!! $cert->status_label !!}</td>
                                    <td class="text-end">
                                        <a href="{{ route('trainer.certificates.show', $cert->id) }}" target="_blank"
                                           class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                            <i class="ti ti-printer"></i>{{ __('View') }}
                                        </a>
                                        @if (! $cert->isRevoked())
                                            <a href="{{ route('trainer.certificates.revoke', $cert->id) }}" data-method="DELETE"
                                               data-confirm="{{ __('Revoke this certificate? The record and number are kept.') }}"
                                               class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                                                <i class="ti ti-ban"></i>{{ __('Revoke') }}
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
