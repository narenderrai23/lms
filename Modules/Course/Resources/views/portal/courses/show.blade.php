@extends('student::portal.layouts.app')

@section('title', $enrollment->course->title)

@php
    $contentIcons = [
        'video'   => 'ti-player-play',
        'reel'    => 'ti-movie',
        'pdf'     => 'ti-file-text',
        'mindmap' => 'ti-sitemap',
        'ppt'     => 'ti-presentation',
        'audio'   => 'ti-volume',
        'notes'   => 'ti-file-text',
    ];

    $totalContents    = $modules->sum(fn ($m) => $m->contents->count());
    $releasedContents = $modules->sum(fn ($m) => $m->unlocked ? $m->contents->where('released', true)->count() : 0);
    $pct = $totalContents > 0 ? round($releasedContents / $totalContents * 100) : 0;
@endphp

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.portal.courses.index') }}">{{ __('My Courses') }}</a>
        <span class="sep">/</span>
        <span>{{ $enrollment->course->title }}</span>
    </div>

    {{-- Course hero --}}
    <div class="lms-hero mb-4">
        <div class="lms-hero-blob"></div>
        <div class="position-relative">
            <h2 class="mb-2">{{ $enrollment->course->title }}</h2>
            <p class="mb-3">{{ $enrollment->course->summary }}</p>
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <span class="lms-badge" style="background:rgba(255,255,255,.18);color:#fff;">
                    <i class="ti ti-clock"></i>{{ $enrollment->course->duration_weeks }} {{ __('weeks') }}
                </span>
                <span class="lms-badge" style="background:rgba(255,255,255,.18);color:#fff;">
                    <i class="ti ti-list-details"></i>{{ $modules->count() }} {{ __('modules') }}
                </span>
                <span class="lms-badge" style="background:rgba(255,255,255,.18);color:#fff;">
                    <i class="ti ti-files"></i>{{ $totalContents }} {{ __('lessons') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Progress --}}
    <div class="lms-card lms-card-pad mb-4">
        <div class="lms-progress-row">
            <strong>{{ __('Your progress') }}</strong>
            <span>{{ $releasedContents }} / {{ $totalContents }} {{ __('available') }} · {{ $pct }}%</span>
        </div>
        <div class="lms-progress"><span style="width: {{ $pct }}%"></span></div>
    </div>

    <div class="lms-section-title">
        <h3>{{ __('Course Content') }}</h3>
    </div>

    @forelse ($modules as $module)
        <div class="lms-module">
            <div class="lms-module-head">
                <div class="num">{{ $module->position }}</div>
                <div class="flex-grow-1">
                    <div class="ttl">{{ $module->title }}
                        <small class="text-muted ms-1">· {{ ucfirst($module->kind) }}</small>
                    </div>
                    @if ($module->summary)
                        <div class="sub">{{ $module->summary }}</div>
                    @endif
                </div>
                @if ($module->unlocked)
                    <a href="{{ route('student.portal.courses.module', [$enrollment->course_id, $module->id]) }}"
                       class="lms-btn lms-btn-ghost lms-btn-sm">
                        {{ __('Open') }} <i class="ti ti-arrow-right"></i>
                    </a>
                @else
                    <span class="lms-badge lms-badge-locked"><i class="ti ti-lock"></i>{{ __('Locked') }}</span>
                @endif
            </div>

            @forelse ($module->contents as $content)
                <div class="lms-lesson">
                    <div class="lic"><i class="ti {{ $contentIcons[$content->type] ?? 'ti-file' }}"></i></div>
                    <div>
                        <div class="ltitle">{{ $content->title }}</div>
                        <div class="lmeta">
                            {{ ucfirst($content->type) }} · {{ __('Day') }} {{ $content->release_day }}
                            @if ($content->summary) · {{ \Illuminate\Support\Str::limit($content->summary, 50) }} @endif
                        </div>
                    </div>
                    <div class="lright">
                        @if (! $module->unlocked)
                            <span class="lms-badge lms-badge-locked"><i class="ti ti-lock"></i>{{ __('Locked') }}</span>
                        @elseif ($content->released)
                            <a href="{{ route('student.portal.courses.content', [$enrollment->course_id, $module->id, $content->id]) }}"
                               class="lms-btn lms-btn-ghost lms-btn-sm">{{ __('View') }}</a>
                        @else
                            <span class="lms-badge lms-badge-soon"><i class="ti ti-clock"></i>{{ __('Day') }} {{ $content->release_day }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="lms-lesson text-muted">{{ __('No content in this module yet.') }}</div>
            @endforelse
        </div>
    @empty
        <div class="lms-card lms-empty">
            <div class="ic"><i class="ti ti-folder-off"></i></div>
            <h5 class="fw-semibold">{{ __('No content available yet') }}</h5>
        </div>
    @endforelse

@endsection
