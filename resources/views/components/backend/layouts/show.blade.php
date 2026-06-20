@props([
    'data' => '',
    'module_name' => '',
    'module_path' => '',
    'module_title' => '',
    'module_icon' => '',
    'module_action' => '',
])

<div class="card shadow-sm animate__animated animate__fadeIn animate__faster">
    <x-backend.section-header :title="__($module_title)" :icon="$module_icon" :module_name="$module_name" :data="$data" />

    @if ($slot->isNotEmpty())
        <div class="card-body">
            {{ $slot }}
        </div>
    @else
        <div class="card-body">
            <x-backend.section-show-table :data="$data" :module_name="$module_name" />
        </div>
    @endif

    @if ($data != '' && ($data->created_at ?? null))
        <div class="card-footer bg-transparent">
            <div class="d-flex flex-wrap gap-3 justify-content-end text-muted fs-12">
                <span title="{{ $data->created_at->isoFormat('LLLL') }}">
                    <i class="ti ti-calendar-plus me-1"></i>@lang('Created'): {{ $data->created_at->isoFormat('LL') }}
                </span>
                <span title="{{ $data->updated_at?->isoFormat('LLLL') }}">
                    <i class="ti ti-clock-edit me-1"></i>@lang('Updated'): {{ $data->updated_at?->diffForHumans() }}
                </span>
            </div>
        </div>
    @endif
</div>
