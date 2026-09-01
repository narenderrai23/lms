{{-- Catalogue course card. Every link opens the course's detail modal
     (partials/course-modal, id "course-{slug}"). Expects $course with `media`
     eager-loaded and `modules_count` selected (withCount('modules')). --}}
@use('App\Support\Frontend')

@php($modal = '#course-'.$course->slug)

<article class="fe-course-card">
    <a href="{{ $modal }}" class="fe-course-thumb" data-bs-toggle="modal" data-bs-target="{{ $modal }}" aria-hidden="true" tabindex="-1">
        {{-- The fallback is always rendered; the cover image sits on top and is
             removed if it fails to load (e.g. a missing/unreachable media file). --}}
        <div class="fe-course-thumb-fallback"><i class="ti ti-book"></i></div>
        @if ($course->thumbnail_url)
            <img src="{{ asset($course->thumbnail_url) }}" alt="" loading="lazy" onerror="this.remove()">
        @endif
        <span class="fe-chip">{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</span>
    </a>

    <div class="fe-course-body">
        <div class="fe-course-meta">
            <span><i class="ti ti-layout-list"></i>{{ trans_choice(':count module|:count modules', $course->modules_count) }}</span>
            <span><i class="ti ti-language"></i>{{ \Illuminate\Support\Str::limit(implode(', ', Frontend::languages($course)), 28) }}</span>
        </div>

        <h3><a href="{{ $modal }}" data-bs-toggle="modal" data-bs-target="{{ $modal }}">{{ $course->title }}</a></h3>

        @if (filled($course->summary))
            <p>{{ $course->summary }}</p>
        @endif

        <div class="fe-course-foot">
            <span class="fe-price">{{ Frontend::feeLabel($course) }}</span>
            <a href="{{ $modal }}" class="fe-link" data-bs-toggle="modal" data-bs-target="{{ $modal }}">
                {{ __('View course') }} <i class="ti ti-arrow-right"></i>
            </a>
        </div>
    </div>
</article>
