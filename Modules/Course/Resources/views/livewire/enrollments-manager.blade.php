<div wire:key="enrollments-manager-{{ $course->id }}">
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    <div class="card mt-3">
        <x-backend.section-header :title="__('course::text.enrolled_students')" icon="ti ti-users">
            @can('add_enrollments')
                @if ($availableStudents->isNotEmpty())
                    <button class="btn btn-success btn-sm" type="button" wire:click="$toggle('showEnroll')">
                        <i class="ti ti-user-plus"></i> @lang('course::text.enroll_student')
                    </button>
                @endif
            @endcan
        </x-backend.section-header>

        <div class="card-body">
            @can('add_enrollments')
                @if ($showEnroll && $availableStudents->isNotEmpty())
                    <div class="mb-4">
                        <div class="border rounded p-3 bg-light">
                            <form wire:submit="enroll">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-5">
                                        <label class="form-label">@lang('course::text.student')</label>
                                        {!! field_required('required') !!}
                                        <select wire:model="studentId" class="form-select @error('studentId') is-invalid @enderror">
                                            <option value="">{{ __('course::text.select_student') }}</option>
                                            @foreach ($availableStudents as $student)
                                                <option value="{{ $student->id }}">
                                                    {{ $student->name }}@if ($student->enrollment_number) ({{ $student->enrollment_number }})@endif
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('studentId')<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label">@lang('course::text.started_at')</label>
                                        <input type="date" wire:model="startedAt" class="form-control">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label">@lang('course::text.expires_at')</label>
                                        <input type="date" wire:model="expiresAt" class="form-control">
                                        @error('expiresAt')<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12 col-md-2 d-flex gap-2">
                                        <button type="submit" class="btn btn-primary btn-sm w-100" wire:loading.attr="disabled">
                                            <i class="ti ti-user-plus"></i> @lang('course::text.enroll')
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endcan

            @forelse($course->enrollments as $enrollment)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2 enroll-row"
                    wire:key="enroll-{{ $enrollment->id }}">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="enroll-avatar">{{ strtoupper(mb_substr($enrollment->student?->name ?? '?', 0, 1)) }}</span>
                        <div class="min-w-0">
                            <strong>{{ $enrollment->student?->name ?? '—' }}</strong>
                            @if ($enrollment->student?->enrollment_number)
                                <span class="badge bg-secondary ms-1">{{ $enrollment->student->enrollment_number }}</span>
                            @endif
                            {!! $enrollment->status_label !!}
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress" style="height:16px;width:120px;">
                            @php $pct = $enrollment->progressPercent(); @endphp
                            <div class="progress-bar bg-success" style="width: {{ $pct }}%;">{{ $pct }}%</div>
                        </div>
                        <a href="{{ route('backend.enrollments.show', $enrollment->id) }}" class="btn btn-info btn-sm"
                            title="@lang('course::text.view_progress')">
                            <i class="ti ti-eye"></i>
                        </a>
                        @can('delete_enrollments')
                            <button class="btn btn-outline-danger btn-sm" title="@lang('course::text.unenroll')"
                                wire:click="unenroll({{ $enrollment->id }})"
                                wire:confirm="{{ __('course::text.confirm_unenroll') }}">
                                <i class="ti ti-user-minus"></i>
                            </button>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="alert alert-info mb-0">
                    <i class="ti ti-info-circle"></i> @lang('course::text.no_enrollments')
                </div>
            @endforelse
        </div>
    </div>
</div>
