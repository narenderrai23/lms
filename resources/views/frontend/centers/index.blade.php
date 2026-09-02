@extends('frontend.layouts.app')
@use('App\Support\Frontend')

@section('title', __('Our Centers'))
@section('meta_description', __('Find a :brand training center near you — addresses, phone numbers and directions.', ['brand' => Frontend::brand()]))

@section('content')

    <section class="fe-page-hero">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="container position-relative">
            <nav class="fe-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('frontend.index') }}">{{ __('Home') }}</a>
                <span>/</span>
                <span>{{ __('Centers') }}</span>
            </nav>
            <h1>{{ __('Our centers') }}</h1>
            <p>{{ __('Practical training and batches run at our centers. Find the one closest to you and get in touch.') }}</p>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">
            @if ($centers->isEmpty())
                <div class="fe-empty">
                    <i class="ti ti-building-off"></i>
                    <h3 class="h5 fw-bold">{{ __('Center details are coming soon') }}</h3>
                    <p class="mb-3">{{ __('Contact us and we will point you to the nearest center.') }}</p>
                    <a href="{{ route('frontend.contact') }}" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                </div>
            @else
                <p class="text-muted small mb-4">
                    {{ trans_choice(':count center across :states location|:count centers across :states locations', $centers->count(), ['states' => $groups->count()]) }}
                </p>

                @foreach ($groups as $stateName => $stateCenters)
                    <h2 class="fe-group-title fe-reveal">
                        {{ $stateName }}
                        <span>{{ trans_choice(':count center|:count centers', $stateCenters->count()) }}</span>
                    </h2>

                    <div class="row g-4 mb-2">
                        @foreach ($stateCenters as $center)
                            <div class="col-md-6 col-lg-4 fe-reveal" style="--delay: {{ ($loop->index % 3) * 60 }}ms">
                                @include('frontend.partials.center-card', ['center' => $center])
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </div>
    </section>

@endsection
