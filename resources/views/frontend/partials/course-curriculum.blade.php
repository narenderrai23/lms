{{-- Curriculum preview. It reveals one thing only: the name of the first
     module. Lesson titles are never rendered, and every module after the first
     collapses into a single locked row that gives away nothing but the count.

     Shared by the homepage course modal and the course detail page so the
     preview rule lives in one place.

     Expects $course with `modules.contents` eager-loaded (contents are counted,
     never listed), plus:
       $accordionId — unique DOM id (one page can carry many of these)
       $headingTag  — heading level for the module name (default h3) --}}

@php
    $headingTag ??= 'h3';

    $kinds = [
        'theory'     => __('Theory'),
        'practical'  => __('Practical'),
        'live'       => __('Live class'),
        'assessment' => __('Assessment'),
    ];

    $preview     = $course->modules->first();
    $lockedCount = max(0, $course->modules->count() - 1);
@endphp

@if ($preview === null)
    <p class="text-muted mb-0">{{ __('The curriculum for this course is being finalised.') }}</p>
@else
    <p class="text-muted small">{{ __('A preview of the first module. Lesson titles and the remaining modules unlock in the student portal after enrolment.') }}</p>

    {{-- Nothing here opens, so no row is a button: the accordion classes are
         kept only for the row styling the rest of the site uses. --}}
    <div class="accordion" id="{{ $accordionId }}">
        <div class="accordion-item">
            <{{ $headingTag }} class="accordion-header">
                <div class="accordion-button fe-mod-static">
                    <span class="fe-mod-num">{{ $preview->position }}</span>
                    <span class="fe-mod-title">
                        {{ $preview->title }}
                        <small>{{ trans_choice(':count lesson|:count lessons', $preview->contents->count()) }}</small>
                    </span>
                    <span class="fe-mod-kind">{{ $kinds[$preview->kind] ?? ucfirst($preview->kind) }}</span>
                </div>
            </{{ $headingTag }}>

            @if (filled($preview->summary))
                <div class="fe-mod-summary">{{ $preview->summary }}</div>
            @endif
        </div>

        @if ($lockedCount > 0)
            <div class="accordion-item">
                <div class="accordion-button collapsed fe-mod-locked">
                    <span class="fe-mod-num"><i class="ti ti-lock"></i></span>
                    <span class="fe-mod-title">
                        {{ trans_choice(':count more module|:count more modules', $lockedCount) }}
                        <small>{{ __('Unlocks in the student portal after enrolment.') }}</small>
                    </span>
                </div>
            </div>
        @endif
    </div>
@endif
