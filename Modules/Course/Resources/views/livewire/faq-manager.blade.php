@php
    $total = $faqs->count();
@endphp

<div wire:key="faq-manager-{{ $module->id }}">
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2 mt-3" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    {{-- ── FAQ hero ───────────────────────────────────────────────────── --}}
    <div class="card overflow-hidden mt-3 faq-hero">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="min-w-0">
                <span class="badge bg-white text-dark mb-2">
                    <i class="ti ti-help"></i>
                    {{ $module->position . '. ' . $module->title }}
                </span>
                <h4 class="text-white mb-0 text-truncate">@lang('course::text.course_faq')</h4>
                <small class="text-white-50">{{ $course->title }}</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('backend.courses.show', $course->id) }}#tab-modules"
                    class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                    <i class="ti ti-arrow-back-up"></i> @lang('course::text.back_to_course')
                </a>
                <button class="btn btn-light d-inline-flex align-items-center gap-1" type="button" wire:click="startAdd">
                    <i class="ti ti-plus"></i> @lang('course::text.add_faq_question')
                </button>
                <button class="btn btn-outline-light d-inline-flex align-items-center gap-1" type="button" wire:click="startImport">
                    <i class="ti ti-file-upload"></i> @lang('course::text.import_faq')
                </button>
                @if ($total > 0)
                    <a href="{{ route('backend.courses.faq.export', $course->id) }}"
                        class="btn btn-outline-light d-inline-flex align-items-center gap-1">
                        <i class="ti ti-file-download"></i> @lang('course::text.export_faq')
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Add FAQ ────────────────────────────────────────────────────── --}}
    @if ($showAddForm && ! $editingFaqId)
        <div class="card border-success mb-3">
            <div class="card-header bg-success-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-success"><i class="ti ti-plus"></i> @lang('course::text.add_faq_question')</h6>
                <button type="button" class="btn-close" wire:click="cancelForm"></button>
            </div>
            <div class="card-body">
                @include('course::livewire.partials.faq-form-fields', ['submitAction' => 'saveFaq'])
            </div>
        </div>
    @endif

    {{-- ── Import FAQ (Excel / CSV) ───────────────────────────────────── --}}
    @if ($showImportForm)
        <div class="card border-primary mb-3">
            <div class="card-header bg-primary-subtle d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-primary"><i class="ti ti-file-upload"></i> @lang('course::text.faq_import_title')</h6>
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
                            <label class="form-label" for="faq-manager-import-file">@lang('course::text.import_file')</label>
                            <input type="file" wire:model="importFile" id="faq-manager-import-file"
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
                    <p class="mb-1">{{ __('course::text.faq_import_help_intro') }}</p>
                    <p class="mb-1">{{ __('course::text.faq_import_help_required') }}</p>
                    <p class="mb-1">{{ __('course::text.faq_import_help_this_module') }}</p>
                    <p class="mb-2">{{ __('course::text.import_help_atomic') }}</p>
                    <a href="{{ route('backend.courses.faq.import-template', $course->id) }}"
                        class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="ti ti-download"></i> @lang('course::text.import_download_template')
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ── FAQ list ───────────────────────────────────────────────────── --}}
    <div class="card mt-0">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0"><i class="ti ti-help"></i> @lang('course::text.faq_bank')</h5>
            @if ($total > 0)
                <span class="badge bg-info">{{ $total }} @lang('course::text.questions')</span>
            @endif
        </div>

        <div class="card-body">
            @if ($total === 0)
                <div class="text-center text-muted py-5">
                    <i class="ti ti-help-circle d-block mb-2 opacity-50" style="font-size:2rem;"></i>
                    <p class="mb-3">@lang('course::text.no_faq_yet')</p>
                    <div class="d-inline-flex flex-wrap gap-2 justify-content-center">
                        <button class="btn btn-success btn-sm" type="button" wire:click="startAdd">
                            <i class="ti ti-plus"></i> @lang('course::text.add_faq_question')
                        </button>
                        <button class="btn btn-outline-primary btn-sm" type="button" wire:click="startImport">
                            <i class="ti ti-file-upload"></i> @lang('course::text.import_faq')
                        </button>
                    </div>
                </div>
            @else
                @foreach ($faqs as $i => $faq)
                    <div class="faq-item border rounded-3 p-3 mb-3" wire:key="faq-{{ $faq->id }}">
                        <div class="d-flex gap-3">
                            <span class="faq-num flex-shrink-0">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                    <p class="fw-semibold mb-1 me-2">{{ $faq->title }}</p>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-outline-primary btn-sm" type="button"
                                            wire:click="startEdit({{ $faq->id }})" title="{{ __('course::text.edit_faq') }}">
                                            <i class="ti ti-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                            wire:click="deleteFaq({{ $faq->id }})"
                                            wire:confirm="{{ __('course::text.confirm_delete_faq') }}"
                                            title="{{ __('Delete') }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                @if (filled($faq->body))
                                    <div class="text-muted small faq-answer">{{ $faq->body }}</div>
                                @else
                                    <div class="text-muted small fst-italic"><i class="ti ti-file"></i> @lang('course::text.faq_no_answer_text')</div>
                                @endif

                                <div class="mt-2">
                                    <span class="badge bg-light text-dark border">
                                        <i class="ti ti-calendar-event"></i> @lang('course::text.release_day'): {{ $faq->release_day }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Inline edit --}}
                        @if ($editingFaqId === $faq->id)
                            <div class="mt-3" wire:key="edit-faq-{{ $faq->id }}">
                                <div class="border-top pt-3">
                                    @include('course::livewire.partials.faq-form-fields', ['submitAction' => 'updateFaq'])
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>

@push('after-styles')
    <style>
        .faq-hero { background: linear-gradient(135deg, #0369a1 0%, #0ea5e9 50%, #38bdf8 100%); border: 0; }
        .faq-num { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #e0f2fe; color: #0284c7; font-weight: 700; }
        .faq-item { transition: box-shadow .15s ease, border-color .15s ease; }
        .faq-item:hover { border-color: #bae6fd !important; box-shadow: 0 2px 10px rgba(14, 165, 233, .08); }
        .faq-answer { white-space: pre-line; }
        .min-w-0 { min-width: 0; }
    </style>
@endpush
