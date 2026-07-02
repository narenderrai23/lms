@php
    $questions = $quiz->questions;
    $total = $questions->count();
    $perAttempt = $quiz->question_count ? min($quiz->question_count, $total) : $total;
    // Translation is offered only when it's enabled and target locales are configured.
    $canTranslate = config('assessment.translation.enabled', true)
        && count((array) config('assessment.translation.locales', [])) > 0;
    $tiles = [
        ['label' => __('course::text.total_questions'), 'value' => $total, 'icon' => 'ti ti-help-circle', 'accent' => '#6366f1', 'bg' => '#eef2ff'],
        ['label' => __('course::text.per_attempt'), 'value' => $perAttempt, 'icon' => 'ti ti-dice', 'accent' => '#f97316', 'bg' => '#fff7ed'],
        ['label' => __('course::text.pass_mark'), 'value' => $quiz->pass_percentage . '%', 'icon' => 'ti ti-target', 'accent' => '#10b981', 'bg' => '#ecfdf5'],
        ['label' => __('course::text.time_limit'), 'value' => $quiz->time_limit_minutes ? $quiz->time_limit_minutes . ' ' . __('course::text.minutes') : '—', 'icon' => 'ti ti-clock', 'accent' => '#06b6d4', 'bg' => '#ecfeff'],
    ];
@endphp

