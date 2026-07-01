<div wire:key="retakes-manager-{{ $course->id }}">
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    <div class="card mt-3">
        <x-backend.section-header :title="__('course::text.retake_assignments')" icon="ti ti-refresh" />

        <div class="card-body">
            @can('edit_courses')
                @if ($course->enrollments->isNotEmpty())
                    <form wire:submit="grant" class="row g-2 align-items-end mb-4">
                        <div class="col-12 col-md-4">
                            <label class="form-label text-muted">@lang('course::text.assessment_test')</label>
                            <select wire:model="quizId" class="form-select form-select-sm @error('quizId') is-invalid @enderror">
                                <option value="">{{ __('Select') }}…</option>
                                @foreach ($course->quizzes->sortBy('course_module_id') as $q)
                                    <option value="{{ $q->id }}">{{ $q->title }}</option>
                                @endforeach
                            </select>
                            @error('quizId')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label text-muted">@lang('course::text.student')</label>
                            <select wire:model="gStudentId" class="form-select form-select-sm @error('gStudentId') is-invalid @enderror">
                                <option value="">{{ __('Select') }}…</option>
                                @foreach ($course->enrollments->sortBy(fn ($e) => $e->student?->name) as $enrollment)
                                    @if ($enrollment->student)
                                        <option value="{{ $enrollment->student->id }}">
                                            {{ $enrollment->student->name }}@if ($enrollment->student->enrollment_number) ({{ $enrollment->student->enrollment_number }})@endif
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @error('gStudentId')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label text-muted">@lang('course::text.note')
                                <span class="text-muted">({{ __('optional') }})</span></label>
                            <input type="text" wire:model="gNote" maxlength="255" class="form-control form-control-sm"
                                placeholder="@lang('course::text.retake_note_ph')">
                        </div>
                        <div class="col-12 col-md-1">
                            <button type="submit" class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1"
                                wire:loading.attr="disabled">
                                <i class="ti ti-plus"></i>@lang('course::text.grant')
                            </button>
                        </div>
                    </form>
                @endif
            @endcan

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
                                <tr wire:key="grant-{{ $grant->id }}">
                                    <td>
                                        <i class="ti ti-user me-1 text-muted"></i>{{ $grant->student?->name ?? '—' }}
                                        @if ($grant->student?->enrollment_number)
                                            <small class="text-muted">({{ $grant->student->enrollment_number }})</small>
                                        @endif
                                    </td>
                                    <td>{{ $grant->quiz?->title ?? '—' }}</td>
                                    <td>
                                        <span class="badge bg-{{ $grant->granted_by_type === 'trainer' ? 'info' : 'secondary' }}">{{ ucfirst($grant->granted_by_type) }}</span>
                                        {{ $grant->granted_by_name }}
                                        @if ($grant->note)
                                            <i class="ti ti-message-2 ms-1 text-muted" title="{{ $grant->note }}"></i>
                                        @endif
                                    </td>
                                    <td>{{ $grant->created_at?->format('d M Y, g:i A') }}</td>
                                    <td class="text-end">
                                        @can('edit_courses')
                                            <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                                wire:click="revoke({{ $grant->id }})"
                                                wire:confirm="{{ __('course::text.confirm_revoke_retake') }}">
                                                <i class="ti ti-x"></i>@lang('course::text.revoke')
                                            </button>
                                        @endcan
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
