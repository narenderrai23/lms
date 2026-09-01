{{-- Center card. Expects $center with `state` eager-loaded. --}}
@php
    $phone = (string) $center->mobile;
    $place = collect([$center->city, $center->state?->name])->filter()->implode(', ');
@endphp

<div class="fe-center-card">
    @if (filled($place))
        <span class="fe-center-city"><i class="ti ti-map-pin"></i>{{ $place }}</span>
    @endif

    <h3>{{ $center->name }}</h3>

    @if (filled($center->address))
        <address>{{ $center->address }}</address>
    @endif

    <div class="fe-center-links">
        @if (filled($phone))
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><i class="ti ti-phone"></i>{{ $phone }}</a>
        @endif
        @if (filled($center->email))
            <a href="mailto:{{ $center->email }}"><i class="ti ti-mail"></i>{{ __('Email') }}</a>
        @endif
        @if (filled($center->google_link))
            <a href="{{ $center->google_link }}" target="_blank" rel="noopener"><i class="ti ti-map-2"></i>{{ __('Map') }}</a>
        @endif
    </div>
</div>
