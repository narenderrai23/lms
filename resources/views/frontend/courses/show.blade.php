@extends('frontend.layouts.app')

@use('App\Support\Frontend')
@use('Modules\Course\Enums\ContentType')

@section('title', $course->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($course->summary ?: $course->description ?: setting('meta_description')), 155))
@section('meta_image', $course->thumbnail_url ? asset($course->thumbnail_url) : asset(setting('meta_image', 'img/logo-with-text.png')))

@php
    $languages   = implode(', ', Frontend::languages($course));
    $description = Frontend::richText($course->description);
    $kinds = [
        'theory'     => __('Theory'),
        'practical'  => __('Practical'),
        'live'       => __('Live class'),
        'assessment' => __('Assessment'),
    ];
@endphp

@section('content')

    {{-- ── Course hero ──────────────────────────────────────────────── --}}
    <section class="fe-page-hero fe-course-hero">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="container position-relative">
            <nav class="fe-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('frontend.index') }}">{{ __('Home') }}</a>
                <span>/</span>
                <a href="{{ route('frontend.courses.index') }}">{{ __('Courses') }}</a>
                <span>/</span>
                <span>{{ $course->title }}</span>
            </nav>

            <div class="row">
                <div class="col-lg-8">
                    <span class="fe-eyebrow"><i class="ti ti-hash"></i>{{ $course->code }}</span>
                    <h1>{{ $course->title }}</h1>
                    @if (filled($course->summary))
                        <p>{{ $course->summary }}</p>
                    @endif

                    <div class="fe-chips">
                        <span class="fe-pill"><i class="ti ti-clock"></i>{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</span>
                        <span class="fe-pill"><i class="ti ti-layout-list"></i>{{ trans_choice(':count module|:count modules', $course->modules_count) }}</span>
                        <span class="fe-pill"><i class="ti ti-files"></i>{{ trans_choice(':count lesson|:count lessons', $lessonCount) }}</span>
                        <span class="fe-pill"><i class="ti ti-language"></i>{{ $languages }}</span>
                        @if ($course->enrollments_count > 0)
                            <span class="fe-pill"><i class="ti ti-users"></i>{{ trans_choice(':count learner enrolled|:count learners enrolled', $course->enrollments_count) }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="fe-section pt-4 pt-lg-5">
        <div class="container">
            <div class="row g-4 g-lg-5">

                {{-- ── Main column ──────────────────────────────────── --}}
                <div class="col-lg-8">

                    <div class="fe-block mb-4 fe-reveal">
                        <h2>{{ __('About this course') }}</h2>
                        @if ($description !== '')
                            <div class="fe-prose">{!! $description !!}</div>
                        @else
                            <p class="text-muted mb-0">{{ __('A detailed description will be published soon. Send us an enquiry and we will share the full course outline with you.') }}</p>
                        @endif
                    </div>

                    <div class="fe-block fe-curriculum mb-4 fe-reveal">
                        <h2>{{ __('Curriculum') }}</h2>

                        @if ($course->modules->isEmpty())
                            <p class="text-muted mb-0">{{ __('The curriculum for this course is being finalised.') }}</p>
                        @else
                            <p class="text-muted small">{{ __('Lesson titles are shown for reference. Lessons become available in the student portal after enrolment.') }}</p>

                            <div class="accordion" id="feCurriculum">
                                @foreach ($course->modules as $module)
                                    <div class="accordion-item">
                                        <h3 class="accordion-header">
                                            <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button"
                                                    data-bs-toggle="collapse" data-bs-target="#feModule{{ $module->id }}"
                                                    aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="feModule{{ $module->id }}">
                                                <span class="fe-mod-num">{{ $module->position }}</span>
                                                <span class="fe-mod-title">
                                                    {{ $module->title }}
                                                    <small>{{ trans_choice(':count lesson|:count lessons', $module->contents->count()) }}</small>
                                                </span>
                                                <span class="fe-mod-kind">{{ $kinds[$module->kind] ?? ucfirst($module->kind) }}</span>
                                            </button>
                                        </h3>
                                        <div id="feModule{{ $module->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#feCurriculum">
                                            <div class="accordion-body pt-2">
                                                @if (filled($module->summary))
                                                    <p class="text-muted small mb-2">{{ $module->summary }}</p>
                                                @endif

                                                <ul class="fe-lessons">
                                                    @forelse ($module->contents as $content)
                                                        <li>
                                                            <i class="{{ ContentType::iconFor($content->type) }}"
                                                               style="color: {{ ContentType::colorFor($content->type) }}; background: {{ ContentType::colorFor($content->type) }}1a;"></i>
                                                            <span>{{ $content->title }}</span>
                                                            <i class="ti ti-lock fe-lock" title="{{ __('Available after enrolment') }}" aria-label="{{ __('Available after enrolment') }}"></i>
                                                        </li>
                                                    @empty
                                                        <li class="text-muted">{{ __('Lessons for this module are coming soon.') }}</li>
                                                    @endforelse
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($centers->isNotEmpty())
                        <div class="fe-block mb-4 fe-reveal">
                            <h2>{{ __('Available at these centers') }}</h2>
                            <div class="row g-3">
                                @foreach ($centers as $center)
                                    <div class="col-md-6">
                                        @include('frontend.partials.center-card', ['center' => $center])
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ── Sidebar ──────────────────────────────────────── --}}
                <aside class="col-lg-4">
                    <div class="fe-sidebar-card fe-reveal" style="--delay: 100ms">
                        <div class="fe-course-thumb">
                            <div class="fe-course-thumb-fallback"><i class="ti ti-book"></i></div>
                            @if ($course->thumbnail_url)
                                <img src="{{ asset($course->thumbnail_url) }}" alt="{{ $course->title }}" onerror="this.remove()">
                            @endif
                        </div>

                        <div class="fe-sidebar-body">
                            <div class="fe-sidebar-price">{{ Frontend::feeLabel($course) }}</div>
                            <small class="text-muted">{{ __('Course fee') }}</small>

                            <div class="d-grid gap-2 mt-3">
                                <a href="{{ route('frontend.contact', ['course' => $course->slug]) }}" class="btn fe-btn-primary">
                                    <i class="ti ti-message-circle"></i>{{ __('Enquire about this course') }}
                                </a>
                                @if (auth('student')->check())
                                    <a href="{{ route('student.portal.courses.index') }}" class="btn fe-btn-outline">
                                        <i class="ti ti-books"></i>{{ __('Go to my courses') }}
                                    </a>
                                @else
                                    <a href="{{ route('student.login') }}" class="btn fe-btn-outline">
                                        <i class="ti ti-login"></i>{{ __('Already enrolled? Sign in') }}
                                    </a>
                                @endif
                            </div>

                            <ul class="fe-facts">
                                <li><span><i class="ti ti-clock"></i>{{ __('Duration') }}</span><strong>{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</strong></li>
                                <li><span><i class="ti ti-layout-list"></i>{{ __('Modules') }}</span><strong>{{ $course->modules_count }}</strong></li>
                                <li><span><i class="ti ti-files"></i>{{ __('Lessons') }}</span><strong>{{ $lessonCount }}</strong></li>
                                <li><span><i class="ti ti-language"></i>{{ __('Languages') }}</span><strong>{{ $languages }}</strong></li>
                                <li><span><i class="ti ti-hash"></i>{{ __('Course code') }}</span><strong>{{ $course->code }}</strong></li>
                            </ul>

                            @if ($contentTypes->isNotEmpty())
                                <div class="mt-3">
                                    <small class="text-muted d-block mb-2 fw-semibold">{{ __("What's inside") }}</small>
                                    <div class="fe-mix">
                                        @foreach ($contentTypes as $type => $count)
                                            <span><i class="{{ ContentType::iconFor($type) }}"></i>{{ $count }} {{ ucfirst($type) }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- ── Related courses ──────────────────────────────────────────── --}}
    @if ($related->isNotEmpty())
        <section class="fe-section fe-section-alt">
            <div class="container">
                <div class="fe-section-head fe-reveal">
                    <div>
                        <span class="fe-kicker">{{ __('More courses') }}</span>
                        <h2>{{ __('You may also like') }}</h2>
                    </div>
                    <a href="{{ route('frontend.courses.index') }}" class="fe-link">{{ __('View all courses') }} <i class="ti ti-arrow-right"></i></a>
                </div>
                <div class="row g-4">
                    @foreach ($related as $other)
                        <div class="col-md-6 col-lg-4 fe-reveal" style="--delay: {{ $loop->index * 70 }}ms">
                            @include('frontend.partials.course-card', ['course' => $other])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

@endsection