<div wire:key="questions-manager-{{ $quiz->id }}">
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2 mt-3" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    {{-- Translation (or other) error shown in a popup. Auto-opens when the
         component dispatches 'translation-error'; wire:ignore.self lets Bootstrap
         own the show/backdrop state while Livewire still refreshes the message. --}}
    <div class="modal fade" id="qbankErrorModal" tabindex="-1" aria-labelledby="qbankErrorModalLabel"
        aria-hidden="true" wire:ignore.self
        x-data
        x-on:translation-error.window="window.bootstrap && window.bootstrap.Modal.getOrCreateInstance($el).show()">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger-subtle">
                    <h5 class="modal-title text-danger d-flex align-items-center gap-2" id="qbankErrorModalLabel">
                        <i class="ti ti-alert-triangle"></i> @lang('course::text.translation_failed_title')
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">{{ $error }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">@lang('Close')</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Quiz hero ──────────────────────────────────────────────────── --}}
    <div class="card overflow-hidden mt-3 qbank-hero">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="min-w-0">
                <span class="badge bg-white text-dark mb-2">
                    <i class="ti ti-clipboard-check"></i>
                    {{ $quiz->module ? $quiz->module->position . '. ' . $quiz->module->title : __('course::text.course_level') }}
                </span>
                <h4 class="text-white mb-0 text-truncate">{{ $quiz->title }}</h4>
                <small class="text-white-50">{{ $course->title }}</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('backend.courses.show', $course->id) }}#tab-assessments" class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                    <i class="ti ti-arrow-back-up"></i> @lang('course::text.back_to_course')
                </a>
                <button class="btn btn-light d-inline-flex align-items-center gap-1" type="button" wire:click="startAdd">
                    <i class="ti ti-plus"></i> @lang('course::text.add_question')
                </button>
                <button class="btn btn-outline-light d-inline-flex align-items-center gap-1" type="button" wire:click="startImport">
                    <i class="ti ti-file-upload"></i> @lang('course::text.import_questions')
                </button>
                @if ($total > 0 && $canTranslate)
                    <button class="btn btn-outline-light d-inline-flex align-items-center gap-1" type="button"
                        wire:click="retranslateAll"
                        wire:confirm="{{ __('course::text.translate_all_confirm') }}"
                        wire:loading.attr="disabled" wire:target="retranslateAll">
                        <span wire:loading.remove wire:target="retranslateAll">
                            <i class="ti ti-language"></i> @lang('course::text.translate_all')
                        </span>
                        <span wire:loading wire:target="retranslateAll">
                            <span class="spinner-border spinner-border-sm"></span> @lang('course::text.translate_all')
                        </span>
                    </button>
                @endif
                @if ($total > 0)
                    <a href="{{ route('backend.courses.quizzes.questions.export', [$course->id, $quiz->id]) }}"
                        class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-file-download"></i> @lang('course::text.export_questions')
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Stat tiles ─────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-3">
        @foreach ($tiles as $tile)
            <div class="col-6 col-lg-3">
                <div class="card h-100 mb-0">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded"
                            style="width:46px;height:46px;background:{{ $tile['bg'] }};color:{{ $tile['accent'] }};">
                            <i class="{{ $tile['icon'] }}"></i>
                        </span>
                        <span class="lh-sm">
                            <strong class="d-block">{{ $tile['value'] }}</strong>
                            <small class="text-muted">{{ $tile['label'] }}</small>
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Add question ───────────────────────────────────────────────── --}}
    @if ($showAddForm && ! $editingQuestionId)
        <div class="card border-success mb-3">
            <div class="card-header bg-success-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-success"><i class="ti ti-plus"></i> @lang('course::text.add_question')</h6>
                <button type="button" class="btn-close" wire:click="cancelForm"></button>
            </div>
            <div class="card-body">
                @include('course::livewire.partials.question-form-fields', ['submitAction' => 'saveQuestion'])
            </div>
        </div>
    @endif

    {{-- ── Import questions (Excel / CSV) ─────────────────────────────── --}}
    @if ($showImportForm)
        <div class="card border-primary mb-3">
            <div class="card-header bg-primary-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> @lang('course::text.import_questions_title')</h6>
                <button type="button" class="btn-close" wire:click="cancelImport"></button>
            </div>
            <div class="card-body">
                @if (! empty($importErrors))
                    <div class="alert alert-danger">
                        <p class="fw-semibold mb-2"><i class="ti ti-alert-triangle me-1"></i>@lang('course::text.import_failed_heading')</p>
                        <ul class="mb-0 ps-3">
                            @foreach ($importErrors as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form wire:submit="import">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md">
                            <label class="form-label" for="import-file">@lang('course::text.import_file')</label>
                            <input type="file" wire:model="importFile" id="import-file"
                                accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                class="form-control @error('importFile') is-invalid @enderror" required>
                            @error('importFile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-auto">
                            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1" wire:loading.attr="disabled" wire:target="import,importFile">
                                <span wire:loading.remove wire:target="import,importFile"><i class="ti ti-upload"></i> @lang('course::text.import_button')</span>
                                <span wire:loading wire:target="import,importFile"><span class="spinner-border spinner-border-sm"></span> @lang('course::text.import_button')</span>
                            </button>
                        </div>
                    </div>
                </form>

                <div class="border rounded-3 bg-light p-3 mt-3 small text-muted">
                    <p class="mb-1">{{ __('course::text.import_help_intro') }}</p>
                    <p class="mb-1">{{ __('course::text.import_help_required') }}</p>
                    <p class="mb-1">{{ __('course::text.import_help_optional') }}</p>
                    <p class="mb-2">{{ __('course::text.import_help_atomic') }}</p>
                    <a href="{{ route('backend.courses.quizzes.questions.import-template', [$course->id, $quiz->id]) }}"
                        class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="ti ti-download"></i> @lang('course::text.import_download_template')
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ── Question list ──────────────────────────────────────────────── --}}
    <div class="card mt-0">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0"><i class="ti ti-list-numbers"></i> @lang('course::text.question_bank')</h5>
        </div>

        <div class="card-body">
            @if ($total === 0)
                <div class="text-center text-muted py-5">
                    <i class="ti ti-clipboard-off d-block mb-2 opacity-50"></i>
                    <p class="mb-3">@lang('course::text.no_questions_yet')</p>
                    <div class="d-inline-flex flex-wrap gap-2 justify-content-center">
                        <button class="btn btn-success btn-sm" type="button" wire:click="startAdd">
                            <i class="ti ti-plus"></i> @lang('course::text.add_question')
                        </button>
                        <button class="btn btn-outline-primary btn-sm" type="button" wire:click="startImport">
                            <i class="ti ti-file-upload"></i> @lang('course::text.import_questions')
                        </button>
                    </div>
                </div>
            @else
                @foreach ($questions as $i => $question)
                    <div class="qbank-item border rounded-3 p-3 mb-3" wire:key="question-{{ $question->id }}">
                        <div class="d-flex gap-3">
                            <span class="qbank-num flex-shrink-0">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                    <p class="fw-semibold mb-2 me-2">{{ $question->question }}</p>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-outline-primary btn-sm" type="button"
                                            wire:click="startEdit({{ $question->id }})" title="{{ __('course::text.edit_question') }}">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                            wire:click="deleteQuestion({{ $question->id }})"
                                            wire:confirm="{{ __('course::text.confirm_delete_question') }}"
                                            title="{{ __('Delete') }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- Options grid; correct answer highlighted --}}
                                <div class="row g-2">
                                    @foreach ($question->options() as $letter => $text)
                                        @php $isCorrect = $question->correct_option === $letter; @endphp
                                        <div class="col-12 col-md-6">
                                            <div class="qbank-opt d-flex align-items-center gap-2 px-2 py-1 rounded {{ $isCorrect ? 'qbank-opt--correct' : '' }}">
                                                <span class="qbank-opt__letter {{ $isCorrect ? 'bg-success text-white' : 'bg-light text-muted' }}">{{ $letter }}</span>
                                                <span class="flex-grow-1 small">{{ $text }}</span>
                                                @if ($isCorrect)
                                                    <i class="ti ti-circle-check-filled text-success"></i>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Meta + explanation --}}
                                @if ($question->topic || $question->explanation)
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        @if ($question->topic)
                                            <span class="badge bg-light text-dark border"><i class="ti ti-tag"></i> {{ $question->topic }}</span>
                                        @endif
                                        @if ($question->explanation)
                                            <span class="text-muted small"><i class="ti ti-bulb"></i> {{ $question->explanation }}</span>
                                        @endif
                                    </div>
                                @endif

                                {{-- Per-language translations (auto + admin override) --}}
                                @include('course::livewire.partials.question-translations', ['question' => $question])
                            </div>
                        </div>

                        {{-- Inline edit --}}
                        @if ($editingQuestionId === $question->id)
                            <div class="mt-3" wire:key="edit-question-{{ $question->id }}">
                                <div class="border-top pt-3">
                                    @include('course::livewire.partials.question-form-fields', ['submitAction' => 'updateQuestion'])
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- ── Fixed right-edge tab → opens the Assessment Test switcher offcanvas ── --}}
    @if ($this->courseQuizzes->count() > 1)
        <button class="btn btn-success qbank-switcher qbank-switcher__btn" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#assessmentSwitcher" aria-controls="assessmentSwitcher"
            title="{{ __('course::text.switch_assessment') }}">
            <i class="ti ti-clipboard-list"></i>
        </button>

        {{-- wire:ignore.self keeps Bootstrap in charge of the panel's show/backdrop
             state while Livewire still refreshes the list inside on switch. --}}
        <div class="offcanvas offcanvas-end" tabindex="-1" id="assessmentSwitcher"
            aria-labelledby="assessmentSwitcherLabel" wire:ignore.self wire:key="assessment-switcher-offcanvas">
            <div class="offcanvas-header border-bottom">
                <h5 class="offcanvas-title d-flex align-items-center gap-2" id="assessmentSwitcherLabel">
                    <i class="ti ti-clipboard-list text-primary"></i> @lang('course::text.assessment_tests')
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="@lang('Close')"></button>
            </div>
            <div class="offcanvas-body p-2">
                <p class="text-muted small px-2 mb-2">{{ $course->title }}</p>
                <div class="list-group list-group-flush">
                    @foreach ($this->courseQuizzes as $cq)
                        <button type="button"
                            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3 {{ $cq->id === $quiz->id ? 'active' : '' }}"
                            wire:click="switchQuiz({{ $cq->id }})"
                            @if ($cq->id !== $quiz->id) data-bs-dismiss="offcanvas" @endif
                            @disabled($cq->id === $quiz->id)>
                            <span class="text-truncate">
                                <span class="fw-semibold d-block text-truncate">
                                    <i class="ti ti-clipboard-check me-1"></i>{{ $cq->title }}
                                    @if ($cq->id === $quiz->id)
                                        <i class="ti ti-check ms-1"></i>
                                    @endif
                                </span>
                                <small class="d-block text-truncate {{ $cq->id === $quiz->id ? 'text-white-50' : 'text-muted' }}">
                                    {{ $cq->module ? $cq->module->position . '. ' . $cq->module->title : __('course::text.course_level') }}
                                </small>
                            </span>
                            <span class="badge rounded-pill flex-shrink-0 {{ $cq->id === $quiz->id ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $cq->questions_count }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ── Back-to-top floating button (shows after scrolling down) ─────── --}}
    <button type="button"
        x-data="{ shown: false }"
        x-init="shown = window.scrollY > 300"
        @scroll.window="shown = window.scrollY > 300"
        x-show="shown" x-transition.opacity x-cloak
        @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
        class="btn btn-dark qbank-to-top"
        title="{{ __('Back to top') }}" aria-label="{{ __('Back to top') }}">
        <i class="ti ti-arrow-up"></i>
    </button>
