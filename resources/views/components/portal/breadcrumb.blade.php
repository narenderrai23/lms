{{--
    Student portal breadcrumb trail.

    Renders the `.lms-breadcrumb` strip used across the portal content pages.
    Items with a `url` become links; the last item (or any without a `url`) is
    rendered as the plain current-page label. A `/` separator is placed between
    items automatically.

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

<div class="lms-breadcrumb" style="align-items:center;">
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

    {{-- Collapse-header toggle (mirrors the admin breadcrumbs icon). Toggles the
         layout's `headerCollapsed` Alpine state defined on the portal root. --}}
    <button type="button" @click="headerCollapsed = !headerCollapsed"
        :title="headerCollapsed ? '{{ __('Expand') }}' : '{{ __('Collapse') }}'"
        class="grid place-items-center w-9 h-9 ml-auto rounded-lg border border-slate-100 bg-white text-slate-500
          hover:text-brand-500 hover:border-brand-100 transition">
        <i class="ti" :class="headerCollapsed ? 'ti-chevrons-down' : 'ti-chevrons-up'"></i>
    </button>
</div>
