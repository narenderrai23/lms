{{--
    Shared FAQ add/edit fields for the FaqManager. Bound to the component's
    question / answer / releaseDay properties.

    Params:
      $submitAction — Livewire action to call on submit (saveFaq|updateFaq)
--}}
<form wire:submit="{{ $submitAction }}">
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label">@lang('course::text.faq_question')</label>
            {!! field_required('required') !!}
            <input type="text" wire:model="question"
                class="form-control @error('question') is-invalid @enderror"
                placeholder="{{ __('course::text.faq_question_placeholder') }}">
            @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label">@lang('course::text.faq_answer')</label>
            {!! field_required('required') !!}
            <textarea wire:model="answer" rows="5"
                class="form-control @error('answer') is-invalid @enderror"></textarea>
            <small class="text-muted">@lang('course::text.faq_answer_hint')</small>
            @error('answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">@lang('course::text.release_day')</label>
            <input type="number" min="1" wire:model="releaseDay"
                class="form-control @error('releaseDay') is-invalid @enderror">
            @error('releaseDay')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled"
                wire:target="{{ $submitAction }}">
                <i class="ti ti-device-floppy"></i> @lang('course::text.save_faq')
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="cancelForm">
                {{ __('Cancel') }}
            </button>
        </div>
    </div>
</form>
