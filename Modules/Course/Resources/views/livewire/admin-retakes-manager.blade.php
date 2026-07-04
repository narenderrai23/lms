<div class="lms-admin-retakes" wire:key="admin-retakes">

    {{-- Inline feedback (the layout flash include does not re-render on an in-place update) --}}
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert"
            wire:key="notice-{{ $notice }}">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)" aria-label="Close"></button>
        </div>
    @endif

    <div class="card">
        <x-backend.section-header :title="__('course::text.assessment_retakes')" icon="ti ti-refresh">
            <div class="ms-auto" style="max-width: 260px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" wire:model.live.debounce.400ms="search" class="form-control"
                        placeholder="{{ __('course::text.search_students') }}…" autocomplete="off">
                </div>
            </div>
        </x-backend.section-header>

        <div class="card-body">
            <p class="text-muted">
                <i class="ti ti-info-circle"></i> {{ __('course::text.retakes_admin_help') }}
            </p>

            @if ($this->rows->isEmpty())
                <div class="alert alert-light border mb-0">
                    <i class="ti ti-info-circle"></i>
                    {{ $search !== '' ? __('course::text.no_students_match') : __('course::text.no_students_with_tests') }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>@lang('course::text.student')</th>
                                <th class="text-center">@lang('course::text.available_tests')</th>
                                <th class="text-center">@lang('course::text.pending_retakes')</th>
                                <th class="text-end">@lang('course::text.action')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->rows as $row)
                                <tr wire:key="student-{{ $row['id'] }}"
                                    @class(['table-active' => $managingStudentId === $row['id']])>
                                    <td>
                                        <i class="ti ti-user me-1 text-muted"></i>{{ $row['name'] }}
                                        @if ($row['enrollment_number'])
                                            <small class="text-muted">({{ $row['enrollment_number'] }})</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">{{ $row['tests'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if ($row['pending'] > 0)
                                            <span class="badge bg-warning text-dark">{{ $row['pending'] }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if ($managingStudentId === $row['id'])
                                            <button type="button"
                                                class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"
                                                wire:click="closeManage">
                                                <i class="ti ti-x"></i>{{ __('Close') }}
                                            </button>
                                        @else
                                            <button type="button"
                                                class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                                                wire:click="manage({{ $row['id'] }})">
                                                <i class="ti ti-refresh"></i>@lang('course::text.manage_retakes')
                                            </button>
                                        @endif
                                    </td>
                                </tr>

                                {{-- Inline manage panel for the selected student --}}
                                @if ($managingStudentId === $row['id'] && $this->managed)
                                    <tr wire:key="manage-{{ $row['id'] }}" class="bg-body-tertiary">
                                        <td colspan="4" class="p-3">
                                            {{-- Grant a retake to this student --}}
                                            @can('edit_courses')
                                                <form wire:submit="grant" class="row g-2 align-items-end mb-3">
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label text-muted mb-1">@lang('course::text.assessment_test')</label>
                                                        <select wire:model="gQuizId"
                                                            class="form-select form-select-sm @error('gQuizId') is-invalid @enderror">
                                                            <option value="">{{ __('Select') }}…</option>
                                                            @foreach ($this->managed['quizzes'] as $quiz)
                                                                <option value="{{ $quiz['id'] }}">{{ $quiz['label'] }}</option>
                                                            @endforeach
                                                        </select>
                                                        @error('gQuizId')<div class="text-danger small">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="col-12 col-md-4">
                                                        <label class="form-label text-muted mb-1">@lang('course::text.note')
                                                            <span class="text-muted">({{ __('course::text.optional') }})</span></label>
                                                        <input type="text" wire:model="gNote" maxlength="255"
                                                            class="form-control form-control-sm"
                                                            placeholder="@lang('course::text.retake_note_ph')">
                                                    </div>
                                                    <div class="col-12 col-md-2">
                                                        <button type="submit"
                                                            class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1"
                                                            wire:loading.attr="disabled" wire:target="grant">
                                                            <i class="ti ti-plus"></i>@lang('course::text.grant')
                                                        </button>
                                                    </div>
                                                </form>
                                            @endcan

                                            {{-- This student's retake history --}}
                                            <div class="fw-semibold small mb-2">
                                                <i class="ti ti-history"></i> @lang('course::text.retake_history')
                                            </div>
                                            @if ($this->managed['grants']->isEmpty())
                                                <div class="text-muted small">@lang('course::text.no_retakes_for_student')</div>
                                            @else
                                                <div class="list-group">
                                                    @foreach ($this->managed['grants'] as $grant)
                                                        <div class="list-group-item d-flex justify-content-between align-items-start gap-2 py-2"
                                                            wire:key="grant-{{ $grant->id }}">
                                                            <div class="min-w-0">
                                                                <div class="fw-semibold">{{ $grant->quiz?->title ?? '—' }}</div>
                                                                @if ($grant->quiz?->course?->title)
                                                                    <small class="text-muted d-block">{{ $grant->quiz->course->title }}</small>
                                                                @endif
                                                                <small class="text-muted d-block mt-1">
                                                                    <span class="badge bg-{{ $grant->granted_by_type === 'trainer' ? 'info' : 'secondary' }}">{{ ucfirst($grant->granted_by_type) }}</span>
                                                                    {{ $grant->granted_by_name }}
                                                                    · @lang('course::text.granted_on'): {{ $grant->created_at?->format('d M Y, g:i A') }}
                                                                </small>
                                                                @if ($grant->note)
                                                                    <small class="d-block mt-1">
                                                                        <i class="ti ti-message-2 me-1 text-muted"></i>{{ $grant->note }}
                                                                    </small>
                                                                @endif
                                                            </div>
                                                            <div class="flex-shrink-0 text-end">
                                                                @if ($grant->isConsumed())
                                                                    <span class="badge bg-success"
                                                                        title="{{ $grant->consumed_at?->format('d M Y, g:i A') }}">
                                                                        <i class="ti ti-check"></i> @lang('course::text.used_badge')
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle mb-1 d-inline-block">
                                                                        <i class="ti ti-clock"></i> @lang('course::text.pending_badge')
                                                                    </span>
                                                                    @can('edit_courses')
                                                                        <div>
                                                                            <button type="button"
                                                                                class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                                                                wire:click="revoke({{ $grant->id }})"
                                                                                wire:confirm="{{ __('course::text.confirm_revoke_retake') }}">
                                                                                <i class="ti ti-x"></i>@lang('course::text.revoke')
                                                                            </button>
                                                                        </div>
                                                                    @endcan
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
