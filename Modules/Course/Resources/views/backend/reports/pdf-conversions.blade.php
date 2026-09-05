@extends('backend.layouts.app')

@section('title', __('PDF Conversion Report'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('PDF Conversion Report')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-file-type-pdf">{{ __('PDF Conversions') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
@php
    // Badge colour per state, shared by the tiles and the table so a state never
    // reads as two different severities on the same page.
    $tones = [
        'failed' => 'danger',
        'queued' => 'info',
        'incomplete' => 'warning',
        'none' => 'secondary',
        'ready' => 'success',
        'stale' => 'dark',
    ];
@endphp

<div class="card">
    <x-backend.section-header :title="__('PDF Conversion Report')" icon="ti ti-file-type-pdf" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __('Uploaded PDFs are rasterized into page images for the protected flipbook viewer — the original file is never sent to students. Conversion runs on the queue and needs imagick and ghostscript on the host, so a backlog here usually means a stopped queue worker rather than a bad upload.') }}
        </p>

        {{-- Summary tiles. Each is a link that filters the table below it. --}}
        <div class="row g-2 mb-3">
            @foreach (['failed', 'queued', 'incomplete', 'none', 'ready', 'stale'] as $state)
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="{{ route('backend.reports.pdf-conversions', array_merge(request()->query(), ['state' => $state, 'page' => null])) }}"
                       class="d-block text-decoration-none">
                        <div class="border rounded p-2 h-100 {{ $filters['state'] === $state ? 'border-primary bg-light' : '' }}">
                            <div class="fs-10 text-uppercase text-muted">{{ $states[$state] }}</div>
                            <div class="fs-18 fw-semibold text-{{ $tones[$state] }}">{{ $summary[$state] }}</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        @if ($summary['missing'] > 0)
            <div class="alert alert-warning d-flex align-items-center gap-2">
                <i class="ti ti-alert-triangle"></i>
                <div class="flex-fill">
                    {{ trans_choice('{1}:count PDF has lost its source file on disk. Conversion reads that file, so re-running cannot fix it — the PDF has to be uploaded again.|[2,*]:count PDFs have lost their source file on disk. Conversion reads that file, so re-running cannot fix them — those PDFs have to be uploaded again.', $summary['missing'], ['count' => $summary['missing']]) }}
                </div>
                <a href="{{ route('backend.reports.pdf-conversions', ['missing' => 1]) }}" class="btn btn-sm btn-outline-warning">
                    {{ __('Show them') }}
                </a>
            </div>
        @endif

        {{-- Filters --}}
        <form method="GET" action="{{ route('backend.reports.pdf-conversions') }}" class="row g-2 mb-3">
            <div class="col-sm-6 col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control"
                           placeholder="{{ __('Lesson or module') }}…">
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <select name="course" class="form-select">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected($filters['course'] === $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <select name="state" class="form-select">
                    <option value="">{{ __('All states') }}</option>
                    @foreach ($states as $code => $label)
                        <option value="{{ $code }}" @selected($filters['state'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-2 d-flex align-items-center">
                <div class="form-check">
                    <input type="checkbox" name="missing" value="1" id="missing" class="form-check-input"
                           @checked($filters['missing'])>
                    <label for="missing" class="form-check-label">{{ __('File missing only') }}</label>
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                <a href="{{ route('backend.reports.pdf-conversions') }}" class="btn btn-white">@lang('course::text.reset')</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('backend.reports.pdf-conversions.export', request()->query()) }}"
                   class="btn btn-outline-success d-inline-flex align-items-center gap-1">
                    <i class="ti ti-file-spreadsheet"></i>{{ __('Export') }}
                </a>
            </div>
        </form>

        {{-- Bulk remedies. Only rendered for users who may write. --}}
        @canany(['edit_courses'])
            @if ($summary['retryable'] > 0 || $summary['stale'] > 0)
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @if ($summary['retryable'] > 0)
                        <form method="POST" action="{{ route('backend.reports.pdf-conversions.retry-all') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1"
                                    onclick="return confirm('{{ __('Re-queue all :count conversion(s)?', ['count' => $summary['retryable']]) }}')">
                                <i class="ti ti-refresh"></i>
                                {{ __('Retry all fixable (:count)', ['count' => $summary['retryable']]) }}
                            </button>
                        </form>
                    @endif

                    @if ($summary['stale'] > 0)
                        <form method="POST" action="{{ route('backend.reports.pdf-conversions.clear-stale') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-dark d-inline-flex align-items-center gap-1"
                                    onclick="return confirm('{{ __('Clear the leftover conversion status from :count row(s)?', ['count' => $summary['stale']]) }}')">
                                <i class="ti ti-eraser"></i>
                                {{ __('Clear stale statuses (:count)', ['count' => $summary['stale']]) }}
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        @endcanany

        @if ($rows->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('No PDF content matches these filters.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.course')</th>
                            <th>{{ __('Module') }}</th>
                            <th>{{ __('Lesson') }}</th>
                            <th class="text-center">{{ __('State') }}</th>
                            <th class="text-center">{{ __('Pages') }}</th>
                            <th class="text-center">{{ __('Source file') }}</th>
                            <th class="text-center">{{ __('Size') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row->module?->course?->title ?? '—' }}</td>
                                <td class="text-muted">{{ $row->module?->title ?? '—' }}</td>
                                <td>
                                    {{ $row->title }}
                                    @if ($row->state === 'stale')
                                        <div class="fs-10 text-muted">
                                            {{ __('Legacy :type upload still carrying a conversion status', ['type' => $row->type]) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $tones[$row->state] ?? 'secondary' }}">
                                        {{ $states[$row->state] ?? $row->state }}
                                    </span>
                                </td>
                                <td class="text-center">{{ $row->page_count ?: '—' }}</td>
                                <td class="text-center">
                                    @if ($row->file_present)
                                        <i class="ti ti-check text-success" title="{{ $row->storage_path }}"></i>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis"
                                              title="{{ $row->storage_disk }}:{{ $row->storage_path }}">
                                            {{ __('Missing') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row->sizeForHumans() }}</td>
                                <td class="text-end">
                                    @can('edit_courses')
                                        @if ($row->can_retry)
                                            <form method="POST"
                                                  action="{{ route('backend.reports.pdf-conversions.retry', $row->id) }}"
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary"
                                                        title="{{ __('Re-queue this conversion') }}">
                                                    <i class="ti ti-refresh"></i>
                                                </button>
                                            </form>
                                        @elseif (in_array($row->state, $retryable, true))
                                            {{-- In a retryable state, but the source PDF is gone: conversion
                                                 reads that file, so a retry could only fail again. --}}
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                    title="{{ __('The source PDF is missing — re-upload it before retrying.') }}">
                                                <i class="ti ti-refresh-off"></i>
                                            </button>
                                        @endif
                                    @endcan

                                    @if ($row->module?->course)
                                        <a href="{{ route('backend.courses.edit', $row->module->course_id) }}"
                                           class="btn btn-sm btn-white" title="{{ __('Open course') }}">
                                            <i class="ti ti-external-link"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $rows->links() }}</div>
        @endif
    </div>
</div>
@endsection
