@use('Modules\Course\Enums\ContentType')

@php
    // Icons/colours come from the ContentType enum; only the byte formatter is local.
    $humanSize = function ($bytes) {
        if (!$bytes) return '—';
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / 1024 ** $i, 1) . ' ' . $units[$i];
    };
@endphp

<div class="lms-modules-manager" wire:key="modules-manager-{{ $course->id }}">

    {{-- Inline feedback (the layout flash include does not re-render on an in-place update) --}}
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert"
            wire:key="notice-{{ $notice }}">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)" aria-label="Close"></button>
        </div>
    @endif

    <div class="card mt-3">
        <x-backend.section-header :title="__('course::text.modules_and_content')" icon="ti ti-list-check">
            @if ($course->modules->isNotEmpty())
                <button class="btn btn-outline-secondary btn-sm" type="button" id="modules-collapse-all"
                    data-collapse-label="{{ __('course::text.collapse_all') }}"
                    data-expand-label="{{ __('course::text.expand_all') }}">
                    <i class="ti ti-chevrons-up"></i> <span class="label">@lang('course::text.collapse_all')</span>
                </button>
            @endif
            <button class="btn btn-outline-secondary btn-sm" type="button" wire:click="startFaqImport">
                <i class="ti ti-file-upload"></i> @lang('course::text.import_faq')
            </button>
            <a href="{{ route('backend.courses.faq.export', $course->id) }}"
                class="btn btn-outline-secondary btn-sm">
                <i class="ti ti-file-download"></i> @lang('course::text.export_faq')
            </a>
            <a href="{{ route('backend.courses.mindmap', $course->id) }}" target="_blank" rel="noopener"
                class="btn btn-outline-info btn-sm">
                <i class="ti ti-sitemap"></i> @lang('course::text.course_mindmap')
            </a>
            <button class="btn btn-success btn-sm" type="button" wire:click="$toggle('showAddModule')">
                <i class="ti ti-plus"></i> @lang('course::text.add_module')
            </button>
        </x-backend.section-header>

        <div class="card-body">

            {{-- FAQ bulk import (Excel / CSV) --}}
            @if ($showFaqImport)
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary-subtle d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> @lang('course::text.faq_import_title')</h6>
                        <button type="button" class="btn-close" wire:click="cancelFaqImport"></button>
                    </div>
                    <div class="card-body">
                        @if (! empty($faqImportErrors))
                            <div class="alert alert-danger">
                                <p class="fw-semibold mb-2"><i class="ti ti-alert-triangle me-1"></i>@lang('course::text.import_failed_heading')</p>
                                <ul class="mb-0 ps-3">
                                    @foreach ($faqImportErrors as $msg)
                                        <li>{{ $msg }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form wire:submit="importFaq">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md">
                                    <label class="form-label" for="faq-import-file">@lang('course::text.import_file')</label>
                                    <input type="file" wire:model="faqImportFile" id="faq-import-file"
                                        accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                        class="form-control @error('faqImportFile') is-invalid @enderror" required>
                                    @error('faqImportFile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-auto">
                                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1"
                                        wire:loading.attr="disabled" wire:target="importFaq,faqImportFile">
                                        <span wire:loading.remove wire:target="importFaq,faqImportFile"><i class="ti ti-upload"></i> @lang('course::text.import_button')</span>
                                        <span wire:loading wire:target="importFaq,faqImportFile"><span class="spinner-border spinner-border-sm"></span> @lang('course::text.import_button')</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="border rounded-3 bg-light p-3 mt-3 small text-muted">
                            <p class="mb-1">{{ __('course::text.faq_import_help_intro') }}</p>
                            <p class="mb-1">{{ __('course::text.faq_import_help_required') }}</p>
                            <p class="mb-1">{{ __('course::text.faq_import_help_optional') }}</p>
                            <p class="mb-2">{{ __('course::text.import_help_atomic') }}</p>
                            <a href="{{ route('backend.courses.faq.import-template', $course->id) }}"
                                class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                                <i class="ti ti-download"></i> @lang('course::text.import_download_template')
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Add module --}}
            @if ($showAddModule)
                <div class="mb-4">
                    <div class="border rounded p-3 bg-light">
                        <form wire:submit="saveModule">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label class="form-label">@lang('course::text.module_title')</label>
                                    {!! field_required('required') !!}
                                    <input type="text" wire:model="mTitle"
                                        class="form-control @error('mTitle') is-invalid @enderror">
                                    @error('mTitle')<div class="text-danger small">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">@lang('course::text.kind')</label>
                                    <select wire:model="mKind" class="form-select">
                                        <option value="theory">@lang('course::text.kind_theory')</option>
                                        <option value="practical">@lang('course::text.kind_practical')</option>
                                        <option value="live">@lang('course::text.kind_live')</option>
                                        <option value="assessment">@lang('course::text.kind_assessment')</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">@lang('course::text.module_summary')</label>
                                    <input type="text" wire:model="mSummary" class="form-control">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" wire:model="mApproval"
                                            id="m-approval-new">
                                        <label class="form-check-label" for="m-approval-new">
                                            @lang('course::text.requires_trainer_approval')
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                                        <i class="ti ti-device-floppy"></i> @lang('course::text.add_module')
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm"
                                        wire:click="$set('showAddModule', false)">{{ __('Cancel') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Module list (drag the handle to reorder) --}}
            <div id="modules-sortable"
                data-reorder-url="{{ route('backend.courses.modules.reorder', $course->id) }}">
                @forelse($course->modules as $courseModule)
                    <div class="module-card mb-3 module-item" data-module-id="{{ $courseModule->id }}"
                        wire:key="module-{{ $courseModule->id }}">
                        @php
                            // FAQ items are surfaced in their own "Course FAQ" summary bar
                            // (below) with a dedicated Manage Questions page, so they're
                            // kept out of the regular content list and its count.
                            $faqContents = $courseModule->contents->where('type', 'faq');
                            $displayContents = $courseModule->contents->where('type', '!=', 'faq');
                        @endphp
                        <div class="module-card__head">
                            <div class="d-flex align-items-center min-w-0">
                                <i class="ti ti-grip-vertical module-drag-handle" role="button"
                                    title="@lang('course::text.drag_to_reorder')"></i>
                                <span class="module-card__num module-position">{{ $courseModule->position }}</span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <strong class="text-truncate">{{ $courseModule->title }}</strong>
                                        <span class="badge module-kind module-kind--{{ $courseModule->kind }}">{{ ucfirst($courseModule->kind) }}</span>
                                        <span class="badge bg-light text-muted border">{{ $displayContents->count() }}
                                            @lang('course::text.content_title')</span>
                                        @if ($courseModule->requires_trainer_approval)
                                            <span class="badge bg-warning-subtle text-warning"
                                                title="@lang('course::text.requires_trainer_approval')">
                                                <i class="ti ti-shield-check"></i>
                                            </span>
                                        @endif
                                    </div>
                                    @if ($courseModule->summary)
                                        <div class="small text-muted text-truncate">{{ $courseModule->summary }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                <button class="btn btn-outline-secondary btn-sm module-collapse-toggle" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#module-body-{{ $courseModule->id }}"
                                    aria-expanded="true" title="{{ __('course::text.toggle_content') }}">
                                    <i class="ti ti-chevron-up"></i>
                                </button>
                                <a href="{{ route('backend.courses.modules.show', [$course->id, $courseModule->id]) }}"
                                    class="btn btn-outline-info btn-sm" title="{{ __('course::text.view_module') }}">
                                    <i class="ti ti-eye"></i>
                                </a>
                                <button class="btn btn-success btn-sm" type="button"
                                    wire:click="startAddContent({{ $courseModule->id }})">
                                    <i class="ti ti-plus"></i> @lang('course::text.add_content')
                                </button>
                                <button class="btn btn-outline-primary btn-sm" type="button"
                                    wire:click="startEditModule({{ $courseModule->id }})"
                                    title="{{ __('course::text.edit_module') }}">
                                    <i class="ti ti-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    wire:click="deleteModule({{ $courseModule->id }})"
                                    wire:confirm="{{ __('course::text.confirm_delete_module') }}">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Edit this module --}}
                        @if ($editingModuleId === $courseModule->id)
                            <div class="p-3 border-bottom bg-light">
                                <form wire:submit="updateModule">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-12 col-md-5">
                                            <label class="form-label">@lang('course::text.module_title')</label>
                                            {!! field_required('required') !!}
                                            <input type="text" wire:model="emTitle"
                                                class="form-control @error('emTitle') is-invalid @enderror">
                                            @error('emTitle')<div class="text-danger small">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label">@lang('course::text.kind')</label>
                                            <select wire:model="emKind" class="form-select">
                                                @foreach (['theory', 'practical', 'live', 'assessment'] as $kind)
                                                    <option value="{{ $kind }}">@lang('course::text.kind_' . $kind)</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label">@lang('course::text.module_summary')</label>
                                            <input type="text" wire:model="emSummary" class="form-control">
                                        </div>
                                        <div class="col-12">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" wire:model="emApproval"
                                                    id="m-approval-edit-{{ $courseModule->id }}">
                                                <label class="form-check-label"
                                                    for="m-approval-edit-{{ $courseModule->id }}">
                                                    @lang('course::text.requires_trainer_approval')
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-12 mt-2 d-flex gap-2">
                                            <button type="submit" class="btn btn-primary btn-sm"
                                                wire:loading.attr="disabled">
                                                <i class="ti ti-device-floppy"></i> @lang('course::text.save_changes')
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                                wire:click="cancelEditModule">{{ __('Cancel') }}</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endif

                        {{-- Add content to this module --}}
                        @if ($addingContentModuleId === $courseModule->id)
                            <div class="p-3 border-bottom" wire:key="add-content-{{ $courseModule->id }}">
                                @include('course::livewire.partials.content-form-fields', [
                                    'submitAction' => 'saveContent',
                                    'showFilePreview' => false,
                                    'previewUrl' => null,
                                ])
                            </div>
                        @endif

                        {{-- Collapsible body: content list + assessment test --}}
                        <div class="collapse show" id="module-body-{{ $courseModule->id }}">
                            <div class="p-3 contents-sortable"
                                data-reorder-url="{{ route('backend.courses.modules.contents.reorder', [$course->id, $courseModule->id]) }}">
                                @forelse($displayContents as $content)
                                    @php $accent = ContentType::colorFor($content->type); @endphp
                                    <div class="content-item content-row" data-content-id="{{ $content->id }}"
                                        wire:key="content-{{ $content->id }}">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div class="d-flex align-items-center min-w-0">
                                                <i class="ti ti-grip-vertical content-drag-handle" role="button"
                                                    title="@lang('course::text.drag_to_reorder')"></i>
                                                <span class="content-row__icon"
                                                    style="background:{{ $accent }}1a;color:{{ $accent }};">
                                                    <i class="{{ ContentType::iconFor($content->type) }}"></i>
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                                        <strong class="text-truncate">{{ $content->title }}</strong>
                                                        <span class="badge content-type-badge"
                                                            style="background:{{ $accent }}1a;color:{{ $accent }};">{{ ucfirst($content->type) }}</span>
                                                        @if ($content->source === 'vimeo')
                                                            <span class="badge bg-primary-subtle text-primary"><i
                                                                    class="ti ti-brand-vimeo"></i>
                                                                @lang('course::text.source_vimeo')</span>
                                                        @endif
                                                    </div>
                                                    <small class="text-muted">
                                                        <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'):
                                                        {{ $content->release_day }}
                                                        @if ($content->source === 'vimeo')
                                                            · <a href="{{ $content->external_url }}" target="_blank"
                                                                rel="noopener">@lang('course::text.vimeo_url')</a>
                                                        @else
                                                            · {{ $humanSize($content->size_bytes) }}
                                                        @endif
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                @if ($content->usesFlipbook())
                                                    @php
                                                        $flipStatus = $content->pages_status ?: 'none';
                                                        $flipMeta = [
                                                            'ready'      => ['bg-success-subtle text-success', 'ti-photo-check'],
                                                            'processing' => ['bg-info-subtle text-info', 'ti-loader'],
                                                            'pending'    => ['bg-warning-subtle text-warning', 'ti-clock'],
                                                            'failed'     => ['bg-danger-subtle text-danger', 'ti-alert-triangle'],
                                                            'none'       => ['bg-secondary-subtle text-secondary', 'ti-photo-off'],
                                                        ][$flipStatus] ?? ['bg-secondary-subtle text-secondary', 'ti-photo-off'];
                                                    @endphp
                                                    <span class="badge {{ $flipMeta[0] }} d-inline-flex align-items-center gap-1"
                                                        title="{{ __('course::text.flipbook_status') }}">
                                                        <i class="ti {{ $flipMeta[1] }}"></i>
                                                        @lang('course::text.flipbook_status_' . $flipStatus)
                                                        @if ($content->flipbookReady())
                                                            · {{ $content->page_count }} @lang('course::text.flipbook_pages')
                                                        @endif
                                                    </span>
                                                    <button class="btn btn-outline-info btn-sm" type="button"
                                                        wire:click="regenerateFlipbook({{ $content->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="regenerateFlipbook"
                                                        title="{{ __('course::text.regenerate_flipbook') }}">
                                                        <i class="ti ti-refresh"></i>
                                                    </button>
                                                @endif
                                                <button class="btn btn-outline-primary btn-sm" type="button"
                                                    wire:click="startEditContent({{ $content->id }})"
                                                    title="{{ __('course::text.edit_content') }}">
                                                    <i class="ti ti-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                    wire:click="deleteContent({{ $content->id }})"
                                                    wire:confirm="{{ __('course::text.confirm_delete_content') }}">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Edit this content --}}
                                        @if ($editingContentId === $content->id)
                                            <div class="pb-3 pt-2" wire:key="edit-content-{{ $content->id }}">
                                                <div class="border rounded p-3 bg-light">
                                                    @include('course::livewire.partials.content-form-fields', [
                                                        'submitAction' => 'updateContent',
                                                        'showFilePreview' => $content->source === 'upload' && $content->storage_path,
                                                        'previewUrl' => route('backend.courses.modules.contents.preview', [$course->id, $courseModule->id, $content->id]),
                                                    ])
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">@lang('course::text.no_content')</p>
                                @endforelse
                            </div>

                            {{-- Module FAQ (aggregated; managed on a dedicated page) --}}
                            <div class="px-3 pb-3">
                                @if ($faqContents->isNotEmpty())
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                                                style="width:34px;height:34px;background:#e0f2fe;color:#0ea5e9;">
                                                <i class="ti ti-help"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center flex-wrap gap-2">
                                                    <strong class="text-truncate">@lang('course::text.course_faq')</strong>
                                                    <span class="badge bg-info">{{ $faqContents->count() }} @lang('course::text.questions')</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1 flex-shrink-0">
                                            <a href="{{ route('backend.courses.modules.faq.index', [$course->id, $courseModule->id]) }}"
                                                class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1"
                                                title="{{ __('course::text.manage_questions') }}">
                                                <i class="ti ti-list-details"></i> @lang('course::text.manage_questions')
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle"
                                        style="border-style:dashed !important;">
                                        <span class="text-muted small">
                                            <i class="ti ti-help-circle me-1"></i>@lang('course::text.no_module_faq')
                                        </span>
                                        <a href="{{ route('backend.courses.modules.faq.index', [$course->id, $courseModule->id]) }}"
                                            class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1">
                                            <i class="ti ti-plus"></i> @lang('course::text.add_faq_question')
                                        </a>
                                    </div>
                                @endif
                            </div>

                            {{-- Module Assessment Test --}}
                            <div class="px-3 pb-3">
                                @if ($courseModule->quiz)
                                    @php
                                        $mq = $courseModule->quiz;
                                        $mqPerAttempt = $mq->question_count
                                            ? min($mq->question_count, $mq->questions_count)
                                            : $mq->questions_count;
                                    @endphp
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <span class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0"
                                                style="width:34px;height:34px;background:#eef2ff;color:#6366f1;">
                                                <i class="ti ti-clipboard-check"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center flex-wrap gap-2">
                                                    <strong class="text-truncate">{{ $mq->title }}</strong>
                                                    <span class="badge bg-info">{{ $mq->questions_count }} @lang('course::text.questions')</span>
                                                    <span class="badge bg-primary">{{ $mqPerAttempt }} @lang('course::text.per_attempt')</span>
                                                    <span class="badge bg-light text-dark border">{{ $mq->pass_percentage }}% @lang('course::text.pass_mark')</span>
                                                    <span class="badge bg-{{ $mq->is_published ? 'success' : 'secondary' }}">
                                                        {{ $mq->is_published ? __('course::text.published') : __('course::text.draft') }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1 flex-shrink-0">
                                            <a href="{{ route('backend.courses.quizzes.questions.index', [$course->id, $mq->id]) }}"
                                                class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1"
                                                title="{{ __('course::text.manage_questions') }}">
                                                <i class="ti ti-list-details"></i> @lang('course::text.manage_questions')
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 ps-3 rounded border bg-light-subtle"
                                        style="border-style:dashed !important;">
                                        <span class="text-muted small">
                                            <i class="ti ti-clipboard-off me-1"></i>@lang('course::text.no_module_quiz')
                                        </span>
                                        <a href="#tab-assessments"
                                            class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 js-add-assessment"
                                            data-module-id="{{ $courseModule->id }}">
                                            <i class="ti ti-plus"></i> @lang('course::text.add_assessment_test')
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>{{-- /module-body --}}
                    </div>
                @empty
                    <div class="alert alert-info mb-0">
                        <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @include('course::livewire.partials.modules-manager-scripts')
</div>
