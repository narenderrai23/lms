{{--
    Student portal breadcrumb trail.

    Renders the `.lms-breadcrumb` strip used across the portal content pages.
    Items with a `url` become links; the last item (or any without a `url`) is
    rendered as the plain current-page label. A `/` separator is placed between
    items automatically.

    On mobile (< lg) a chevron button on the right collapses/expands the trail.
    On desktop (≥ lg) the button is hidden and the trail is always visible.

    Usage:
        <x-portal.breadcrumb :items="[
            ['label' => __('My Courses'), 'url' => route('student.portal.courses.index')],
            ['label' => $course->title,   'url' => route('student.portal.courses.show', $course->id)],
            ['label' => $content->title],   // no url → current page
        ]" />
--}}
@props([
    'items' => [],   // array of ['label' => string, 'url' => ?string]
])

{{-- Alpine scope: breadcrumbOpen controls trail visibility on mobile.
     Starts open. Desktop always shows via CSS (lg:flex overrides x-show). --}}
<div x-data="{ breadcrumbOpen: true }" class="lms-breadcrumb">

    {{-- Trail — hidden on mobile when collapsed, always shown on desktop --}}
    <div x-show="breadcrumbOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="lms-breadcrumb-trail">
        @foreach ($items as $item)
            @php $url = $item['url'] ?? null; @endphp
            @if ($url && ! $loop->last)
                <a href="{{ $url }}">{{ $item['label'] }}</a>
                <span class="sep">/</span>
            @else
                <span>{{ $item['label'] }}</span>
                @unless ($loop->last)
                    <span class="sep">/</span>
                @endunless
            @endif
        @endforeach
    </div>

    {{-- Toggle button — mobile only (hidden on lg+) --}}
    <button type="button"
            @click="breadcrumbOpen = !breadcrumbOpen"
            :title="breadcrumbOpen ? '{{ __('Hide breadcrumb') }}' : '{{ __('Show breadcrumb') }}'"
            class="lms-breadcrumb-toggle">
        <i class="ti leading-none"
           :class="breadcrumbOpen ? 'ti-chevrons-up' : 'ti-chevrons-down'"></i>
    </button>

</div>
