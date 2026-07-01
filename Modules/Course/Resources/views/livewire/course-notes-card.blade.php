{{--
 Livewire component view: Course Notes card.
 Component: Modules\Course\Livewire\CourseNotesCard (course.notes-card)

 Every "notes" lesson in the course is surfaced on every content page (like the
 reels strip) so study notes are always at hand. Released + unlocked only. Text
 notes render inline; uploaded notes link out. The "Viewing" highlight tracks
 the open lesson via the reactive $currentContentId.

 The outer <div> is the component's required single root (it may render empty
 when the course has no released notes).

 Variables (from CourseNotesCard::render()):
   $courseNotes      — Collection of (object) { content, module } for all
                       released notes lessons in the course
   $currentContentId — id of the currently-open lesson (for the "Viewing" badge)
   $courseId         — owning course id (for the open-notes route)
--}}
<div>
@if($courseNotes->isNotEmpty())
    <div class="lms-card lms-notes-card">
        <div class="lms-notes-head">
            <i class="ti ti-file-text"></i>
            <span>{{ __('Course Notes') }}</span>
        </div>
        <div class="lms-notes-list">
            @foreach($courseNotes as $n)
                @php
                    $nc        = $n->content;
                    $nIsText   = $nc->source === 'text';
                    $nHtml     = $nIsText ? preg_replace(
                        '~(https?://[^\s<]+)~',
                        '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>',
                        nl2br(e(trim((string) $nc->body)))
                    ) : '';
                    $nIsCurrent = $nc->id === $currentContentId;
                @endphp
                <div class="lms-note {{ $nIsCurrent ? 'is-current' : '' }}" wire:key="note-{{ $nc->id }}">
                    <div class="lms-note__head">
                        <i class="ti ti-file-text"></i>
                        <span class="lms-note__title">{{ $nc->title }}</span>
                        <span class="lms-note__mod">{{ $n->module->title }}</span>
                        @if($nIsCurrent)<span class="lms-note__badge">{{ __('Viewing') }}</span>@endif
                    </div>
                    @if($nIsText && $nHtml !== '')
                        <div class="lms-note__body">{!! $nHtml !!}</div>
                    @elseif($nc->summary)
                        <div class="lms-note__body">{{ $nc->summary }}</div>
                    @endif
                    @unless($nIsCurrent)
                        <a class="lms-note__open"
                           href="{{ route('student.portal.courses.content', [$courseId, $n->module->id, $nc->id]) }}"
                           wire:navigate.hover>
                            <i class="ti ti-arrow-right"></i> {{ __('Open notes') }}
                        </a>
                    @endunless
                </div>
            @endforeach
        </div>
    </div>
@endif
</div>