</div>

@push('after-styles')
    <style>
        .qbank-hero { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #db2777 100%); border: 0; }
        .qbank-num { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #eef2ff; color: #4f46e5; font-weight: 700; }
        .qbank-item { transition: box-shadow .15s ease, border-color .15s ease; }
        .qbank-item:hover { border-color: #c7d2fe !important; box-shadow: 0 2px 10px rgba(79, 70, 229, .08); }
        .qbank-opt { border: 1px solid #f1f1f4; background: #fafafb; }
        .qbank-opt--correct { border-color: #bbf7d0; background: #f0fdf4; }
        .qbank-opt__letter { width: 24px; height: 24px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-weight: 700; font-size: .75rem; }
        .min-w-0 { min-width: 0; }

        /* Fixed right-edge "Switch Assessment Test" tab (vertically centred).
           z-index sits below the offcanvas backdrop (1040) so the panel covers
           the tab when open. */
        .qbank-switcher.qbank-switcher__btn {
            position: fixed;
            top: 46%;
            right: 0;
            transform: translateY(-50%);
            z-index: 1039;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .4rem;
            padding: .85rem .5rem;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            box-shadow: 0 8px 24px rgba(79, 70, 229, .35);
            width: 47px;
        }
        .qbank-switcher__btn > i { font-size: 1.15rem; }
        .qbank-switcher__label { writing-mode: vertical-rl; text-orientation: mixed; font-size: .78rem; font-weight: 600; letter-spacing: .01em; }

        /* Back-to-top floating button (bottom-right corner). */
        [x-cloak] { display: none !important; }
        .qbank-to-top {
            position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 1039;
            width: 44px; height: 44px; padding: 0; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .25);
        }
        .qbank-to-top > i { font-size: 1.2rem; }
    </style>
@endpush
