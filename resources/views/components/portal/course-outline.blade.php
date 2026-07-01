{{--
    Course outline (right sidebar) for the student content viewer.

    Lists every module with its lessons, gating links by unlock/release state.
    Reels are excluded (they live in their own card). Styling is provided by the
    page's .lms-content-nav / .lms-nav-* rules.

    Usage:
        <x-portal.course-outline :courseModule="$courseModule" :module="$module"
                                 :content="$content" :enrollment="$enrollment" />
--}}
@props([
    'courseModule',      // collection of courseModule, each with ->unlocked and ->contents (each ->released)
    'module',       // the currently-open module
    'content',      // the currently-open content
    'enrollment',   // active enrollment (for course_id + route binding)
    'reactive' => false, // kept for back-compat; wire:navigate now handles SPA nav.
])

@php
    // Lesson-type → full Tabler icon class.
    $contentIcons = [
        'video'   => 'ti ti-player-play',
        'reel'    => 'ti ti-movie',
        'audio'   => 'ti ti-volume',
        'pdf'     => 'ti ti-file-text',
        'mindmap' => 'ti ti-sitemap',
        'notes'   => 'ti ti-file-text',
    ];

        // Type → accent colour for the content row icon chip.
    $contentColors = [
        'video'   => '#6366f1',
        'reel'    => '#ec4899',
        'audio'   => '#f59e0b',
        'pdf'     => '#ef4444',
        'mindmap' => '#10b981',
        'notes'   => '#0ea5e9',
    ];

@endphp

<aside class="lms-content-nav animate-fade-up" style="animation-delay: 120ms">
    <div class="lms-nav-head">
        <i class="ti ti-list-check"></i>
        <span>{{ __('Course Content') }}</span>
    </div>

    @foreach ($courseModule as $m)
        <div class="lms-nav-module {{ $m->id === $module->id ? 'is-open' : '' }}">
            <div class="lms-nav-module-head">
                <span class="num">{{ $m->position }}</span>
                <span class="ttl">{{ $m->title }}</span>
                @unless ($m->unlocked)
                    <i class="ti ti-lock ms-auto text-muted"></i>
                @endunless
            </div>

            @if ($m->unlocked)
                <div class="lms-nav-lessons">
                    @foreach ($m->contents as $c)
                        @continue($c->type === 'reel') {{-- reels live in their own card, not the outline --}}
                        @php $isCurrent = $c->id === $content->id; @endphp
                        @php $accent = $contentColors[$c->type] ?? '#64748b'; @endphp
                        @if ($c->released)
                            <a href="{{ route('student.portal.courses.content', [$enrollment->course_id, $m->id, $c->id]) }}"
                               wire:navigate.hover
                               wire:key="lesson-{{ $c->id }}"
                               class="lms-nav-lesson {{ $isCurrent ? 'is-active' : '' }}">
                                <span class="content-row__icon" style="background:{{ $accent }}1a;color:{{ $accent }};flex: 0 0 22px;height: 22px;display: grid;place-items: center;border-radius: 6px;font-size: 12px;font-weight: 700;">
                                    <i class="{{ $contentIcons[$c->type] ?? 'ti ti-file' }}"></i>
                                </span>
                                <span class="t">{{ $c->title }}</span>
                                @if ($isCurrent)<i class="ti ti-player-play ms-auto"></i>@endif
                            </a>
                        @else
                            <span class="lms-nav-lesson is-locked">
                                <i class="ti ti-clock"></i>
                                <span class="t">{{ $c->title }}</span>
                                <small class="ms-auto">{{ __('Day') }} {{ $c->release_day }}</small>
                            </span>
                        @endif
                    @endforeach

                    @if ($m->quiz && $m->quiz->is_published)
                        <a href="{{ route('student.quizzes.show', $m->quiz->id) }}"
                           class="lms-nav-lesson">
                            <span class="content-row__icon" style="background:#362F751a;color:#362F75;">
                                <i class="ti ti-clipboard-check"></i>
                            </span>
                            <span class="t">{{ __('Assessment Test') }}</span>
                            <i class="ti ti-chevron-right ms-auto text-muted"></i>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endforeach
</aside>
