@extends('frontend.layouts.app')
@use('App\Support\Frontend')

@section('title', __('About Us'))
@section('meta_description', \Illuminate\Support\Str::limit((string) setting('app_description', setting('meta_description')), 155))

@php
    $brand = Frontend::brand();
    $story = (string) setting('app_description');
@endphp

@section('content')

    <section class="fe-page-hero">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="container position-relative">
            <nav class="fe-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('frontend.index') }}">{{ __('Home') }}</a>
                <span>/</span>
                <span>{{ __('About') }}</span>
            </nav>
            <h1>{{ __('About :brand', ['brand' => $brand]) }}</h1>
            <p>{{ __('The training academy behind the brand — turning passion for beauty and wellness into professional careers.') }}</p>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-7 fe-reveal">
                    <span class="fe-kicker">{{ __('Our story') }}</span>
                    <h2 class="fe-h2 mb-3">{{ __('Trusted expertise, now as structured learning') }}</h2>
                    <div class="fe-prose">
                        @if (filled($story))
                            <p>{{ $story }}</p>
                        @endif
                        <p>{{ __('The academy brings that same expertise to the classroom. Every course is designed with the professionals who deliver treatments every day, combining video lessons and study material online with supervised practical training at our centers.') }}</p>
                        <p>{{ __('Learners progress module by module, take assessment tests along the way and finish with a final exam — earning a certificate that reflects real, job-ready skills.') }}</p>
                    </div>
                </div>

                <div class="col-lg-5 fe-reveal" style="--delay: 100ms">
                    <div class="row g-3">
                        @foreach ([
                            ['icon' => 'ti ti-book',        'value' => $stats['courses'],  'label' => __('Courses')],
                            ['icon' => 'ti ti-building',    'value' => $stats['centers'],  'label' => __('Centers')],
                            ['icon' => 'ti ti-chalkboard',  'value' => $stats['trainers'], 'label' => __('Expert trainers')],
                            ['icon' => 'ti ti-users-group', 'value' => $stats['students'], 'label' => __('Learners')],
                        ] as $stat)
                            <div class="col-6">
                                <div class="fe-stat">
                                    <i class="{{ $stat['icon'] }}"></i>
                                    <div>
                                        <strong data-count="{{ $stat['value'] }}">{{ number_format($stat['value']) }}</strong>
                                        <span>{{ $stat['label'] }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="fe-section fe-section-alt">
        <div class="container">
            <div class="fe-section-head fe-reveal">
                <div>
                    <span class="fe-kicker">{{ __('What we stand for') }}</span>
                    <h2>{{ __('The principles behind every course') }}</h2>
                </div>
            </div>

            <div class="row g-4">
                @foreach ([
                    ['icon' => 'ti ti-heart-handshake', 'title' => __('Learner first'),        'text' => __('Clear structure, progress tracking and support from trainers so nobody gets left behind.')],
                    ['icon' => 'ti ti-microscope',      'title' => __('Clinically grounded'),  'text' => __('Content is built with practising professionals and updated as techniques and technology evolve.')],
                    ['icon' => 'ti ti-certificate',     'title' => __('Skills that count'),    'text' => __('Assessments and a final exam make sure the certificate reflects what you can actually do.')],
                    ['icon' => 'ti ti-world',           'title' => __('Accessible to all'),    'text' => __('Courses in English and regional languages, at centers across the country and online.')],
                ] as $value)
                    <div class="col-md-6 col-lg-3 fe-reveal" style="--delay: {{ $loop->index * 60 }}ms">
                        <div class="fe-feature">
                            <i class="{{ $value['icon'] }}"></i>
                            <h3>{{ $value['title'] }}</h3>
                            <p>{{ $value['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">
            <div class="fe-cta fe-reveal">
                <div class="fe-hero-blob fe-hero-blob-1"></div>
                <div class="row align-items-center g-4 position-relative">
                    <div class="col-lg-8">
                        <h2>{{ __('Want to know more?') }}</h2>
                        <p>{{ __('Browse the course catalogue or talk to our team about the right programme for you.') }}</p>
                    </div>
                    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                        <a href="{{ route('frontend.courses.index') }}" class="btn fe-btn-outline-light"><i class="ti ti-book"></i>{{ __('Courses') }}</a>
                        <a href="{{ route('frontend.contact') }}" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
