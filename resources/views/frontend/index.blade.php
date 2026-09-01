{{--
    The public website, as a single page. Sections are reached through
    #anchors from the header (includes/navbar) and the footer:

      #home     hero + headline counters
      #courses  the full catalogue with client-side search; each card opens
                a detail modal (partials/course-modal, addressable as /#course-{slug})
      #about    story, values and how it works
      #centers  the Centre Locator (jVectorMap India map + state pills) over the
                active centers grouped by state, searchable
      #contact  contact details + the enquiry form (POST frontend.contact.send)

    Data comes from FrontendController::index; behaviour from public/assets/js/frontend.js.
--}}
@extends('frontend.layouts.app')

@use('App\Support\Frontend')
@use('Illuminate\Support\Str')

@section('title', __('Home'))

@php
    $brand    = setting('app_name', config('app.name'));
    $story    = (string) setting('app_description');
    $address  = setting('address');
    $phone    = setting('phone_number');
    $email    = setting('email');
    $whatsapp = setting('whatsapp_url');
    $spot     = $courses->first();

    // A failed submission re-selects what the visitor chose; otherwise ?course= wins.
    $selectedCourseId = (int) (old('course_id') ?: $selectedCourseId);
@endphp

{{-- Centre Locator: jVectorMap needs jQuery, so both (plus the India map) are
     loaded on this page only. They are plain scripts, so they run before the
     deferred frontend.js that initialises the map. --}}
@if ($centers->isNotEmpty())
    @push('after-styles')
        <link rel="stylesheet" href="{{ asset('assets/css/jquery-jvectormap.min.css') }}">
    @endpush

    @push('after-scripts')
        <script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
        <script src="{{ asset('assets/js/jquery-jvectormap.min.js') }}"></script>
        <script src="{{ asset('assets/js/jquery-jvectormap-in-mill.js') }}"></script>
    @endpush
@endif

@section('content')

    {{-- ── Home / hero ──────────────────────────────────────────────── --}}
    <section class="fe-hero" id="home">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="fe-hero-blob fe-hero-blob-2"></div>

        <div class="container position-relative">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 fe-reveal">
                    <span class="fe-eyebrow"><i class="ti ti-certificate"></i>{{ __('Professional beauty & wellness training') }}</span>

                    <h1 class="fe-hero-title">
                        {{ __('Build a career in') }} <em>{{ __('beauty, wellness & aesthetics') }}</em>
                    </h1>

                    <p class="fe-hero-lead">
                        {{ __('Learn from industry experts through day-wise video lessons, study material and assessments — online, in your language, and backed by :brand centers across the country.', ['brand' => $brand]) }}
                    </p>

                    <div class="fe-hero-actions">
                        <a href="#courses" class="btn fe-btn-primary btn-lg">
                            <i class="ti ti-book"></i>{{ __('Explore Courses') }}
                        </a>
                        <a href="#contact" class="btn fe-btn-outline-light btn-lg">
                            <i class="ti ti-message-circle"></i>{{ __('Talk to us') }}
                        </a>
                    </div>

                    <div class="fe-hero-trust">
                        <span><i class="ti ti-device-tv"></i>{{ __('Video lessons') }}</span>
                        <span><i class="ti ti-clipboard-check"></i>{{ __('Assessment tests') }}</span>
                        <span><i class="ti ti-award"></i>{{ __('Certification') }}</span>
                    </div>
                </div>

                <div class="col-lg-6 fe-reveal" style="--delay: 120ms">
                    <div class="fe-hero-visual">
                        <div class="fe-hero-card">
                            <div class="fe-hero-card-head">
                                <span class="fe-hero-card-dot"></span>
                                <span class="fe-hero-card-dot"></span>
                                <span class="fe-hero-card-dot"></span>
                            </div>

                            <div class="fe-hero-spot">
                                @if ($spot && $spot->thumbnail_url)
                                    <img class="fe-hero-spot-thumb" src="{{ asset($spot->thumbnail_url) }}" alt=""
                                         onerror="this.outerHTML = '<div class=&quot;fe-hero-spot-thumb&quot;><i class=&quot;ti ti-school&quot;></i></div>'">
                                @else
                                    <div class="fe-hero-spot-thumb"><i class="ti ti-school"></i></div>
                                @endif
                                <div class="flex-grow-1 min-w-0">
                                    <h6 class="text-truncate">{{ $spot?->title ?? __('Your next course') }}</h6>
                                    <small>
                                        @if ($spot)
                                            {{ trans_choice(':count module|:count modules', $spot->modules_count) }}
                                            · {{ trans_choice(':count week|:count weeks', $spot->duration_weeks) }}
                                        @else
                                            {{ __('Modules, lessons & assessments') }}
                                        @endif
                                    </small>
                                    <div class="fe-hero-progress" aria-hidden="true"><span></span></div>
                                </div>
                            </div>

                            <ul class="fe-hero-list">
                                <li>
                                    <i class="ti ti-player-play"></i>
                                    <span>{{ __('Day-wise video lessons') }}</span>
                                    <em>{{ __('New lessons unlock as you progress') }}</em>
                                </li>
                                <li>
                                    <i class="ti ti-file-text"></i>
                                    <span>{{ __('Notes, PDFs & mind maps') }}</span>
                                    <em>{{ __('All your study material in one place') }}</em>
                                </li>
                                <li>
                                    <i class="ti ti-award"></i>
                                    <span>{{ __('Assessments & certificate') }}</span>
                                    <em>{{ __('Pass the final exam to get certified') }}</em>
                                </li>
                            </ul>
                        </div>

                        @if ($stats['students'] > 0)
                            <div class="fe-float fe-float-1">
                                <i class="ti ti-users-group"></i>{{ number_format($stats['students']) }}+ {{ __('learners') }}
                            </div>
                        @endif
                        @if ($stats['centers'] > 0)
                            <div class="fe-float fe-float-2">
                                <i class="ti ti-map-pin"></i>{{ trans_choice(':count center|:count centers', $stats['centers']) }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ── Stats strip ──────────────────────────────────────────────── --}}
    <section class="fe-stats">
        <div class="container">
            <div class="row g-3">
                @foreach ([
                    ['icon' => 'ti ti-book',        'value' => $stats['courses'],  'label' => __('Courses')],
                    ['icon' => 'ti ti-building',    'value' => $stats['centers'],  'label' => __('Centers')],
                    ['icon' => 'ti ti-chalkboard',  'value' => $stats['trainers'], 'label' => __('Expert trainers')],
                    ['icon' => 'ti ti-users-group', 'value' => $stats['students'], 'label' => __('Learners')],
                ] as $stat)
                    <div class="col-6 col-lg-3">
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
    </section>

    {{-- ── Courses ──────────────────────────────────────────────────── --}}
    <section class="fe-section" id="courses">
        <div class="container">
            <div class="fe-section-head fe-reveal">
                <div>
                    <span class="fe-kicker">{{ __('Courses') }}</span>
                    <h2>{{ __('Our courses') }}</h2>
                    <p>{{ __('Structured, practical programmes with video lessons, study material and assessments. Open a course for the full curriculum, then send us an enquiry to get enrolled.') }}</p>
                </div>
                @if ($courses->isNotEmpty())
                    <div class="fe-search" role="search">
                        <label for="feCourseSearch" class="visually-hidden">{{ __('Search courses') }}</label>
                        <input type="search" id="feCourseSearch" class="form-control" data-fe-filter="#feCourseList"
                               placeholder="{{ __('Search courses by name or code…') }}" autocomplete="off">
                    </div>
                @endif
            </div>

            @if ($courses->isEmpty())
                <div class="fe-empty">
                    <i class="ti ti-book-off"></i>
                    <h3 class="h5 fw-bold">{{ __('Courses are on their way') }}</h3>
                    <p class="mb-3">{{ __('We are putting the final touches on our programmes. Get in touch and we will let you know when enrolment opens.') }}</p>
                    <a href="#contact" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                </div>
            @else
                <div id="feCourseList">
                    <p class="text-muted small mb-4">
                        {{ __('Showing') }} <strong data-fe-count>{{ $courses->count() }}</strong>
                        {{ trans_choice('of :count course|of :count courses', $courses->count()) }}
                    </p>

                    <div class="row g-4">
                        @foreach ($courses as $course)
                            <div class="col-md-6 col-lg-4 fe-reveal" style="--delay: {{ ($loop->index % 3) * 70 }}ms"
                                 data-search="{{ Str::lower(trim($course->title.' '.$course->code.' '.$course->summary)) }}">
                                @include('frontend.partials.course-card', ['course' => $course])
                            </div>
                        @endforeach
                    </div>

                    <div class="fe-empty mt-4" data-fe-empty hidden>
                        <i class="ti ti-search-off"></i>
                        <h3 class="h5 fw-bold">{{ __('No courses match your search') }}</h3>
                        <p class="mb-3">{{ __('Try a different keyword, or tell us what you are looking for.') }}</p>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <button type="button" class="btn fe-btn-outline" data-fe-clear><i class="ti ti-x"></i>{{ __('Clear search') }}</button>
                            <a href="#contact" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ── Why learn with us ────────────────────────────────────────── --}}
    <section class="fe-section fe-section-alt" id="why-us">
        <div class="container">
            <div class="fe-section-head fe-reveal">
                <div>
                    <span class="fe-kicker">{{ __('Why :brand', ['brand' => $brand]) }}</span>
                    <h2>{{ __('Everything you need to learn — and get hired') }}</h2>
                </div>
            </div>

            <div class="row g-4">
                @foreach ([
                    ['icon' => 'ti ti-chalkboard',     'title' => __('Industry-expert trainers'),  'text' => __('Learn from certified professionals who train and work in real clinics every day.')],
                    ['icon' => 'ti ti-player-play',    'title' => __('Video-first lessons'),       'text' => __('Watch high-quality lessons at your own pace, on any device, with progress tracking.')],
                    ['icon' => 'ti ti-clipboard-check','title' => __('Assessments & certificate'), 'text' => __('Module tests and a final exam confirm your skills — pass to earn your certificate.')],
                    ['icon' => 'ti ti-language',       'title' => __('Learn in your language'),    'text' => __('Courses and assessments are available in English and regional languages.')],
                    ['icon' => 'ti ti-calendar-time',  'title' => __('Day-wise release'),          'text' => __('Lessons unlock day by day so you build skills step by step, without overwhelm.')],
                    ['icon' => 'ti ti-building',       'title' => __('Hands-on at our centers'),   'text' => __('Batches run at our centers, so practical training is supervised by a trainer.')],
                ] as $feature)
                    <div class="col-md-6 col-lg-4 fe-reveal" style="--delay: {{ $loop->index * 60 }}ms">
                        <div class="fe-feature">
                            <i class="{{ $feature['icon'] }}"></i>
                            <h3>{{ $feature['title'] }}</h3>
                            <p>{{ $feature['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ── About ────────────────────────────────────────────────────── --}}
    <section class="fe-section" id="about">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 fe-reveal">
                    <span class="fe-kicker">{{ __('About :brand', ['brand' => $brand]) }}</span>
                    <h2 class="fe-h2 mb-3">{{ __('Trusted expertise, now as structured learning') }}</h2>
                    <div class="fe-prose">
                        @if (filled($story))
                            <p>{{ $story }}</p>
                        @endif
                        <p>{{ __('The academy brings that same expertise to the classroom. Every course is designed with the professionals who deliver treatments every day, combining video lessons and study material online with supervised practical training at our centers.') }}</p>
                        <p>{{ __('Learners progress module by module, take assessment tests along the way and finish with a final exam — earning a certificate that reflects real, job-ready skills.') }}</p>
                    </div>
                </div>

                <div class="col-lg-6 fe-reveal" style="--delay: 100ms">
                    <div class="row g-3">
                        @foreach ([
                            ['icon' => 'ti ti-heart-handshake', 'title' => __('Learner first'),       'text' => __('Clear structure, progress tracking and support from trainers so nobody gets left behind.')],
                            ['icon' => 'ti ti-microscope',      'title' => __('Clinically grounded'), 'text' => __('Content is built with practising professionals and updated as techniques and technology evolve.')],
                            ['icon' => 'ti ti-certificate',     'title' => __('Skills that count'),   'text' => __('Assessments and a final exam make sure the certificate reflects what you can actually do.')],
                            ['icon' => 'ti ti-world',           'title' => __('Accessible to all'),   'text' => __('Courses in English and regional languages, at centers across the country and online.')],
                        ] as $value)
                            <div class="col-sm-6">
                                <div class="fe-feature fe-feature-sm">
                                    <i class="{{ $value['icon'] }}"></i>
                                    <h3>{{ $value['title'] }}</h3>
                                    <p>{{ $value['text'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ── How it works ─────────────────────────────────────────────── --}}
    <section class="fe-section fe-section-alt" id="how-it-works">
        <div class="container">
            <div class="fe-section-head fe-reveal">
                <div>
                    <span class="fe-kicker">{{ __('How it works') }}</span>
                    <h2>{{ __('From enquiry to certificate in three steps') }}</h2>
                </div>
            </div>

            <div class="row g-4 pt-2">
                @foreach ([
                    ['title' => __('Enquire & enrol'), 'text' => __('Pick a course, send us an enquiry and our team will enrol you at the nearest center.')],
                    ['title' => __('Learn online'),    'text' => __('Sign in to the student portal for video lessons, notes, mind maps and assessment tests.')],
                    ['title' => __('Get certified'),   'text' => __('Complete every module, pass the final exam and receive your course-completion certificate.')],
                ] as $step)
                    <div class="col-md-4 fe-reveal" style="--delay: {{ $loop->index * 80 }}ms">
                        <div class="fe-step">
                            <span class="fe-step-num">{{ __('Step') }} {{ $loop->iteration }}</span>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ── Centers ──────────────────────────────────────────────────── --}}
    <section class="fe-section" id="centers">
        <div class="container">
            <div class="fe-section-head fe-reveal">
                <div>
                    <span class="fe-kicker">{{ __('Centers') }}</span>
                    <h2>{{ __('Train at a center near you') }}</h2>
                    <p>{{ __('Practical training and batches run at our centers. Find the one closest to you and get in touch.') }}</p>
                </div>
                @if ($centers->isNotEmpty())
                    <div class="fe-search" role="search">
                        <label for="feCenterSearch" class="visually-hidden">{{ __('Search centers') }}</label>
                        <input type="search" id="feCenterSearch" class="form-control" data-fe-filter="#feCenterList"
                               placeholder="{{ __('Search by city, state or center name…') }}" autocomplete="off">
                    </div>
                @endif
            </div>

            @if ($centers->isEmpty())
                <div class="fe-empty">
                    <i class="ti ti-building-off"></i>
                    <h3 class="h5 fw-bold">{{ __('Center details are coming soon') }}</h3>
                    <p class="mb-3">{{ __('Contact us and we will point you to the nearest center.') }}</p>
                    <a href="#contact" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                </div>
            @else
                <div id="feCenterList">

                    {{-- ── Centre Locator: the India map plus one pill per state — both
                         narrow the list below (frontend.js, "Centre Locator"). ── --}}
                    <div class="fe-locator fe-reveal">
                        <div class="row g-4 align-items-stretch">
                            <div class="col-lg-8">
                                <div class="fe-map" id="feCenterMap" aria-label="{{ __('Map of India showing the states we have centers in') }}"></div>
                                <script type="application/json" id="feCenterMapData">@json($locatorMap)</script>
                            </div>

                            <div class="col-lg-4">
                                <div class="fe-locator-panel">
                                    <span class="fe-kicker"><i class="ti ti-map-pin me-1"></i>{{ __('Centre Locator') }}</span>
                                    <h3>{{ __('Find a center near you') }}</h3>
                                    <p>{{ __('Tap a state on the map, or pick one below, to see its centers.') }}</p>

                                    <div class="fe-locator-states" role="group" aria-label="{{ __('Filter centers by state') }}">
                                        <button type="button" class="fe-state-pill is-active" data-fe-region="" aria-pressed="true">
                                            {{ __('All states') }} <span>{{ $centers->count() }}</span>
                                        </button>
                                        @foreach ($centerGroups as $stateName => $stateCenters)
                                            <button type="button" class="fe-state-pill" data-fe-region="{{ $regionKeys[$stateName] }}" aria-pressed="false">
                                                {{ $stateName }} <span>{{ $stateCenters->count() }}</span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="fe-locator-legend">
                                        <span><i class="fe-legend-gold"></i>{{ __('States with centers') }}</span>
                                        <span><i class="fe-legend-marker"></i>{{ __('Number of centers') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="text-muted small mb-2 d-flex flex-wrap align-items-center gap-2" data-fe-results>
                        <span>
                            {{ __('Showing') }} <strong data-fe-count>{{ $centers->count() }}</strong>
                            {{ trans_choice('of :count center|of :count centers', $centers->count()) }}
                            {{ trans_choice('across :count location|across :count locations', $centerGroups->count()) }}
                        </span>
                        <span class="fe-filter-chip" data-fe-region-chip hidden>
                            <i class="ti ti-map-pin"></i><span data-fe-region-name></span>
                            <button type="button" data-fe-clear-region aria-label="{{ __('Show all states') }}" title="{{ __('Show all states') }}"><i class="ti ti-x"></i></button>
                        </span>
                    </p>

                    @foreach ($centerGroups as $stateName => $stateCenters)
                        <div class="fe-group" data-fe-group data-region="{{ $regionKeys[$stateName] }}" data-name="{{ $stateName }}">
                            <h3 class="fe-group-title fe-reveal">
                                {{ $stateName }}
                                <span>{{ trans_choice(':count center|:count centers', $stateCenters->count()) }}</span>
                            </h3>

                            <div class="row g-4">
                                @foreach ($stateCenters as $center)
                                    <div class="col-md-6 col-lg-4 fe-reveal" style="--delay: {{ ($loop->index % 3) * 60 }}ms"
                                         data-search="{{ Str::lower(implode(' ', array_filter([$center->name, $center->city, $stateName, $center->address]))) }}">
                                        @include('frontend.partials.center-card', ['center' => $center])
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="fe-empty mt-4" data-fe-empty hidden>
                        <i class="ti ti-map-off"></i>
                        <h3 class="h5 fw-bold">{{ __('No centers match your search') }}</h3>
                        <p class="mb-3">{{ __('Try another city, or contact us and we will point you to the nearest center.') }}</p>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <button type="button" class="btn fe-btn-outline" data-fe-clear><i class="ti ti-x"></i>{{ __('Clear search') }}</button>
                            <a href="#contact" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ── Contact ──────────────────────────────────────────────────── --}}
    <section class="fe-section fe-section-alt" id="contact">
        <div class="container">
            <div class="fe-section-head fe-reveal">
                <div>
                    <span class="fe-kicker">{{ __('Contact') }}</span>
                    <h2>{{ __('Get in touch') }}</h2>
                    <p>{{ __('Questions about a course, fees or enrolment? Send us a message and our team will call you back.') }}</p>
                </div>
            </div>

            <div class="row g-4 g-lg-5">
                <div class="col-lg-5">
                    <div class="d-flex flex-column gap-3 fe-reveal">
                        @if (filled($address))
                            <div class="fe-info">
                                <i class="ti ti-map-pin"></i>
                                <div><strong>{{ __('Head office') }}</strong><span>{{ $address }}</span></div>
                            </div>
                        @endif
                        @if (filled($phone))
                            <div class="fe-info">
                                <i class="ti ti-phone"></i>
                                <div><strong>{{ __('Call us') }}</strong><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></div>
                            </div>
                        @endif
                        @if (filled($email))
                            <div class="fe-info">
                                <i class="ti ti-mail"></i>
                                <div><strong>{{ __('Email') }}</strong><a href="mailto:{{ $email }}">{{ $email }}</a></div>
                            </div>
                        @endif
                        @if (filled($whatsapp) && $whatsapp !== '#')
                            <div class="fe-info">
                                <i class="ti ti-brand-whatsapp"></i>
                                <div><strong>{{ __('WhatsApp') }}</strong><a href="{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('Chat with us') }}</a></div>
                            </div>
                        @endif
                        <div class="fe-info">
                            <i class="ti ti-building"></i>
                            <div>
                                <strong>{{ __('Visit a center') }}</strong>
                                <a href="#centers">{{ __('See all our centers') }} <i class="ti ti-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="fe-block fe-form fe-reveal" style="--delay: 80ms" id="feContactForm">
                        <h2>{{ __('Send us a message') }}</h2>

                        @if (session('contact_sent'))
                            <div class="alert alert-success d-flex gap-2 align-items-start" role="status">
                                <i class="ti ti-circle-check fs-5"></i>
                                <div>
                                    <strong>{{ __('Thank you!') }}</strong>
                                    {{ __('We have received your enquiry and will get back to you shortly.') }}
                                </div>
                            </div>
                        @endif

                        @if (session('contact_error'))
                            <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
                                <i class="ti ti-alert-circle fs-5"></i>
                                <div>{{ session('contact_error') }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('frontend.contact.send') }}" novalidate>
                            @csrf

                            {{-- Honeypot: hidden from people, filled by bots. --}}
                            <div class="fe-hp" aria-hidden="true">
                                <label for="website">{{ __('Website') }}</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">{{ __('Your name') }} <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100"
                                           class="form-control @error('name') is-invalid @enderror" autocomplete="name">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label">{{ __('Email address') }} <span class="text-danger">*</span></label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="191"
                                           class="form-control @error('email') is-invalid @enderror" autocomplete="email">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="phone" class="form-label">{{ __('Phone number') }}</label>
                                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20"
                                           class="form-control @error('phone') is-invalid @enderror" autocomplete="tel">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="course_id" class="form-label">{{ __('Course of interest') }}</label>
                                    <select id="course_id" name="course_id" class="form-select @error('course_id') is-invalid @enderror">
                                        <option value="">{{ __('Not sure yet') }}</option>
                                        @foreach ($courses as $c)
                                            <option value="{{ $c->id }}" @selected($selectedCourseId === $c->id)>{{ $c->title }}</option>
                                        @endforeach
                                    </select>
                                    @error('course_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label for="message" class="form-label">{{ __('Message') }} <span class="text-danger">*</span></label>
                                    <textarea id="message" name="message" rows="5" required minlength="10" maxlength="2000"
                                              class="form-control @error('message') is-invalid @enderror"
                                              placeholder="{{ __('Tell us a little about what you are looking for…') }}">{{ old('message') }}</textarea>
                                    @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <small class="text-muted">
                                        {{ __('By sending this form you agree to our') }}
                                        <a href="{{ route('frontend.privacy') }}" class="fe-link">{{ __('privacy policy') }}</a>.
                                    </small>
                                    <button type="submit" class="btn fe-btn-primary btn-lg">
                                        <i class="ti ti-send"></i>{{ __('Send message') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ── Course detail modals (opened from the cards; addressable as /#course-{slug}) ── --}}
    @foreach ($courses as $course)
        @include('frontend.partials.course-modal', [
            'course' => $course,
            'courseCenters' => $centersByCourse->get($course->id, collect()),
        ])
    @endforeach

@endsection
