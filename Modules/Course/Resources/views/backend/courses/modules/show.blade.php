@extends('backend.layouts.app')

@section('title') {{ __('course::text.view_module') }} @endsection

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

            @isset($courseModule)
                <div class="mb-2 ms-2">
                    <a href="{{ route('backend.courses.modules.edit', [$course->id, $courseModule->id]) }}"
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-pencil me-2"></i>{{ __('course::text.edit_module') }}
                    </a>
                </div>
            @endisset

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
    // Type → Tabler icon (same mapping used on the course show page / student portal).
    $contentIcons = [
        'video'   => 'ti ti-player-play',
        'reel'    => 'ti ti-movie',
        'audio'   => 'ti ti-volume',
        'pdf'     => 'ti ti-file-text',
        'ppt'     => 'ti ti-presentation',
        'mindmap' => 'ti ti-sitemap',
        'notes'   => 'ti ti-file-text',
    ];

    $humanSize = function ($bytes) {
        if (! $bytes) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / (1024 ** $i), 1).' '.$units[$i];
    };
@endphp

@section('content')
{{-- ── Module details ─────────────────────────────────────────────── --}}
<div class="card">
    <x-backend.section-header :title="$courseModule->title" icon="ti ti-list-check" />

    <div class="card-body">
        <div class="row">
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.position')</label>
                <p class="form-control-plaintext">{{ $courseModule->position }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.kind')</label>
                <p class="form-control-plaintext">
                    <span class="badge bg-info">{{ __('course::text.kind_' . $courseModule->kind) }}</span>
                </p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.content_count')</label>
                <p class="form-control-plaintext">{{ $courseModule->contents->count() }}</p>
            </div>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label text-muted">@lang('course::text.requires_trainer_approval')</label>
                <p class="form-control-plaintext">
                    @if($courseModule->requires_trainer_approval)
                        <span class="badge bg-success">{{ __('Yes') }}</span>
                    @else
                        <span class="badge bg-secondary">{{ __('No') }}</span>
                    @endif
                </p>
            </div>
        </div>

        @if($courseModule->summary)
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label text-muted">@lang('course::text.module_summary')</label>
                    <p class="form-control-plaintext">{{ $courseModule->summary }}</p>
                </div>
            </div>
        @endif
    </div>
</div>

{{-- ── Module contents ────────────────────────────────────────────── --}}
<div class="card mt-3">
    <x-backend.section-header :title="__('course::text.module_contents')" icon="ti ti-files" />

    <div class="card-body">
        @forelse($courseModule->contents as $content)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <span class="badge bg-light text-dark me-2">{{ $content->position }}</span>
                    <span>
                        <i class="{{ $contentIcons[$content->type] ?? 'ti ti-file' }}"></i>
                        <strong class="ms-1">{{ $content->title }}</strong>
                        <span class="badge bg-secondary ms-2">{{ ucfirst($content->type) }}</span>
                        @if($content->source === 'vimeo')
                            <span class="badge bg-primary ms-2"><i class="ti ti-brand-vimeo"></i> @lang('course::text.source_vimeo')</span>
                        @endif
                        <small class="text-muted ms-2">
                            @lang('course::text.release_day'): {{ $content->release_day }}
                            @if($content->source === 'vimeo')
                                · <a href="{{ $content->external_url }}" target="_blank" rel="noopener">@lang('course::text.vimeo_url')</a>
                            @else
                                · {{ $humanSize($content->size_bytes) }}
                            @endif
                        </small>
                    </span>
                </div>

                {{-- Inline Vimeo preview (Vimeo Player API) for video content. --}}
                @if($content->type === 'video' && $content->source === 'vimeo' && $content->external_id)
                    <button type="button" class="btn btn-sm btn-outline-primary admin-vimeo-toggle"
                            data-vimeo-id="{{ $content->external_id }}">
                        <i class="ti ti-player-play"></i> @lang('course::text.preview')
                    </button>
                    <div class="admin-vimeo-wrap w-100 mt-2" data-vimeo-id="{{ $content->external_id }}"
                         style="display:none;max-width:640px;"></div>
                @endif
            </div>
        @empty
            <div class="alert alert-info mb-0">
                <i class="ti ti-info-circle"></i> @lang('course::text.no_content')
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('after-styles')
    {{-- Tailwind-style spin utility (the backend has no Tailwind). --}}
    <style>
        @keyframes animate-spin { to { transform: rotate(360deg); } }
        .animate-spin { display: inline-block; animation: animate-spin 1s linear infinite; }
    </style>
@endpush

@push('after-scripts')
    {{-- Vimeo Player SDK (vendored) — drives the inline admin previews above. --}}
    <script src="{{ asset('assets/plugins/vimeo/player.min.js') }}"></script>
    <script>
        (function () {
            var LABEL_SHOW = @json(__('course::text.preview'));
            var LABEL_HIDE = @json(__('course::text.hide_preview'));
            var LABEL_BUSY = @json(__('course::text.processing'));

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.admin-vimeo-toggle');
                if (!btn) { return; }

                var row  = btn.closest('.border-bottom') || btn.parentElement;
                var wrap = row.querySelector('.admin-vimeo-wrap');
                if (!wrap) { return; }

                if (wrap.style.display === 'none') {
                    wrap.style.display = 'block';
                    // Mount the Vimeo Player once, on first open.
                    if (!wrap._player && window.Vimeo && Vimeo.Player) {
                        // Processing state: spinner + disabled until the player is ready.
                        btn.disabled = true;
                        btn.innerHTML = '<i class="ti ti-loader-2 animate-spin"></i> ' + LABEL_BUSY;

                        wrap._player = new Vimeo.Player(wrap, {
                            id: parseInt(wrap.dataset.vimeoId, 10),
                            responsive: true,
                            byline: false, portrait: false, title: false,
                            like: false, watch_later: false, share: false,
                            vimeo_logo: false, chromecast: false,
                        });

                        wrap._player.ready().catch(function () {}).then(function () {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="ti ti-player-pause"></i> ' + LABEL_HIDE;
                        });
                    } else {
                        btn.innerHTML = '<i class="ti ti-player-pause"></i> ' + LABEL_HIDE;
                    }
                } else {
                    wrap.style.display = 'none';
                    if (wrap._player) { wrap._player.pause().catch(function () {}); }
                    btn.innerHTML = '<i class="ti ti-player-play"></i> ' + LABEL_SHOW;
                }
            });
        })();
    </script>
@endpush
