{{--
 Livewire component view: Reels strip + full-screen feed.
 Component: Modules\Course\Livewire\CourseReelsStrip (course.reels-strip)

 Every reel in the course is shown as a strip of tappable tiles. Reels are kept
 out of the lesson outline and surfaced here instead. The component takes no
 reactive props, so it never re-renders during lesson navigation; the inner feed
 is JS-stateful (its own player/observer) and additionally wrapped in wire:ignore
 so a stray morph can never disturb it.

 The outer <div> is the component's required single root (it may render empty
 when the course has no reels).

 Variables (from CourseReelsStrip::render()):
   $courseReels    — Collection of (object) { content, module } for ALL reels
   $releasedReels  — subset: unlocked module + released content (feed slides)
   $reelIndexById  — array<contentId, slideIndex> for .reel-play tiles
   $streamCtrl     — ContentStreamController class-string (for signedUrl())
   $watermark      — "Name · enrollment_number" overlay string
   $courseId       — owning course id (for wire:key uniqueness)
--}}
<div>
@if($courseReels->isNotEmpty())
    <div wire:ignore wire:key="reels-{{ $courseId }}">
    <div class="lms-card lms-reels-card">
        <div class="lms-reels-head">
            <i class="ti ti-movie"></i>
            <span>{{ __('Reels') }}</span>
        </div>
        <div class="lms-reels-strip">
            @foreach($courseReels as $r)
                @php
                    $rc       = $r->content;
                    $rm       = $r->module;
                    $released = $rm->unlocked && $rc->released;
                    $reelVimeo = $rc->source === 'vimeo' && $rc->external_id;
                @endphp
                @if($released)
                    <button type="button" class="lms-reel reel-play"
                            data-reel-index="{{ $reelIndexById[$rc->id] }}"
                            title="{{ $rc->title }}">
                        <span class="lms-reel__thumb">
                            @if($reelVimeo)
                                {{-- Vimeo poster, proxied + cached through our domain
                                     (falls back to the gradient if it fails to load). --}}
                                <img class="lms-reel__media" loading="lazy" alt=""
                                     src="{{ route('student.portal.reel-thumb', $rc->external_id) }}"
                                     onerror="this.remove()">
                            @else
                                {{-- Uploaded reel: first video frame as the preview. --}}
                                <video class="lms-reel__media" muted preload="metadata" playsinline tabindex="-1"
                                       src="{{ $streamCtrl::signedUrl($rc, 600) }}#t=0.1"></video>
                            @endif
                            <span class="lms-reel__play"><i class="ti ti-player-play-filled"></i></span>
                        </span>
                        <span class="lms-reel__title">{{ $rc->title }}</span>
                    </button>
                @else
                    <span class="lms-reel is-locked" title="{{ __('Day') }} {{ $rc->release_day }}">
                        <span class="lms-reel__thumb"><span class="lms-reel__play"><i class="ti ti-lock"></i></span></span>
                        <span class="lms-reel__title">{{ $rc->title }}</span>
                    </span>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Instagram-style full-screen reel feed: vertical scroll-snap, the
         in-view reel autoplays, the rest pause. Tapping a tile opens it here. --}}
    <div class="reel-feed" id="reelFeed" aria-hidden="true">
        <button class="reel-feed__close" type="button" data-reel-close aria-label="{{ __('Close') }}">
            <i class="ti ti-x"></i>
        </button>
        <div class="reel-feed__nav">
            <button type="button" class="reel-feed__navbtn" data-reel-prev aria-label="{{ __('Previous') }}"><i class="ti ti-chevron-up"></i></button>
            <button type="button" class="reel-feed__navbtn" data-reel-next aria-label="{{ __('Next') }}"><i class="ti ti-chevron-down"></i></button>
        </div>
        <div class="reel-feed__scroller" id="reelScroller">
            @foreach($releasedReels as $r)
                @php
                    $rc        = $r->content;
                    $reelVimeo = $rc->source === 'vimeo' && $rc->external_id;
                @endphp
                <div class="reel-slide"
                     data-reel-mode="{{ $reelVimeo ? 'vimeo' : 'file' }}"
                     @if($reelVimeo) data-reel-id="{{ $rc->external_id }}" @else data-reel-src="{{ $streamCtrl::signedUrl($rc, 600) }}" @endif>
                    <div class="reel-slide__frame" oncontextmenu="return false">
                        <div class="reel-slide__stage"></div>
                        <div class="reel-slide__poster"><i class="ti ti-player-play-filled"></i></div>
                        <div class="reel-slide__overlay" aria-hidden="true">{{ $watermark }}</div>
                        <div class="reel-slide__title">{{ $rc->title }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    </div>{{-- /wire:ignore reels --}}
@endif
</div>
