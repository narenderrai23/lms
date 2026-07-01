{{--
    Course hero header — cover, title, status/slug, summary and stat chips.
    Shared by the classic show page and the full-page Livewire editor (CourseShow).

    Requires: $course, $module_name (e.g. 'courses'), $module_icon.
--}}
@php
    $coverMedia = $course->getMedia($module_name)->first();
    $coverThumb = $coverMedia
        ? ($coverMedia->hasGeneratedConversion('thumb300')
            ? $coverMedia->getUrl('thumb300')
            : $coverMedia->getUrl())
        : null;

    $moduleCount = $course->modules->count();
    $contentCount = $course->modules->sum(fn ($m) => $m->contents->count());
    $studentCount = $course->enrollments->count();
@endphp
<div class="card course-hero">
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row gap-4">
            {{-- Cover --}}
            <div class="course-hero__cover">
                @if ($coverMedia)
                    <a href="{{ asset($coverMedia->getUrl()) }}" data-lightbox="image-set"
                        data-title="{{ $course->title }}">
                        <img src="{{ asset($coverThumb) }}" alt="{{ $course->title }}">
                    </a>
                    <x-library.lightbox />
                @else
                    <div class="course-hero__cover-empty">
                        <i class="{{ $module_icon }}"></i>
                    </div>
                @endif
            </div>

            {{-- Title + meta --}}
            <div class="flex-fill min-w-0">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h3 class="course-hero__title mb-1">{{ $course->title }}</h3>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            @if ($course->status == 1)
                                <span class="badge bg-success-subtle text-success"><i class="ti ti-circle-filled me-1"
                                        style="font-size:8px;"></i>@lang('course::text.active')</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary"><i
                                        class="ti ti-circle-filled me-1"
                                        style="font-size:8px;"></i>@lang('course::text.inactive')</span>
                            @endif
                            <span class="text-muted small"><i class="ti ti-link me-1"></i>{{ $course->slug }}</span>
                        </div>
                    </div>
                    @can('edit_' . $module_name)
                        <a href="{{ route("backend.$module_name.edit", $course->id) }}"
                            class="btn btn-primary btn-sm flex-shrink-0">
                            <i class="ti ti-pencil me-1"></i>{{ __('Edit') }}
                        </a>
                    @endcan
                </div>

                @if ($course->summary)
                    <p class="text-muted mt-2 mb-3">{{ $course->summary }}</p>
                @endif

                {{-- Stat chips --}}
                <div class="course-stats">
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#eef2ff;color:#6366f1;"><i
                                class="ti ti-list-check"></i></span>
                        <span><strong>{{ $moduleCount }}</strong><small>@lang('course::text.modules_and_content')</small></span>
                    </div>
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#ecfdf5;color:#10b981;"><i
                                class="ti ti-files"></i></span>
                        <span><strong>{{ $contentCount }}</strong><small>@lang('course::text.content_title')</small></span>
                    </div>
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#fff7ed;color:#f97316;"><i
                                class="ti ti-users"></i></span>
                        <span><strong>{{ $studentCount }}</strong><small>@lang('course::text.enrolled_students')</small></span>
                    </div>
                    <div class="course-stat">
                        <span class="course-stat__icon" style="background:#fef2f2;color:#ef4444;"><i
                                class="ti ti-calendar-week"></i></span>
                        <span><strong>{{ $course->duration_weeks }}</strong><small>@lang('course::text.duration_weeks')</small></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
