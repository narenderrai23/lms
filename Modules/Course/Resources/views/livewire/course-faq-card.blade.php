{{--
 Livewire component view: Course FAQ card.
 Component: Modules\Course\Livewire\CourseFaqCard (course.faq-card)

 Every "faq" lesson in the course is surfaced on every content page (like the
 reels strip) as a compact accordion, so answers are always at hand without
 leaving the current lesson. Released + unlocked only. Typed answers expand
 inline; uploaded answers (PDF/image) link out to their lesson page. The
 currently-open lesson is auto-expanded and flagged "Viewing".

 The outer <div> is the component's required single root (it may render empty
 when the course has no released FAQ).

 Variables (from CourseFaqCard::render()):
   $courseFaqs       — Collection of (object) { content, module } for all
                       released FAQ lessons in the course
   $currentContentId — id of the currently-open lesson (for the "Viewing" badge)
   $courseId         — owning course id (for the open-FAQ route)
--}}
<div>
@if($courseFaqs->isNotEmpty())
    <div class="lms-card lms-faqs-card">
        <div class="lms-faqs-head">
            <i class="ti ti-help-circle"></i>
            <span>{{ __('Course FAQ') }}</span>
        </div>
        <div class="lms-faqs-list">
            @foreach($courseFaqs as $n)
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
                <details class="lms-faq {{ $nIsCurrent ? 'is-current' : '' }}" wire:key="faq-{{ $nc->id }}" @if($nIsCurrent) open @endif>
                    <summary class="lms-faq__q">
                        <i class="ti ti-help faq-ic"></i>
                        <span class="lms-faq__qtext">{{ $nc->title }}</span>
                        @if($nIsCurrent)<span class="lms-faq__badge">{{ __('Viewing') }}</span>@endif
                        <i class="ti ti-chevron-down chev"></i>
                    </summary>
                    <div class="lms-faq__a">
                        @if($nIsText && $nHtml !== '')
                            {!! $nHtml !!}
                        @elseif($nc->summary)
                            {{ $nc->summary }}
                        @endif
                        @unless($nIsText)
                            <a class="lms-faq__open"
                               href="{{ route('student.portal.courses.content', [$courseId, $n->module->id, $nc->id]) }}"
                               wire:navigate>
                                <i class="ti ti-arrow-right"></i> {{ __('Open FAQ') }}
                            </a>
                        @endunless
                    </div>
                </details>
            @endforeach
        </div>
    </div>
@endif
</div>
