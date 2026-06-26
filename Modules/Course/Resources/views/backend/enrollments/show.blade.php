@extends('backend.layouts.app')

@section('title') {{ __($module_action) }} {{ __($module_title) }} @endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__($module_title)">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active"
            icon='{{ $module_icon }}'>{{ __($module_title) }}</x-backend.breadcrumb-item>

        {{-- Page actions — demo.html (SmartHR) breadcrumb button styling --}}
        <x-slot name="actions">
            <div class="mb-2">
                <a href="javascript:void(0);" onclick="window.history.back();"
                   class="btn btn-white d-flex align-items-center">
                    <i class="ti ti-arrow-back-up me-2"></i>{{ __('Back') }}
                </a>
            </div>

            @if (Route::has("backend.$module_name.trashed"))
                @can('restore_' . $module_name)
                    <div class="mb-2 ms-2">
                        <a href="{{ route("backend.$module_name.trashed") }}"
                           class="btn btn-white d-flex align-items-center">
                            <i class="ti ti-trash me-2"></i>{{ __('Trashed') }}
                        </a>
                    </div>
                @endcan
            @endif

            @can('add_' . $module_name)
                <div class="mb-2 ms-2">
                    <a href="{{ route("backend.$module_name.create") }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __(ucwords(Str::singular($module_name))) }} {{ __('Create') }}
                    </a>
                </div>
            @endcan
        </x-slot>
    </x-backend.breadcrumbs>
@endsection

@php
    $progress = $enrollment->progressPercent();
    // Index completions / views by their foreign keys for quick lookup below.
    $completions = $enrollment->moduleCompletions->keyBy('course_module_id');
    $views = $enrollment->contentViews->keyBy('course_content_id');
@endphp

