{{--
    Course outline — inner body only (no <aside> wrapper).

    Used inside the mobile Alpine offcanvas so the exact same loop renders
    without the sticky sidebar shell. The <aside> version (course-outline.blade.php)
    is still used on desktop ≥992px.

    The panel closes automatically on any link click because the scrollable
    wrapper in the offcanvas carries @click="open = false" — no per-link
    attribute needed.

    Props are identical to course-outline.blade.php.
--}}
@props([
    'courseModule',
    'module',
    'content',
    'enrollment',
])

@use('Modules\Course\Enums\ContentType')

<div class="lms-nav-head">
    <i class="ti ti-list-check"></i>
    <span>{{ __('Course Content') }}</span>
</div>

@foreach ($courseModule as $m)
    <div class="lms-nav-module {{ $m->id === $module->id ? 'is-open' : '' }}">
        <div class="lms-nav-module-head">
            <span class="num">{{ $loop->iteration }}</span>
            <span class="ttl">{{ $m->title }}</span>
            @unless ($m->unlocked)
                <i class="ti ti-lock ms-auto text-muted"></i>
            @endunless
        </div>

        @if ($m->unlocked)
            <div class="lms-nav-lessons">
                @foreach ($m->contents as $c)
                    @continue($c->type === 'reel')
                    @continue($c->type === 'faq')
                    @php $isCurrent = $c->id === $content->id; @endphp
                    @php $accent = ContentType::colorFor($c->type); @endphp
                    @if ($c->released)
                        <a href="{{ route('student.portal.courses.content', [$enrollment->course_id, $m->id, $c->id]) }}"
                           wire:navigate.hover
                           wire:key="oc-lesson-{{ $c->id }}"
                           class="lms-nav-lesson {{ $isCurrent ? 'is-active' : '' }}">
                            <span class="content-row__icon"
                                  style="background:{{ $accent }}1a;color:{{ $accent }};flex:0 0 22px;height:22px;display:grid;place-items:center;border-radius:6px;font-size:12px;font-weight:700;">
                                <i class="{{ ContentType::iconFor($c->type) }}"></i>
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
