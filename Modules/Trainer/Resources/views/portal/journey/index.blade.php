@extends('backend.layouts.app')

@section('title', __('Monitor Students'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Monitor Students')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-route">{{ __('Student Journey') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Student Journey')" icon="ti ti-route">
        <div class="ms-auto" style="max-width: 260px;">
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="ti ti-search"></i></span>
                <input type="text" id="journeySearch" class="form-control" placeholder="{{ __('Search') }}…" autocomplete="off">
            </div>
        </div>
    </x-backend.section-header>

    <div class="card-body">
        @if ($enrollments->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('No student enrollments found for your centers yet.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="journeyTable">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th>@lang('course::text.course')</th>
                            <th style="min-width: 180px;">{{ __('Progress') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">@lang('course::text.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enrollments as $e)
                            <tr data-search="{{ Str::lower(($e->student?->name ?? '').' '.($e->student?->enrollment_number ?? '').' '.($e->course?->title ?? '')) }}">
                                <td>
                                    <i class="ti ti-user me-1 text-muted"></i>{{ $e->student?->name ?? '—' }}
                                    @if ($e->student?->enrollment_number)
                                        <small class="text-muted">({{ $e->student->enrollment_number }})</small>
                                    @endif
                                </td>
                                <td>{{ $e->course?->title ?? '—' }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-{{ $e->progress_percent >= 100 ? 'success' : 'primary' }}"
                                                 style="width: {{ $e->progress_percent }}%"></div>
                                        </div>
                                        <small class="text-muted" style="min-width: 34px;">{{ $e->progress_percent }}%</small>
                                    </div>
                                    <small class="text-muted">{{ $e->modules_total }} {{ __('modules') }}</small>
                                </td>
                                <td class="text-center">{!! $e->status_label !!}</td>
                                <td class="text-end">
                                    <a href="{{ route('trainer.journey.show', $e->id) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                        <i class="ti ti-eye"></i>{{ __('View') }}
                                    </a>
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

@push('after-scripts')
<script type="module">
    const search = document.getElementById('journeySearch');
    const table = document.getElementById('journeyTable');
    if (search && table) {
        search.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach(tr => {
                tr.classList.toggle('d-none', !(tr.getAttribute('data-search') || '').includes(q));
            });
        });
    }
</script>
@endpush
