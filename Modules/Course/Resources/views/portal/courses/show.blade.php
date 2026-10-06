@extends('student::portal.layouts.app')

@section('title', $enrollment->course->title)

@use('Modules\Course\Enums\ContentType')

@php
    $totalContents     = $modules->sum(fn ($m) => $m->contents->count());
    $availableContents = $modules->sum(fn ($m) => $m->unlocked ? $m->contents->count() : 0);
    $pct = $totalContents > 0 ? round($availableContents / $totalContents * 100) : 0;
@endphp

@section('content')

    <div class="lms-breadcrumb">
        <a href="{{ route('student.portal.courses.index') }}">{{ __('My Courses') }}</a>
        <span class="sep">/</span>
        <span>{{ $enrollment->course->title }}</span>
    </div>

    {{-- Course hero --}}
    <div class="lms-hero mb-4 animate-scale-in">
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
                {{-- Full-course mind map (student.portal.courses.mindmap). --}}
                <a href="{{ route('student.portal.courses.mindmap', $enrollment->course_id) }}"
                   class="lms-badge" style="background:#fff;color:#362F75;font-weight:600;">
                    <i class="ti ti-sitemap"></i>{{ __('course::text.course_mindmap') }}
                </a>
            </div>
        </div>
    </div>

    {{-- Progress: how much of the course this student has actually completed
         (lessons watched/opened), with content availability as a sub-note. --}}
    <div class="lms-card lms-card-pad mb-4 animate-fade-up" style="animation-delay: 80ms">
        <div class="lms-progress-row">
            <strong>{{ __('Your progress') }}</strong>
            <span>{{ $progressPercent }}% {{ __('complete') }}</span>
        </div>
        <div class="lms-progress"><span style="width: {{ $progressPercent }}%"></span></div>
        <div class="text-muted mt-2 d-flex flex-wrap gap-3" style="font-size:.8rem;">
            <span><i class="ti ti-lock-open"></i>
                {{ $availableContents }} / {{ $totalContents }} {{ __('lessons available') }}</span>
            @if ($videoStats['total'] > 0)
                <span><i class="ti ti-player-play"></i>
                    {{ $videoStats['completed'] }} / {{ $videoStats['total'] }} {{ __('videos watched') }}</span>
                <span><i class="ti ti-clock"></i>
                    {{ \Modules\Course\Models\ContentView::secondsForHumans($videoStats['watchTime']) }} {{ __('watch time') }}</span>
            @endif
        </div>
    </div>

    <div class="lms-section-title">
        <h3>{{ __('Course Content') }}</h3>
    </div>

    @forelse ($modules as $module)
        <div class="lms-module animate-fade-up" style="animation-delay: {{ 120 + $loop->index * 70 }}ms">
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
                    <div class="lic"><i class="{{ ContentType::iconFor($content->type) }}"></i></div>
                    <div>
                        <div class="ltitle">{{ $content->title }}</div>
                        <div class="lmeta">
                            {{ ucfirst($content->type) }}
                            @if ($content->summary) · {{ \Illuminate\Support\Str::limit($content->summary, 50) }} @endif
                            @if ($content->watch['tracked'] && $content->watch['watchTime'] !== '0s')
                                · <i class="ti ti-clock"></i> {{ $content->watch['watchTime'] }} {{ __('watched') }}
                            @endif
                        </div>
                        {{-- Watch progress bar for a started video lesson --}}
                        @if ($module->unlocked && $content->watch['tracked'] && $content->watch['started'] && ! $content->watch['completed'])
                            <div class="lms-progress mt-2" style="max-width:220px;"><span style="width: {{ $content->watch['percent'] }}%"></span></div>
                        @endif
                    </div>
                    <div class="lright" style="display:flex;align-items:center;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                        @if (! $module->unlocked)
                            <span class="lms-badge lms-badge-locked"><i class="ti ti-lock"></i>{{ __('Locked') }}</span>
                        @else
                            @if ($content->watch['tracked'] && $content->watch['completed'])
                                <span class="lms-badge" style="background:#dcfce7;color:#166534;"><i class="ti ti-circle-check"></i>{{ __('Watched') }}</span>
                            @elseif ($content->watch['tracked'] && $content->watch['started'])
                                <span class="lms-badge" style="background:#fef3c7;color:#92400e;"><i class="ti ti-player-play"></i>{{ $content->watch['percent'] }}%</span>
                            @endif
                            <a href="{{ route('student.portal.courses.content', [$enrollment->course_id, $module->id, $content->id]) }}"
                               class="lms-btn lms-btn-ghost lms-btn-sm">
                                @if ($content->watch['tracked'] && $content->watch['completed'])
                                    {{ __('Rewatch') }}
                                @elseif ($content->watch['tracked'] && $content->watch['started'])
                                    {{ __('Continue') }}
                                @else
                                    {{ __('View') }}
                                @endif
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                @unless ($module->final_quiz ?? null)
                    <div class="lms-lesson text-muted">{{ __('No content in this module yet.') }}</div>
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
                        @if ($module->unlocked)
                            <a href="{{ route('student.quizzes.show', $module->final_quiz->id) }}"
                               class="lms-btn lms-btn-ghost lms-btn-sm">{{ __('Take Test') }}</a>
                        @else
                            <span class="lms-badge lms-badge-locked"><i class="ti ti-lock"></i>{{ __('Locked') }}</span>
                        @endif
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
                        @if ($module->unlocked)
                            <a href="{{ route('student.quizzes.show', $module->quiz->id) }}"
                               class="lms-btn lms-btn-ghost lms-btn-sm">{{ __('Take Test') }}</a>
                        @else
                            <span class="lms-badge lms-badge-locked"><i class="ti ti-lock"></i>{{ __('Locked') }}</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @empty
        <div class="lms-card lms-empty">
            <div class="ic"><i class="ti ti-folder-off"></i></div>
            <h5 class="fw-semibold">{{ __('No content available yet') }}</h5>
        </div>
    @endforelse

    @if ($finalQuiz && ! $modules->contains(fn ($m) => $m->final_quiz ?? null))
        <div class="lms-module">
            <div class="lms-lesson">
                <div class="lic"><i class="ti ti-award"></i></div>
                <div>
                    <div class="ltitle">{{ $finalQuiz->title }}</div>
                    <div class="lmeta">{{ __('Final Assessment · covers all modules') }} · {{ $finalQuiz->pass_percentage }}% {{ __('to pass') }}</div>
                </div>
                <div class="lright">
                    <a href="{{ route('student.quizzes.show', $finalQuiz->id) }}"
                       class="lms-btn lms-btn-ghost lms-btn-sm">{{ __('Take Test') }}</a>
                </div>
            </div>
        </div>
    @endif

@endsection
