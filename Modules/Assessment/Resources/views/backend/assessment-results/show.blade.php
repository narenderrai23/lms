@extends('backend.layouts.app')

@section('title') {{ __('Assessment Result') }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Assessment Result')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.assessment-results.index') }}" icon="ti ti-checkup-list">{{ __('Assessment Results') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active">#{{ $attempt->id }}</x-backend.breadcrumb-item>

        <x-slot name="actions">
            <div class="mb-2">
                <a href="{{ route('backend.assessment-results.index') }}" class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
@php $grade = $attempt->grade(); @endphp

{{-- Summary --}}
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3"><div class="border rounded-3 p-3 h-100">
                <div class="text-muted text-uppercase fw-semibold fs-12 mb-1">@lang('Student')</div>
                <div class="fw-medium">{{ $attempt->student?->name ?? '—' }}</div>
                <div class="text-muted fs-12">{{ $attempt->student?->enrollment_number }}</div>
            </div></div>
            <div class="col-md-3"><div class="border rounded-3 p-3 h-100">
                <div class="text-muted text-uppercase fw-semibold fs-12 mb-1">@lang('Assessment Test')</div>
                <div class="fw-medium">{{ $attempt->quiz?->title ?? '—' }}</div>
                <div class="text-muted fs-12">{{ $attempt->quiz?->course?->title }}</div>
            </div></div>
            <div class="col-md-3"><div class="border rounded-3 p-3 h-100">
                <div class="text-muted text-uppercase fw-semibold fs-12 mb-1">@lang('Score')</div>
                <div class="fw-medium">{{ $attempt->score }}/{{ $attempt->total_questions }}
                    ({{ rtrim(rtrim(number_format((float) $attempt->percentage, 2), '0'), '.') }}%)</div>
                <div>
                    @if ($attempt->passed)
                        <span class="badge bg-success">@lang('Passed')</span>
                    @else
                        <span class="badge bg-danger">@lang('Failed')</span>
                    @endif
                    <span class="text-muted fs-12">@lang('pass mark'): {{ $attempt->quiz?->pass_percentage }}%</span>
                </div>
            </div></div>
            <div class="col-md-3"><div class="border rounded-3 p-3 h-100">
                <div class="text-muted text-uppercase fw-semibold fs-12 mb-1">@lang('Grade')</div>
                <span class="badge" style="background: {{ $grade->hex }}1a; color: {{ $grade->hex }};">
                    {{ $grade->label }} @if ($grade->stars) · {{ str_repeat('★', $grade->stars) }} @endif
                </span>
                <div class="text-muted fs-12 mt-1">{{ $attempt->completed_at?->isoFormat('LLLL') }}</div>
            </div></div>
        </div>
    </div>
</div>

{{-- Per-question review --}}
<div class="card shadow-sm">
    <div class="card-header"><h5 class="mb-0"><i class="ti ti-list-check me-2"></i>@lang('Review answers') ({{ $attempt->answers->count() }})</h5></div>
    <div class="card-body">
        @forelse ($attempt->answers as $i => $answer)
            @php $question = $answer->question; @endphp
            <div class="border rounded-3 p-3 mb-2">
                <div class="d-flex align-items-start gap-2 mb-2">
                    <span class="badge {{ $answer->is_correct ? 'bg-success' : ($answer->selected_option ? 'bg-danger' : 'bg-secondary') }}">
                        {{ $answer->is_correct ? __('Correct') : ($answer->selected_option ? __('Wrong') : __('Skipped')) }}
                    </span>
                    <strong>{{ $i + 1 }}. {{ $question?->question ?? __('(question removed)') }}</strong>
                </div>
                @if ($question)
                    @foreach ($question->options() as $letter => $text)
                        @php
                            $isCorrect = strtoupper((string) $question->correct_option) === $letter;
                            $isChosen  = strtoupper((string) $answer->selected_option) === $letter;
                        @endphp
                        <div class="ps-2 py-1 {{ $isCorrect ? 'text-success fw-semibold' : ($isChosen ? 'text-danger' : 'text-muted') }}">
                            <i class="ti {{ $isCorrect ? 'ti-circle-check' : ($isChosen ? 'ti-circle-x' : 'ti-circle') }} me-1"></i>
                            <strong>{{ $letter }}.</strong> {{ $text }}
                            @if ($isChosen) <span class="fs-12">({{ __('chosen') }})</span> @endif
                        </div>
                    @endforeach
                @endif
            </div>
        @empty
            <p class="text-muted mb-0">@lang('No answers recorded for this attempt.')</p>
        @endforelse
    </div>
</div>
@endsection
