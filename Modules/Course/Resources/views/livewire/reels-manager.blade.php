@php
    $reels = $course->modules->flatMap->contents->where('type', 'reel')->values();
    $moduleTitles = $course->modules->pluck('title', 'id');
    $accent = '#ec4899';
    $humanSize = function ($bytes) {
        if (!$bytes) return '—';
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / 1024 ** $i, 1) . ' ' . $units[$i];
    };
@endphp

<div wire:key="reels-manager-{{ $course->id }}">
    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    <div class="card mt-3">
        <x-backend.section-header :title="__('course::text.type_reel')" icon="ti ti-movie">
            @if ($course->modules->isNotEmpty())
                <button class="btn btn-success btn-sm" type="button" wire:click="startAddReel">
                    <i class="ti ti-plus"></i> @lang('course::text.type_reel')
                </button>
            @endif
        </x-backend.section-header>

        <div class="card-body">
            @if ($course->modules->isEmpty())
                <div class="alert alert-info mb-0"><i class="ti ti-info-circle"></i> @lang('course::text.no_modules')</div>
            @else
                @if ($showAddReel)
                    <div class="border rounded p-3 bg-light mb-3" wire:key="add-reel-form">
                        @include('course::livewire.partials.reel-form-fields', [
                            'submitAction' => 'saveReel',
                            'modules' => $course->modules,
                            'showFilePreview' => false,
                            'previewUrl' => null,
                        ])
                    </div>
                @endif

                @forelse($reels as $reel)
                    <div class="content-row" wire:key="reel-{{ $reel->id }}">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center min-w-0">
                                <span class="content-row__icon" style="background:{{ $accent }}1a;color:{{ $accent }};">
                                    <i class="ti ti-movie"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <strong class="text-truncate">{{ $reel->title }}</strong>
                                        @if ($reel->source === 'vimeo')
                                            <span class="badge bg-primary-subtle text-primary"><i class="ti ti-brand-vimeo"></i> @lang('course::text.source_vimeo')</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">
                                        <i class="ti ti-list-check me-1"></i>{{ $moduleTitles[$reel->course_module_id] ?? '—' }}
                                        · <i class="ti ti-calendar-event me-1"></i>@lang('course::text.release_day'): {{ $reel->release_day }}
                                        @if ($reel->source === 'vimeo')
                                            · <a href="{{ $reel->external_url }}" target="_blank" rel="noopener">@lang('course::text.vimeo_url')</a>
                                        @else
                                            · {{ $humanSize($reel->size_bytes) }}
                                        @endif
                                    </small>
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                <button class="btn btn-outline-primary btn-sm" type="button"
                                    wire:click="startEditReel({{ $reel->id }})" title="{{ __('course::text.edit_content') }}">
                                    <i class="ti ti-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    wire:click="deleteReel({{ $reel->id }})" wire:confirm="{{ __('course::text.confirm_delete_content') }}">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </div>
                        </div>

                        @if ($editingReelId === $reel->id)
                            <div class="border rounded p-3 bg-light mt-2" wire:key="edit-reel-{{ $reel->id }}">
                                @include('course::livewire.partials.reel-form-fields', [
                                    'submitAction' => 'updateReel',
                                    'modules' => $course->modules,
                                    'showFilePreview' => $reel->source === 'upload' && $reel->storage_path,
                                    'previewUrl' => route('backend.courses.modules.contents.preview', [$course->id, $reel->course_module_id, $reel->id]),
                                ])
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted mb-0">@lang('course::text.no_content')</p>
                @endforelse
            @endif
        </div>
    </div>

    @include('course::livewire.partials.modules-manager-scripts')
</div>
