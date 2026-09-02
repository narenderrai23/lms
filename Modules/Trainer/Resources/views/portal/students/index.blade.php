@extends('backend.layouts.app')

@section('title', __('Students'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Students')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-users">{{ __('Students') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Students')" icon="ti ti-users">
        <div class="d-flex align-items-center gap-2 ms-auto flex-wrap">
            <span class="badge bg-primary-subtle text-primary">{{ $students->count() }} {{ __('students') }}</span>

            @if ($centers->count() > 1)
                <select class="form-select form-select-sm" style="width:auto;"
                        onchange="window.location = this.value">
                    <option value="{{ route('trainer.students.index') }}" @selected(! $filterCenter)>{{ __('All centers') }}</option>
                    @foreach ($centers as $c)
                        <option value="{{ route('trainer.students.index', ['center' => $c->id]) }}" @selected($filterCenter === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            @endif

            <div class="input-group input-group-sm" style="max-width: 220px;">
                <span class="input-group-text"><i class="ti ti-search"></i></span>
                <input type="text" id="studentSearch" class="form-control" placeholder="{{ __('Search') }}…" autocomplete="off">
            </div>
        </div>
    </x-backend.section-header>

    <div class="card-body">
        @if ($students->isEmpty())
            <div class="alert alert-light border mb-0">
                <i class="ti ti-info-circle"></i> {{ __('No students found for your centers.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="studentsTable">
                    <thead>
                        <tr>
                            <th>@lang('course::text.student')</th>
                            <th>{{ __('Enrollment No.') }}</th>
                            <th>{{ __('Center') }}</th>
                            <th>{{ __('Contact') }}</th>
                            <th>{{ __('Courses') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr data-search="{{ Str::lower($student->name.' '.$student->enrollment_number.' '.$student->email.' '.$student->mobile.' '.($student->center?->name ?? '')) }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ asset($student->avatar ?: 'img/default-avatar.jpg') }}" alt="" width="30" height="30" class="rounded-circle object-fit-cover">
                                        <span>{{ $student->name }}</span>
                                    </div>
                                </td>
                                <td>@if($student->enrollment_number)<code>{{ $student->enrollment_number }}</code>@else <span class="text-muted">—</span>@endif</td>
                                <td>
                                    {{ $student->center?->name ?? '—' }}
                                    @if ($student->center?->code)<small class="text-muted d-block">{{ $student->center->code }}</small>@endif
                                </td>
                                <td>
                                    @if ($student->mobile)<div class="small"><i class="ti ti-phone me-1 text-muted"></i>{{ $student->mobile }}</div>@endif
                                    @if ($student->email)<div class="small"><i class="ti ti-mail me-1 text-muted"></i>{{ $student->email }}</div>@endif
                                    @if (! $student->email && ! $student->mobile)<span class="text-muted">—</span>@endif
                                </td>
                                <td>
                                    @forelse ($student->courses as $course)
                                        <span class="badge bg-secondary-subtle text-secondary mb-1">{{ $course->title }}</span>
                                    @empty
                                        <span class="text-muted small">{{ __('No courses') }}</span>
                                    @endforelse
                                </td>
                                <td class="text-center">{!! $student->status_label !!}</td>
                                <td class="text-end">
                                    {{-- One-click login into the student's own portal, in a new tab.
                                         Handled by the shared magic-link modal script below; the
                                         trainer's own session here is untouched. Inactive students
                                         cannot be signed in, so the button is simply not offered. --}}
                                    @if ((int) $student->status === 1)
                                        <button
                                            type="button"
                                            class="btn btn-outline-success btn-sm magic-link-login-btn"
                                            data-generate-url="{{ route('trainer.students.login-link', $student->id) }}"
                                            data-login-url="{{ route('magic-link.complete', ['type' => 'student', 'id' => $student->id]) }}"
                                            data-name="{{ $student->name }}"
                                            title="{{ __('Login as this student') }}"
                                            aria-label="{{ __('Login as this student') }}"
                                        >
                                            <i class="ti ti-login-2" aria-hidden="true"></i>
                                        </button>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div id="studentsEmpty" class="alert alert-light border mt-3 d-none">
                <i class="ti ti-search-off"></i> {{ __('No students match your search.') }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('after-scripts')
@include('backend.includes.magic_link_modal')
<script type="module">
    const search = document.getElementById('studentSearch');
    const table = document.getElementById('studentsTable');
    const emptyMsg = document.getElementById('studentsEmpty');
    if (search && table) {
        search.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            let visible = 0;
            table.querySelectorAll('tbody tr').forEach(tr => {
                const match = (tr.getAttribute('data-search') || '').includes(q);
                tr.classList.toggle('d-none', !match);
                if (match) visible++;
            });
            if (emptyMsg) emptyMsg.classList.toggle('d-none', visible !== 0);
        });
    }
</script>
@endpush
