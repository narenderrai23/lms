{{--
    Per-question translations panel for the Livewire question manager. Lists each
    configured target language with its status, an inline edit form (one open at
    a time, driven by $txQuestionId/$txLocale), and re-translate actions.

    @param \Modules\Assessment\Models\AssessmentQuestion $question
--}}
@php
    $locales = (array) config('assessment.translation.locales', []);
    $names = \Modules\Student\Models\Student::LANGUAGES;
    $badge = [
        'done'    => ['bg-success-subtle text-success', 'ti-circle-check', __('course::text.translation_done')],
        'edited'  => ['bg-info-subtle text-info', 'ti-pencil', __('course::text.translation_edited')],
        'failed'  => ['bg-danger-subtle text-danger', 'ti-alert-triangle', __('course::text.translation_failed')],
        'pending' => ['bg-secondary-subtle text-secondary', 'ti-clock', __('course::text.translation_pending')],
    ];
    $correct = strtoupper((string) $question->correct_option);
@endphp

@if (! empty($locales))
    <div class="qbank-i18n border-top mt-3 pt-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <span class="small fw-semibold text-muted">
                <i class="ti ti-language"></i> @lang('course::text.translations')
            </span>
            <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                wire:click="retranslate({{ $question->id }})"
                wire:confirm="{{ __('course::text.retranslate_all') }}?"
                wire:loading.attr="disabled" wire:target="retranslate({{ $question->id }})">
                <span wire:loading.remove wire:target="retranslate({{ $question->id }})"><i class="ti ti-refresh"></i> @lang('course::text.retranslate_all')</span>
                <span wire:loading wire:target="retranslate({{ $question->id }})"><span class="spinner-border spinner-border-sm"></span> @lang('course::text.retranslate_all')</span>
            </button>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @foreach ($locales as $loc)
                @php
                    $t = $question->translationFor($loc);
                    $state = ! $t ? 'pending' : ($t->edited_by_admin ? 'edited' : ($t->status ?: 'pending'));
                    [$cls, $icon, $label] = $badge[$state] ?? $badge['pending'];
                @endphp
                <button type="button" class="btn btn-sm {{ $cls }} border d-inline-flex align-items-center gap-1"
                    wire:click="startEditTranslation({{ $question->id }}, '{{ $loc }}')">
                    <i class="ti {{ $icon }}"></i>
                    <strong>{{ $names[$loc] ?? strtoupper($loc) }}</strong>
                    <span class="opacity-75">· {{ $label }}</span>
                </button>
            @endforeach
        </div>

        {{-- Inline edit for the currently-open (question, locale) --}}
        @if ($txQuestionId === $question->id && $txLocale)
            <div class="border rounded-3 p-3 bg-light mt-2" wire:key="tx-edit-{{ $question->id }}-{{ $txLocale }}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold">{{ $names[$txLocale] ?? strtoupper($txLocale) }}</span>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                            wire:click="retranslate({{ $question->id }}, '{{ $txLocale }}')"
                            wire:loading.attr="disabled" wire:target="retranslate({{ $question->id }}, '{{ $txLocale }}')">
                            <span wire:loading.remove wire:target="retranslate({{ $question->id }}, '{{ $txLocale }}')"><i class="ti ti-refresh"></i> @lang('course::text.retranslate')</span>
                            <span wire:loading wire:target="retranslate({{ $question->id }}, '{{ $txLocale }}')"><span class="spinner-border spinner-border-sm"></span> @lang('course::text.retranslate')</span>
                        </button>
                        <button type="button" class="btn-close" wire:click="cancelTranslation"></button>
                    </div>
                </div>

                <form wire:submit="saveTranslation">
                    <div class="mb-2">
                        <label class="form-label mb-1">@lang('course::text.question_text')</label>
                        <textarea wire:model="txQuestion" rows="2" class="form-control form-control-sm @error('txQuestion') is-invalid @enderror"></textarea>
                        @error('txQuestion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-2">
                        @foreach (['A' => 'txOptionA', 'B' => 'txOptionB', 'C' => 'txOptionC', 'D' => 'txOptionD'] as $letter => $prop)
                            <div class="col-12 col-md-6">
                                <label class="form-label mb-1">
                                    @lang('course::text.option') {{ $letter }}
                                    @if ($letter === $correct)
                                        <i class="ti ti-circle-check-filled text-success" title="@lang('course::text.correct_answer')"></i>
                                    @endif
                                </label>
                                <input type="text" wire:model="{{ $prop }}" class="form-control form-control-sm @error($prop) is-invalid @enderror">
                                @error($prop) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-2">
                        <label class="form-label mb-1">@lang('course::text.explanation')
                            <span class="text-muted">({{ __('optional') }})</span></label>
                        <textarea wire:model="txExplanation" rows="2" class="form-control form-control-sm"></textarea>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <small class="text-muted"><i class="ti ti-info-circle"></i> @lang('course::text.translation_edit_hint')</small>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="ti ti-device-floppy"></i> @lang('course::text.save_translation')
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endif
