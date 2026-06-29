@extends('backend.layouts.app')

@section('title') {{ __('course::text.manage_questions') }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.manage_questions')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.courses.show', $course->id) }}">{{ $course->title }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-clipboard-check">{{ __('course::text.question_bank') }}</x-backend.breadcrumb-item>

        <x-slot name="actions">
            <div class="mb-2">
                <a href="{{ route('backend.courses.show', $course->id) }}#tab-assessments"
                    class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>@lang('course::text.back_to_course')
                </a>
            </div>
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    @php
        $questions = $quiz->questions;
        $total = $questions->count();
        $perAttempt = $quiz->question_count ? min($quiz->question_count, $total) : $total;
    @endphp

    {{-- ── Quiz hero ──────────────────────────────────────────────────── --}}
    <div class="card overflow-hidden mt-3 qbank-hero">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="min-w-0">
                <span class="badge bg-white text-dark mb-2">
                    <i class="ti ti-clipboard-check"></i>
                    {{ $quiz->module ? $quiz->module->position . '. ' . $quiz->module->title : __('course::text.course_level') }}
                </span>
                <h4 class="text-white mb-0 text-truncate">{{ $quiz->title }}</h4>
                <small class="text-white-50">{{ $course->title }}</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('edit_courses')
                    <button class="btn btn-light d-inline-flex align-items-center gap-1" type="button"
                        data-bs-toggle="collapse" data-bs-target="#add-question-form">
                        <i class="ti ti-plus"></i> @lang('course::text.add_question')
                    </button>
                    <button class="btn btn-outline-light d-inline-flex align-items-center gap-1" type="button"
                        data-bs-toggle="collapse" data-bs-target="#import-questions-form">
                        <i class="ti ti-file-upload"></i> @lang('course::text.import_questions')
                    </button>
                @endcan
                @if ($total > 0)
                    <a href="{{ route('backend.courses.quizzes.questions.export', [$course->id, $quiz->id]) }}"
                        class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-file-download"></i> @lang('course::text.export_questions')
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Stat tiles ─────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-3">
        @php
            $tiles = [
                ['label' => __('course::text.total_questions'), 'value' => $total, 'icon' => 'ti ti-help-circle', 'accent' => '#6366f1', 'bg' => '#eef2ff'],
                ['label' => __('course::text.per_attempt'), 'value' => $perAttempt, 'icon' => 'ti ti-dice', 'accent' => '#f97316', 'bg' => '#fff7ed'],
                ['label' => __('course::text.pass_mark'), 'value' => $quiz->pass_percentage . '%', 'icon' => 'ti ti-target', 'accent' => '#10b981', 'bg' => '#ecfdf5'],
                ['label' => __('course::text.time_limit'), 'value' => $quiz->time_limit_minutes ? $quiz->time_limit_minutes . ' ' . __('course::text.minutes') : '—', 'icon' => 'ti ti-clock', 'accent' => '#06b6d4', 'bg' => '#ecfeff'],
            ];
        @endphp
        @foreach ($tiles as $tile)
            <div class="col-6 col-lg-3">
                <div class="card h-100 mb-0">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded"
                            style="width:46px;height:46px;background:{{ $tile['bg'] }};color:{{ $tile['accent'] }};">
                            <i class="{{ $tile['icon'] }}"></i>
                        </span>
                        <span class="lh-sm">
                            <strong class="d-block">{{ $tile['value'] }}</strong>
                            <small class="text-muted">{{ $tile['label'] }}</small>
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Add question ───────────────────────────────────────────────── --}}
    @can('edit_courses')
        <div class="collapse mb-3" id="add-question-form">
            <div class="card border-success mb-0">
                <div class="card-header bg-success-subtle d-flex align-items-center">
                    <h6 class="mb-0 text-success"><i class="ti ti-plus"></i> @lang('course::text.add_question')</h6>
                </div>
                <div class="card-body">
                    @include('assessment::backend.partials.question-form', [
                        'question' => null,
                        'action' => route('backend.courses.quizzes.questions.store', [$course->id, $quiz->id]),
                    ])
                </div>
            </div>
        </div>
    @endcan

    {{-- ── Import questions (CSV) ─────────────────────────────────────── --}}
    @can('edit_courses')
        @php $importErrors = session('import_errors', []); @endphp
        <div class="collapse mb-3 {{ ! empty($importErrors) || $errors->has('file') ? 'show' : '' }}" id="import-questions-form">
            <div class="card border-primary mb-0">
                <div class="card-header bg-primary-subtle d-flex align-items-center">
                    <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> @lang('course::text.import_questions_title')</h6>
                </div>
                <div class="card-body">
                    {{-- Validation error summary (file-level + per-row) --}}
                    @if ($errors->has('file') || ! empty($importErrors))
                        <div class="alert alert-danger">
                            <p class="fw-semibold mb-2"><i class="ti ti-alert-triangle me-1"></i>@lang('course::text.import_failed_heading')</p>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->get('file') as $msg)
                                    <li>{{ $msg }}</li>
                                @endforeach
                                @foreach ($importErrors as $msg)
                                    <li>{{ $msg }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('backend.courses.quizzes.questions.import', [$course->id, $quiz->id]) }}"
                        method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md">
                                <label class="form-label" for="import-file">@lang('course::text.import_file')</label>
                                <input type="file" name="file" id="import-file"
                                    accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                    class="form-control @error('file') is-invalid @enderror" required>
                            </div>
                            <div class="col-12 col-md-auto">
                                <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1">
                                    <i class="ti ti-upload"></i> @lang('course::text.import_button')
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="border rounded-3 bg-light p-3 mt-3 small text-muted">
                        <p class="mb-1">{{ __('course::text.import_help_intro') }}</p>
                        <p class="mb-1">{{ __('course::text.import_help_required') }}</p>
                        <p class="mb-1">{{ __('course::text.import_help_optional') }}</p>
                        <p class="mb-2">{{ __('course::text.import_help_atomic') }}</p>
                        <a href="{{ route('backend.courses.quizzes.questions.import-template', [$course->id, $quiz->id]) }}"
                            class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                            <i class="ti ti-download"></i> @lang('course::text.import_download_template')
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    {{-- ── Question list ──────────────────────────────────────────────── --}}
    <div class="card mt-0">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0"><i class="ti ti-list-numbers"></i> @lang('course::text.question_bank')</h5>
        </div>

        <div class="card-body">
            @if ($total === 0)
                <div class="text-center text-muted py-5">
                    <i class="ti ti-clipboard-off d-block mb-2 opacity-50"></i>
                    <p class="mb-3">@lang('course::text.no_questions_yet')</p>
                    @can('edit_courses')
                        <div class="d-inline-flex flex-wrap gap-2 justify-content-center">
                            <button class="btn btn-success btn-sm" type="button" data-bs-toggle="collapse"
                                data-bs-target="#add-question-form">
                                <i class="ti ti-plus"></i> @lang('course::text.add_question')
                            </button>
                            <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse"
                                data-bs-target="#import-questions-form">
                                <i class="ti ti-file-upload"></i> @lang('course::text.import_questions')
                            </button>
                        </div>
                    @endcan
                </div>
            @else
                @foreach ($questions as $i => $question)
                    <div class="qbank-item border rounded-3 p-3 mb-3">
                        <div class="d-flex gap-3">
                            <span class="qbank-num flex-shrink-0">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                    <p class="fw-semibold mb-2 me-2">{{ $question->question }}</p>
                                    @can('edit_courses')
                                        <div class="d-flex gap-1 flex-shrink-0">
                                            <button class="btn btn-outline-primary btn-sm" type="button"
                                                data-bs-toggle="collapse" data-bs-target="#edit-question-{{ $question->id }}"
                                                title="{{ __('course::text.edit_question') }}">
                                                <i class="ti ti-pencil"></i>
                                            </button>
                                            <form
                                                action="{{ route('backend.courses.quizzes.questions.destroy', [$course->id, $quiz->id, $question->id]) }}"
                                                method="POST" class="d-inline"
                                                onsubmit="return confirm('{{ __('course::text.confirm_delete_question') }}');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm"
                                                    title="{{ __('Delete') }}">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @endcan
                                </div>

                                {{-- Options grid; correct answer highlighted --}}
                                <div class="row g-2">
                                    @foreach ($question->options() as $letter => $text)
                                        @php $isCorrect = $question->correct_option === $letter; @endphp
                                        <div class="col-12 col-md-6">
                                            <div class="qbank-opt d-flex align-items-center gap-2 px-2 py-1 rounded {{ $isCorrect ? 'qbank-opt--correct' : '' }}">
                                                <span class="qbank-opt__letter {{ $isCorrect ? 'bg-success text-white' : 'bg-light text-muted' }}">{{ $letter }}</span>
                                                <span class="flex-grow-1 small">{{ $text }}</span>
                                                @if ($isCorrect)
                                                    <i class="ti ti-circle-check-filled text-success"></i>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Meta + explanation --}}
                                @if ($question->topic || $question->explanation)
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        @if ($question->topic)
                                            <span class="badge bg-light text-dark border"><i class="ti ti-tag"></i>
                                                {{ $question->topic }}</span>
                                        @endif
                                        @if ($question->explanation)
                                            <span class="text-muted small"><i class="ti ti-bulb"></i>
                                                {{ $question->explanation }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Inline edit --}}
                        @can('edit_courses')
                            <div class="collapse mt-3" id="edit-question-{{ $question->id }}">
                                <div class="border-top pt-3">
                                    @include('assessment::backend.partials.question-form', [
                                        'question' => $question,
                                        'action' => route('backend.courses.quizzes.questions.update', [$course->id, $quiz->id, $question->id]),
                                    ])
                                </div>
                            </div>
                        @endcan
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection

@push('after-styles')
    <style>
        .qbank-hero {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #db2777 100%);
            border: 0;
        }

        .qbank-num {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #eef2ff;
            color: #4f46e5;
            font-weight: 700;
        }

        .qbank-item {
            transition: box-shadow .15s ease, border-color .15s ease;
        }

        .qbank-item:hover {
            border-color: #c7d2fe !important;
            box-shadow: 0 2px 10px rgba(79, 70, 229, .08);
        }

        .qbank-opt {
            border: 1px solid #f1f1f4;
            background: #fafafb;
        }

        .qbank-opt--correct {
            border-color: #bbf7d0;
            background: #f0fdf4;
        }

        .qbank-opt__letter {
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            font-weight: 700;
            font-size: .75rem;
        }

        .min-w-0 {
            min-width: 0;
        }
    </style>
@endpush
