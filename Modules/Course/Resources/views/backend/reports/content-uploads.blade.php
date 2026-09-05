@extends('backend.layouts.app')

@section('title', __('Content Upload Report'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Content Upload Report')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-cloud-upload">{{ __('Content Uploads') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Content Upload Report')" icon="ti ti-cloud-upload" />

    <div class="card-body">
        <p class="text-muted">
            <i class="ti ti-info-circle"></i>
            {{ __('Every lesson the catalogue holds — what was uploaded, where it lives, how much it weighs and whether the file is still on disk. Streamed video and content authored in place are listed too, but only uploads can be counted as missing.') }}
        </p>

        {{-- Summary tiles --}}
        <div class="row g-2 mb-3">
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="fs-10 text-uppercase text-muted">{{ __('Lessons') }}</div>
                    <div class="fs-18 fw-semibold">{{ number_format($summary['total']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="fs-10 text-uppercase text-muted">{{ __('Uploaded files') }}</div>
                    <div class="fs-18 fw-semibold">{{ number_format($summary['uploads']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="fs-10 text-uppercase text-muted">{{ __('Storage used') }}</div>
                    <div class="fs-18 fw-semibold">
                        {{ $summary['bytes'] > 0 ? round($summary['bytes'] / 1024 ** 3, 2).' GB' : '—' }}
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('backend.reports.content-uploads', array_merge(request()->query(), ['missing' => 1, 'page' => null])) }}"
                   class="d-block text-decoration-none">
                    <div class="border rounded p-2 h-100 {{ $filters['missing'] ? 'border-primary bg-light' : '' }}">
                        <div class="fs-10 text-uppercase text-muted">{{ __('Missing on disk') }}</div>
                        <div class="fs-18 fw-semibold {{ $summary['missing'] > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($summary['missing']) }}
                        </div>
                    </div>
                </a>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('backend.reports.content-uploads') }}" class="row g-2 mb-3">
            <div class="col-sm-6 col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control"
                           placeholder="{{ __('Lesson, module or path') }}…">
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
                <select name="type" class="form-select">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <select name="source" class="form-select">
                    <option value="">{{ __('All sources') }}</option>
                    @foreach ($sources as $source)
                        <option value="{{ $source }}" @selected($filters['source'] === $source)>{{ ucfirst($source) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex align-items-center">
                <div class="form-check">
                    <input type="checkbox" name="missing" value="1" id="missing" class="form-check-input"
                           @checked($filters['missing'])>
                    <label for="missing" class="form-check-label">{{ __('Missing only') }}</label>
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('course::text.search')</button>
                <a href="{{ route('backend.reports.content-uploads') }}" class="btn btn-white">@lang('course::text.reset')</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('backend.reports.content-uploads.export', request()->query()) }}"
                   class="btn btn-outline-success d-inline-flex align-items-center gap-1">
                    <i class="ti ti-file-spreadsheet"></i>{{ __('Export') }}
                </a>
            </div>
        </form>

        @if ($rows->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('No content matches these filters.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>@lang('course::text.course')</th>
                            <th>{{ __('Module') }}</th>
                            <th>{{ __('Lesson') }}</th>
                            <th class="text-center">{{ __('Type') }}</th>
                            <th class="text-center">{{ __('Source') }}</th>
                            <th class="text-center">{{ __('File') }}</th>
                            <th class="text-center">{{ __('Size') }}</th>
                            <th>{{ __('Uploaded') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row->module?->course?->title ?? '—' }}</td>
                                <td class="text-muted">{{ $row->module?->title ?? '—' }}</td>
                                <td>
                                    {{ $row->title }}
                                    @if ($row->is_upload && $row->storage_path)
                                        <div class="fs-10 text-muted text-truncate" style="max-width: 340px;"
                                             title="{{ $row->storage_disk }}:{{ $row->storage_path }}">
                                            {{ $row->storage_path }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center"><span class="badge bg-light text-dark">{{ $row->type }}</span></td>
                                <td class="text-center text-muted fs-12">{{ $row->source }}</td>
                                <td class="text-center">
                                    @if (! $row->is_upload)
                                        <span class="text-muted" title="{{ __('Not an uploaded file') }}">—</span>
                                    @elseif ($row->file_present)
                                        <i class="ti ti-check text-success"></i>
                                    @else
                                        <span class="badge bg-danger">{{ __('Missing') }}</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row->sizeForHumans() }}</td>
                                <td class="fs-12 text-muted">{{ $row->created_at?->format('d M Y') ?? '—' }}</td>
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
