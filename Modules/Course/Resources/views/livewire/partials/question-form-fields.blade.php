{{--
    Shared question form for the Livewire question manager — used by the
    "Add Question" card and each per-row inline "Edit" form. Bound to the
    component's flat field properties.

    @param string $submitAction  'saveQuestion' or 'updateQuestion'
--}}
<form wire:submit="{{ $submitAction }}">
    <div class="mb-2">
        <label class="form-label">@lang('course::text.question_text')</label>
        {!! field_required('required') !!}
        <textarea wire:model="question" rows="2" class="form-control form-control-sm @error('question') is-invalid @enderror"></textarea>
        @error('question') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row g-2">
        @foreach (['A' => 'optionA', 'B' => 'optionB', 'C' => 'optionC', 'D' => 'optionD'] as $letter => $prop)
            <div class="col-12 col-md-6">
                <label class="form-label mb-1">@lang('course::text.option') {{ $letter }}</label>
                {!! field_required('required') !!}
                <div class="input-group input-group-sm">
                    <div class="input-group-text">
                        <input type="radio" class="form-check-input mt-0" wire:model="correctOption"
                            value="{{ $letter }}" title="@lang('course::text.correct_answer')">
                    </div>
                    <input type="text" wire:model="{{ $prop }}" class="form-control @error($prop) is-invalid @enderror">
                </div>
                @error($prop) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
        @endforeach
    </div>
    @error('correctOption') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    <small class="text-muted d-block mt-1"><i class="ti ti-info-circle"></i> @lang('course::text.correct_answer'):
        @lang('course::text.option') ◉</small>

    <div class="row g-2 mt-1">
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.topic')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <input type="text" wire:model="topic" maxlength="255" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.difficulty')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <select wire:model="difficulty" class="form-select form-select-sm">
                <option value="">—</option>
                <option value="E">@lang('course::text.difficulty_e')</option>
                <option value="M">@lang('course::text.difficulty_m')</option>
                <option value="H">@lang('course::text.difficulty_h')</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label">@lang('course::text.explanation')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <textarea wire:model="explanation" rows="2" class="form-control form-control-sm"></textarea>
        </div>
    </div>

    <div class="mt-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled" wire:target="{{ $submitAction }}">
            <span wire:loading.remove wire:target="{{ $submitAction }}">
                <i class="ti ti-device-floppy"></i> @lang('course::text.save_question')
            </span>
            <span wire:loading wire:target="{{ $submitAction }}">
                <span class="spinner-border spinner-border-sm"></span> @lang('course::text.save_question')
            </span>
        </button>
        <button type="button" class="btn btn-light btn-sm" wire:click="cancelForm" wire:loading.attr="disabled" wire:target="{{ $submitAction }}">@lang('Cancel')</button>
    </div>
</form>
