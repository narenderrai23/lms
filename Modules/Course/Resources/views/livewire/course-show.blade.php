{{-- Version 1: full-page Livewire admin course editor. Single root element.
     @push produces no inline output, so the single-root rule is preserved. --}}
@push('after-styles')
    @include('course::backend.courses.partials.show-styles')
@endpush

<div>
    {{-- Course hero (shared with the classic page) --}}
    @include('course::backend.courses.partials.course-hero', ['module_name' => 'courses', 'module_icon' => 'ti ti-book'])

    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
        <span class="badge bg-primary-subtle text-primary d-inline-flex align-items-center gap-1">
            <i class="ti ti-bolt"></i> {{ __('Livewire page') }} · {{ __('default') }}
        </span>
        <a href="{{ route('backend.courses.show-classic', $course->id) }}" class="btn btn-outline-secondary btn-sm ms-auto">
            <i class="ti ti-arrow-left"></i> {{ __('Classic page') }}
        </a>
    </div>

    {{-- Tabbed sections --}}
    <ul class="nav nav-tabs mt-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-modules" type="button" role="tab">
                <i class="ti ti-list-check"></i>@lang('course::text.modules_and_content')
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-reels" type="button" role="tab">
                <i class="ti ti-movie"></i>@lang('course::text.type_reel')
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-students" type="button" role="tab">
                <i class="ti ti-users"></i>@lang('course::text.enrolled_students')
                <span class="badge bg-primary ms-1">{{ $course->enrollments->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link d-inline-flex align-items-center gap-1" data-bs-toggle="tab"
                data-bs-target="#tab-assessments" type="button" role="tab">
                <i class="ti ti-clipboard-check"></i>@lang('course::text.assessment_tests')
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-modules" role="tabpanel">
            <livewire:course.modules-manager :course-id="$course->id" :key="'modules-manager-'.$course->id" />
        </div>
        <div class="tab-pane fade" id="tab-reels" role="tabpanel">
            <livewire:course.reels-manager :course-id="$course->id" :key="'reels-manager-'.$course->id" />
        </div>
        <div class="tab-pane fade" id="tab-students" role="tabpanel">
            <livewire:course.enrollments-manager :course-id="$course->id" :key="'enrollments-manager-'.$course->id" />
        </div>
        <div class="tab-pane fade" id="tab-assessments" role="tabpanel">
            <livewire:course.assessments-manager :course-id="$course->id" :key="'assessments-manager-'.$course->id" />
            @if ($course->quizzes->isNotEmpty())
                <livewire:course.retakes-manager :course-id="$course->id" :key="'retakes-manager-'.$course->id" />
            @endif
        </div>
    </div>
</div>
