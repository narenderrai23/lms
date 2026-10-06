@extends('student::portal.layouts.app')

@section('title', $module->title)

@use('Modules\Course\Enums\ContentType')

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.portal.courses.index') }}">{{ __('My Courses') }}</a>
        <span class="sep">/</span>
        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}">{{ $enrollment->course->title }}</a>
        <span class="sep">/</span>
        <span>{{ $module->title }}</span>
    </div>

    <div class="lms-page-head animate-fade-up">
        <h1>{{ $module->title }}</h1>
        @if ($module->summary)
            <p>{{ $module->summary }}</p>
        @endif
    </div>

    <div class="lms-module">
        @forelse ($contents as $content)
            <div class="lms-lesson animate-fade-up" style="animation-delay: {{ $loop->index * 60 }}ms">
                <div class="lic"><i class="{{ ContentType::iconFor($content->type) }}"></i></div>
                <div>
                    <div class="ltitle">{{ $content->title }}</div>
                    <div class="lmeta">
                        {{ ucfirst($content->type) }}
                    </div>
                </div>
                <div class="lright">
                    <a href="{{ route('student.portal.courses.content', [$enrollment->course_id, $module->id, $content->id]) }}"
                       class="lms-btn lms-btn-primary lms-btn-sm">
                        <i class="ti ti-player-play"></i>{{ __('View') }}
                    </a>
                </div>
            </div>
        @empty
            @unless ($module->final_quiz ?? null)
                <div class="lms-lesson text-muted">{{ __('No content available yet.') }}</div>
            @endunless
        @endforelse

        @if ($module->final_quiz ?? null)
            <div class="lms-lesson">
                <div class="lic"><i class="ti ti-award"></i></div>
                <div>
                    <div class="ltitle">{{ $module->final_quiz->title }}</div>
                    <div class="lmeta">{{ __('Final Assessment · covers all modules') }} · {{ $module->final_quiz->pass_percentage }}% {{ __('to pass') }}</div>
                </div>
                <div class="lright">
                    <a href="{{ route('student.quizzes.show', $module->final_quiz->id) }}"
                       class="lms-btn lms-btn-primary lms-btn-sm">
                        <i class="ti ti-player-play"></i>{{ __('Take Test') }}
                    </a>
                </div>
            </div>
        @endif

        @if ($module->quiz && $module->quiz->is_published)
            <div class="lms-lesson">
                <div class="lic"><i class="ti ti-clipboard-check"></i></div>
                <div>
                    <div class="ltitle">{{ $module->quiz->title }}</div>
                    <div class="lmeta">{{ __('Assessment Test') }} · {{ $module->quiz->pass_percentage }}% {{ __('to pass') }}</div>
                </div>
                <div class="lright">
                    <a href="{{ route('student.quizzes.show', $module->quiz->id) }}"
                       class="lms-btn lms-btn-primary lms-btn-sm">
                        <i class="ti ti-player-play"></i>{{ __('Take Test') }}
                    </a>
                </div>
            </div>
        @endif
    </div>

@endsection
