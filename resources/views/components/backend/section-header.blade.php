@props([
    'title' => '',
    'icon' => null,
    'subtitle' => null,
])

<div {{ $attributes->class('card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3') }}>
    <div class="my-auto">
        <h5 class="mb-0">
            @if ($icon)
                <i class="{{ $icon }}"></i>
            @endif
            {{ $title }}
        </h5>
        @if ($subtitle)
            <p class="card-text text-muted mb-0">{{ $subtitle }}</p>
        @endif
    </div>

    @if (trim($slot) !== '')
        <div class="d-flex my-xl-auto right-content align-items-center flex-wrap row-gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
