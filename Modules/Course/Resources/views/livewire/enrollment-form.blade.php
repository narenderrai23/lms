<div>
    <form wire:submit="save">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label">@lang('course::text.student')</label>
                {!! field_required('required') !!}
                <select wire:model.blur="student_id" class="form-select @error('student_id') is-invalid @enderror">
                    <option value="">{{ __('course::text.select_student') }}</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}">
                            {{ $student->name }}
                            @if($student->enrollment_number) ({{ $student->enrollment_number }}) @endif
                        </option>
                    @endforeach
                </select>
                @error('student_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label">@lang('course::text.course')</label>
                {!! field_required('required') !!}
                <select wire:model.blur="course_id" class="form-select @error('course_id') is-invalid @enderror">
                    <option value="">{{ __('course::text.select_course') }}</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}">
                            {{ $course->title }}
                        </option>
                    @endforeach
                </select>
                @error('course_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">@lang('course::text.started_at')</label>
                <input type="date" wire:model.blur="started_at"
                       class="form-control @error('started_at') is-invalid @enderror">
                @error('started_at') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">@lang('course::text.expires_at')</label>
                <input type="date" wire:model.blur="expires_at"
                       class="form-control @error('expires_at') is-invalid @enderror">
                @error('expires_at') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">@lang('course::text.status')</label>
                {!! field_required('required') !!}
                <select wire:model.blur="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}">
                            {{ __('course::text.status_' . strtolower($label)) }}
                        </option>
                    @endforeach
                </select>
                @error('status') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                    <i class="ti ti-device-floppy"></i> @lang('course::text.enroll_student')
                </button>
            </div>
        </div>
    </form>
</div>
