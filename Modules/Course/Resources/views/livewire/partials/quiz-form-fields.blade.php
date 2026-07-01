{{--
    Shared quiz add/edit fields for the Livewire assessments manager.
    Params: $submitAction (saveQuiz|updateQuiz), $moduleOptions (Collection)
--}}
<form wire:submit="{{ $submitAction }}">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.quiz_title')</label>
            {!! field_required('required') !!}
            <input type="text" wire:model="qTitle" class="form-control form-control-sm @error('qTitle') is-invalid @enderror">
            @error('qTitle')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.scope')</label>
            <select wire:model="qModuleId" class="form-select form-select-sm">
                <option value="">@lang('course::text.no_module_scope')</option>
                @foreach ($moduleOptions as $opt)
                    <option value="{{ $opt->id }}">{{ $opt->position }}. {{ $opt->title }}</option>
                @endforeach
            </select>
            @error('qModuleId')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.pass_mark')</label>
            {!! field_required('required') !!}
            <div class="input-group input-group-sm">
                <input type="number" wire:model="qPass" class="form-control" min="0" max="100">
                <span class="input-group-text">%</span>
            </div>
            @error('qPass')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.questions_per_attempt_field')</label>
            <input type="number" wire:model="qQuestionCount" class="form-control form-control-sm" min="1"
                placeholder="@lang('course::text.all_questions')">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.time_limit_minutes_field')</label>
            <input type="number" wire:model="qTimeLimit" class="form-control form-control-sm" min="1" max="1440" placeholder="—">
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label">@lang('course::text.quiz_instructions')
                <span class="text-muted">({{ __('optional') }})</span></label>
            <textarea wire:model="qInstructions" rows="2" class="form-control form-control-sm"></textarea>
        </div>
        <div class="col-12 col-md-6">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" wire:model="qPublished" id="q-pub-{{ $submitAction }}">
                <label class="form-check-label" for="q-pub-{{ $submitAction }}">@lang('course::text.publish_quiz')</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" wire:model="qShuffleQ" id="q-shq-{{ $submitAction }}">
                <label class="form-check-label" for="q-shq-{{ $submitAction }}">@lang('course::text.shuffle_questions')</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" wire:model="qShuffleO" id="q-sho-{{ $submitAction }}">
                <label class="form-check-label" for="q-sho-{{ $submitAction }}">@lang('course::text.shuffle_options')</label>
            </div>
        </div>

        <div class="col-12 mt-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                <i class="ti ti-device-floppy"></i> @lang('course::text.save_assessment_test')
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="cancelQuizForm">{{ __('Cancel') }}</button>
        </div>
    </div>
</form>
