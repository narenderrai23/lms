@extends('backend.layouts.app')

@section('title', __('course::text.manage_modules'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.manage_modules')">
        <x-backend.breadcrumb-item route="{{ route('backend.home') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.module-unlocks.index') }}">{{ __('course::text.module_unlocks') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-lock-open">{{ $enrollment->student?->name }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('course::text.manage_modules')" icon="ti ti-lock-open">
        <a href="{{ route('backend.module-unlocks.index') }}" class="btn btn-sm btn-white d-inline-flex align-items-center gap-1">
            <i class="ti ti-arrow-left"></i>@lang('course::text.back_to_list')
        </a>
    </x-backend.section-header>

    <div class="card-body">
        {{-- Student + course summary --}}
        <div class="d-flex flex-wrap gap-4 mb-4">
            <div>
                <div class="text-muted small">@lang('course::text.student')</div>
                <div class="fw-semibold">
                    <i class="ti ti-user me-1 text-muted"></i>{{ $enrollment->student?->name ?? '—' }}
                    @if ($enrollment->student?->enrollment_number)
                        <small class="text-muted">({{ $enrollment->student->enrollment_number }})</small>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-muted small">@lang('course::text.center')</div>
                <div class="fw-semibold"><i class="ti ti-building me-1 text-muted"></i>{{ $enrollment->student?->center?->name ?? '—' }}</div>
            </div>
            <div>
                <div class="text-muted small">@lang('course::text.course')</div>
                <div class="fw-semibold"><i class="ti ti-book me-1 text-muted"></i>{{ $enrollment->course?->title ?? '—' }}</div>
            </div>
        </div>

        <div class="alert alert-danger d-none mb-3" id="moduleUnlockError"></div>

        <div class="table-responsive">
            <table id="datatable" class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:3rem;">#</th>
                        <th>@lang('course::text.module_progress')</th>
                        <th class="text-center">@lang('course::text.unlocked')</th>
                        <th class="text-center" style="width:10rem;">@lang('course::text.manual_unlock')</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('after-scripts')
    @include('backend.includes.datatable')
    <script type="module">
        const table = initDataTable('#datatable', {
            ajax: '{{ route('backend.module-unlocks.index_data', $enrollment->id) }}',
            serverSide: false,
            searching: false,
            paging: false,
            info: false,
            order: [[0, 'asc']],
            columns: [
                { data: 'position', name: 'position' },
                { data: 'title_label', name: 'title_label', orderable: false, searchable: false },
                { data: 'unlocked_label', name: 'unlocked_label', orderable: false, searchable: false, className: 'text-center' },
                { data: 'manual_unlock', name: 'manual_unlock', orderable: false, searchable: false, className: 'text-center' },
            ],
        });

        const errorBox = document.getElementById('moduleUnlockError');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // Delegated on the table body: DataTables redraws rows on every reload,
        // so a switch bound at init time would go stale after the first toggle.
        document.querySelector('#datatable').addEventListener('change', function (e) {
            const input = e.target.closest('.module-unlock-switch');
            if (!input) return;

            errorBox.classList.add('d-none');
            input.disabled = true;
            const unlock = input.checked ? '1' : '0';

            fetch('{{ route('backend.module-unlocks.toggle', $enrollment->id) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ course_module_id: input.dataset.moduleId, unlock }),
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('{{ __('Could not save the manual unlock.') }}');
                    return res.json();
                })
                .then(function () {
                    table.ajax.reload(null, false);
                })
                .catch(function (err) {
                    input.checked = !input.checked; // revert the optimistic flip
                    errorBox.textContent = err.message;
                    errorBox.classList.remove('d-none');
                })
                .finally(function () {
                    input.disabled = false;
                });
        });
    </script>
@endpush