@section('content')
    <div class="card">
    <x-backend.section-header :title="$enrollment->student?->name ?? __('course::text.student')" :icon="$module_icon">
        @can('edit_' . $module_name)
            <x-backend.buttons.edit route='{{ route("backend.$module_name.edit", $enrollment->id) }}'
                title="{{ __('Edit') }}" :small="true" />
        @endcan
    </x-backend.section-header>

    <div class="card-body">
        <div class="row">
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.status')</label>
                <p class="form-control-plaintext">{!! $enrollment->status_label !!}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.started_at')</label>
                <p class="form-control-plaintext">{{ $enrollment->started_at?->isoFormat('ll') ?? '—' }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.expires_at')</label>
                <p class="form-control-plaintext">
                    @if($enrollment->expires_at)
                        <span class="{{ $enrollment->is_expired ? 'text-danger' : '' }}">
                            {{ $enrollment->expires_at->isoFormat('ll') }}
                        </span>
                        @if($enrollment->is_expired)
                            <span class="badge bg-danger">@lang('course::text.expired')</span>
                        @endif
                    @else
                        —
                    @endif
                </p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.progress')</label>
                <div class="progress" style="height:20px;">
                    <div class="progress-bar bg-success" role="progressbar"
                         style="width: {{ $progress }}%;"
                         aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                        {{ $progress }}%
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Per-module progress ─────────────────────────────────────────── --}}
<div class="card mt-3">
    <x-backend.section-header :title="__('course::text.module_progress')" icon="ti ti-list-check" />

    <div class="card-body">
        @forelse($enrollment->course?->modules ?? [] as $courseModule)
            @php
                $completion = $completions->get($courseModule->id);
                $isComplete = $completion && $completion->completed_at
                    && (! $courseModule->requires_trainer_approval || $completion->trainer_approved);
            @endphp
            <div class="border rounded mb-3">
                <div class="d-flex justify-content-between align-items-center p-3 bg-light flex-wrap gap-2">
                    <div>
                        <strong>{{ $courseModule->position }}. {{ $courseModule->title }}</strong>
                        <span class="badge bg-info ms-2">{{ ucfirst($courseModule->kind) }}</span>
                        @if($courseModule->requires_trainer_approval)
                            <span class="badge bg-warning text-dark ms-1">@lang('course::text.requires_trainer_approval')</span>
                        @endif
                        <div class="small mt-1">
                            @if($isComplete)
                                <span class="text-success"><i class="ti ti-circle-check"></i> @lang('course::text.completed')</span>
                            @elseif($completion && $completion->completed_at)
                                <span class="text-warning"><i class="ti ti-clock"></i> @lang('course::text.awaiting_approval')</span>
                            @else
                                <span class="text-muted"><i class="ti ti-circle"></i> @lang('course::text.not_completed')</span>
                            @endif
                            @if($completion && $completion->completed_at)
                                <small class="text-muted ms-2">{{ $completion->completed_at->isoFormat('ll') }}</small>
                            @endif
                        </div>
                    </div>

                    @can('edit_' . $module_name)
                    <div class="d-flex gap-1">
                        @php $toggle = route("backend.$module_name.module", $enrollment->id); @endphp
                        @if($completion && $completion->completed_at)
                            <form action="{{ $toggle }}" method="POST">
                                @csrf
                                <input type="hidden" name="course_module_id" value="{{ $courseModule->id }}">
                                <input type="hidden" name="action" value="reset">
                                <button class="btn btn-outline-secondary btn-sm">
                                    <i class="ti ti-rotate"></i> @lang('course::text.reset')
                                </button>
                            </form>
                        @else
                            <form action="{{ $toggle }}" method="POST">
                                @csrf
                                <input type="hidden" name="course_module_id" value="{{ $courseModule->id }}">
                                <input type="hidden" name="action" value="complete">
                                <button class="btn btn-outline-success btn-sm">
                                    <i class="ti ti-check"></i> @lang('course::text.mark_complete')
                                </button>
                            </form>
                        @endif

                        @if($courseModule->requires_trainer_approval)
                            @if($completion && $completion->trainer_approved)
                                <form action="{{ $toggle }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="course_module_id" value="{{ $courseModule->id }}">
                                    <input type="hidden" name="action" value="unapprove">
                                    <button class="btn btn-outline-warning btn-sm">
                                        <i class="ti ti-x"></i> @lang('course::text.revoke_approval')
                                    </button>
                                </form>
                            @else
                                <form action="{{ $toggle }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="course_module_id" value="{{ $courseModule->id }}">
                                    <input type="hidden" name="action" value="approve">
                                    <button class="btn btn-outline-primary btn-sm">
                                        <i class="ti ti-thumb-up"></i> @lang('course::text.approve')
                                    </button>
                                </form>
                            @endif
                        @endif

                        {{-- Manual unlock: open this module for this student,
                             overriding the step-by-step order. --}}
                        <form action="{{ $toggle }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="course_module_id" value="{{ $courseModule->id }}">
                            <input type="hidden" name="action" value="{{ $completion && $completion->manually_unlocked ? 'lock' : 'unlock' }}">
                            <div class="form-check form-switch d-inline-flex align-items-center m-0 ms-1" title="@lang('course::text.manual_unlock')">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       id="unlock_{{ $courseModule->id }}"
                                       onchange="this.form.submit()"
                                       @checked($completion && $completion->manually_unlocked)>
                                <label class="form-check-label small ms-1" for="unlock_{{ $courseModule->id }}">@lang('course::text.manual_unlock')</label>
                            </div>
                        </form>
                    </div>
                    @endcan
                </div>

                {{-- Content view detail --}}
                <div class="p-3">
                    @forelse($courseModule->contents as $content)
                        @php $view = $views->get($content->id); $watch = $view->watch_percent ?? 0; @endphp
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><i class="ti ti-player-play text-muted"></i> {{ $content->title }}</span>
                            <span class="text-end" style="min-width:120px;">
                                <div class="progress" style="height:12px;">
                                    <div class="progress-bar {{ $watch >= 100 ? 'bg-success' : 'bg-info' }}"
                                         style="width: {{ $watch }}%;">{{ $watch }}%</div>
                                </div>
                            </span>
                        </div>
                    @empty
                        <p class="text-muted mb-0 small">@lang('course::text.no_content')</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="alert alert-info mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_modules')
            </div>
        @endforelse
    </div>
    </div>
@endsection
