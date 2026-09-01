{{-- Course detail modal — everything the course page used to show, on the
     single page. Its id "course-{slug}" makes it addressable as /#course-{slug}
     (public/assets/js/frontend.js opens it from the hash and keeps the hash in
     sync). Expects $course with `media` and `modules.contents` eager-loaded plus
     `modules_count` / `enrollments_count`, and $courseCenters — the active
     centers running a batch of the course (each with `state` loaded). --}}
@use('App\Support\Frontend')
@use('Modules\Course\Enums\ContentType')

@php
    $id           = 'course-'.$course->slug;
    $languages    = implode(', ', Frontend::languages($course));
    $description  = Frontend::richText($course->description);
    $lessonCount  = $course->modules->sum(fn ($module) => $module->contents->count());
    $contentTypes = $course->modules->flatMap(fn ($module) => $module->contents)->countBy('type')->sortDesc();
    $kinds = [
        'theory'     => __('Theory'),
        'practical'  => __('Practical'),
        'live'       => __('Live class'),
        'assessment' => __('Assessment'),
    ];
@endphp

<div class="modal fade fe-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div class="fe-hero-blob fe-hero-blob-1"></div>
                <div class="position-relative flex-grow-1 min-w-0">
                    <span class="fe-eyebrow"><i class="ti ti-hash"></i>{{ $course->code }}</span>
                    <h2 class="modal-title" id="{{ $id }}-title">{{ $course->title }}</h2>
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
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>

            <div class="modal-body">
                <div class="row g-4">

                    {{-- ── Main column ──────────────────────────────── --}}
                    <div class="col-lg-8">
                        <div class="fe-block mb-4">
                            <h3>{{ __('About this course') }}</h3>
                            @if ($description !== '')
                                <div class="fe-prose">{!! $description !!}</div>
                            @else
                                <p class="text-muted mb-0">{{ __('A detailed description will be published soon. Send us an enquiry and we will share the full course outline with you.') }}</p>
                            @endif
                        </div>

                        <div class="fe-block fe-curriculum mb-4">
                            <h3>{{ __('Curriculum') }}</h3>

                            @if ($course->modules->isEmpty())
                                <p class="text-muted mb-0">{{ __('The curriculum for this course is being finalised.') }}</p>
                            @else
                                <p class="text-muted small">{{ __('Lesson titles are shown for reference. Lessons become available in the student portal after enrolment.') }}</p>

                                <div class="accordion" id="feCurriculum{{ $course->id }}">
                                    @foreach ($course->modules as $module)
                                        <div class="accordion-item">
                                            <h4 class="accordion-header">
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
                                            </h4>
                                            <div id="feModule{{ $module->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#feCurriculum{{ $course->id }}">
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

                        @if ($courseCenters->isNotEmpty())
                            <div class="fe-block">
                                <h3>{{ __('Available at these centers') }}</h3>
                                <div class="row g-3">
                                    @foreach ($courseCenters as $center)
                                        <div class="col-md-6">
                                            @include('frontend.partials.center-card', ['center' => $center])
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- ── Sidebar ──────────────────────────────────── --}}
                    <aside class="col-lg-4">
                        <div class="fe-sidebar-card">
                            <div class="fe-course-thumb">
                                <div class="fe-course-thumb-fallback"><i class="ti ti-book"></i></div>
                                @if ($course->thumbnail_url)
                                    <img src="{{ asset($course->thumbnail_url) }}" alt="{{ $course->title }}" loading="lazy" onerror="this.remove()">
                                @endif
                            </div>

                            <div class="fe-sidebar-body">
                                <div class="fe-sidebar-price">{{ Frontend::feeLabel($course) }}</div>
                                <small class="text-muted">{{ __('Course fee') }}</small>

                                <div class="d-grid gap-2 mt-3">
                                    {{-- frontend.js closes the modal, pre-selects the course in the
                                         enquiry form and scrolls there; without JS the link reloads
                                         the page at /?course={slug}#contact, which does the same. --}}
                                    <a href="{{ Frontend::anchor('contact', ['course' => $course->slug]) }}" class="btn fe-btn-primary" data-fe-enquire="{{ $course->id }}">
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

        </div>
    </div>
</div>
