@extends('backend.layouts.app')

@section('title') {{ __('Assessment Results') }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Assessment Results')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-checkup-list">{{ __('Assessment Results') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
@push('after-styles')
<style>
    /* Keep the Assessment Test filter from overflowing the card header.
       select2 copies the element's computed width (Bootstrap .form-select is 100%),
       so pin the rendered container and let the row wrap instead of pushing
       siblings off the right edge of the card. */
    .assessment-filter { flex-wrap: wrap; }
    .assessment-filter > * { flex: 0 0 auto; min-width: 0; }
    .assessment-filter .select2,
    .assessment-filter .select2-container,
    .assessment-filter span.select2-container--default { width: 230px !important; max-width: 100%; }
    .assessment-filter .select2-selection { max-width: 100%; }
    .assessment-filter .select2-selection__rendered { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    /* The dropdown panel is appended to <body>; cap it so a long test title
       cannot stretch it past the viewport. */
    .select2-container .select2-dropdown { max-width: 100vw; }
</style>
@endpush
<div class="card shadow-sm animate__animated animate__fadeIn animate__faster">
    <!-- card header start -->
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <div class="my-auto">
            <h5 class="mb-0"><i class="ti ti-checkup-list me-2"></i>@lang('Assessment Results')</h5>
            <span class="badge bg-secondary-subtle text-secondary">{{ $attempts->total() }}</span>
        </div>

        <div class="d-flex my-xl-auto right-content align-items-center flex-wrap row-gap-3">
            <div class="me-3">
                {{-- Filters --}}
                <form method="GET" class="assessment-filter d-flex flex-wrap align-items-center gap-2">
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" style="width:200px;"
                        placeholder="{{ __('Student name / enrolment') }}">

                    <select name="quiz" class="form-select form-select-sm select2" style="width:230px;">
                        <option value="">{{ __('All Assessment Tests') }}</option>
                        @foreach ($quizzes as $quiz)
                            <option value="{{ $quiz->id }}" {{ (int) $filters['quiz'] === $quiz->id ? 'selected' : '' }}>{{ $quiz->title }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="form-select form-select-sm" style="width:130px;">
                        <option value="">{{ __('All') }}</option>
                        <option value="pass" {{ $filters['status'] === 'pass' ? 'selected' : '' }}>{{ __('Passed') }}</option>
                        <option value="fail" {{ $filters['status'] === 'fail' ? 'selected' : '' }}>{{ __('Failed') }}</option>
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary"><i class="ti ti-filter"></i></button>
                    <a href="{{ route('backend.assessment-results.index') }}" class="btn btn-sm btn-white">{{ __('Reset') }}</a>
                </form>
            </div>
        </div>
    </div>
    <!-- card header start -->

    <div class="card-header d-flex align-items-center flex-wrap gap-2">
      

       
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>@lang('Student')</th>
                        <th>@lang('Assessment Test')</th>
                        <th>@lang('Course')</th>
                        <th class="text-center">@lang('Score')</th>
                        <th class="text-center">@lang('Result')</th>
                        <th>@lang('Grade')</th>
                        <th>@lang('Completed')</th>
                        <th class="text-end">@lang('Action')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attempts as $attempt)
                        @php $grade = $attempt->grade(); @endphp
                        <tr>
                            <td>{{ $attempt->id }}</td>
                            <td>
                                <span class="fw-semibold">{{ $attempt->student?->name ?? '—' }}</span>
                                @if ($attempt->student?->enrollment_number)
                                    <div class="text-muted fs-12">{{ $attempt->student->enrollment_number }}</div>
                                @endif
                            </td>
                            <td>{{ $attempt->quiz?->title ?? '—' }}</td>
                            <td>{{ $attempt->quiz?->course?->title ?? '—' }}</td>
                            <td class="text-center">
                                {{ $attempt->score }}/{{ $attempt->total_questions }}
                                <div class="text-muted fs-12">{{ rtrim(rtrim(number_format((float) $attempt->percentage, 2), '0'), '.') }}%</div>
                            </td>
                            <td class="text-center">
                                @if ($attempt->passed)
                                    <span class="badge bg-success">@lang('Passed')</span>
                                @else
                                    <span class="badge bg-danger">@lang('Failed')</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="background: {{ $grade->hex }}1a; color: {{ $grade->hex }};">
                                    {{ $grade->label }} @if ($grade->stars) · {{ str_repeat('★', $grade->stars) }} @endif
                                </span>
                            </td>
                            <td>
                                <span title="{{ $attempt->completed_at?->isoFormat('LLLL') }}">
                                    {{ $attempt->completed_at?->isoFormat('lll') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('backend.assessment-results.show', $attempt->id) }}"
                                   class="btn btn-sm btn-success mt-1" title="{{ __('View') }}">
                                    <i class="ti ti-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">@lang('No results found.')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($attempts->hasPages())
        <div class="card-footer">
            {{ $attempts->render() }}
        </div>
    @endif
</div>

<x-library.select2 />
@endsection
