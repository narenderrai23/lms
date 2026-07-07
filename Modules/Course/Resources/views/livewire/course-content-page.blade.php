{{--
================================================================================
 COURSE CONTENT VIEWER — course::livewire.course-content-page
 View for the full-page Livewire component Modules\Course\Livewire\CourseContentPage
================================================================================

 This page is composed of three child Livewire components:
   <livewire:course.content-viewer>  — the keyed media viewer (per lesson)
   <livewire:course.faq-card>         — aggregated Course FAQ card
   <livewire:course.reels-strip>      — course-wide reels strip + feed

 SINGLE ROOT ELEMENT (Livewire requirement):
   A Livewire component must render exactly ONE root element. Everything in this
   view therefore lives inside the one <div> below — no @push/@stack blocks as
   siblings of the root. The viewer's CSS, the JS libraries (DFlip, markmap,
   Panzoom, Vimeo) AND the content-viewer orchestrator script all live in the
   portal layout (student::portal.layouts.app) instead, where they are loaded
   unconditionally so a wire:navigate page swap always finds them present.

 HOW LESSON NAVIGATION WORKS (wire:navigate):
   Sidebar links and faq-card links carry wire:navigate. Livewire intercepts
   the click, fetches the new page over XHR, swaps the <body>, and updates the
   URL + browser history — no custom pushState or popstate handling needed.
   After the DOM swap the `livewire:navigated` event fires; the orchestrator in
   the layout calls refresh() to tear down and remount the media viewers for the
   new lesson.

 DATA AVAILABLE (passed from render()):
   $enrollment  active enrollment (student + course)
   $module      the currently-open module
   $content     the currently-open lesson
   $modules     full outline tree; each ->unlocked, each ->contents ->released
================================================================================
--}}

@php
    // Signal the portal layout that this page is a Livewire page: it must load
    // @livewireScripts (which bundles Alpine) and must NOT also load the
    // standalone CDN Alpine, or the two Alpine instances collide and Livewire
    // initialises zero components (wire:click stops working → full reloads).
    app()->instance('portal.livewire.active', true);
@endphp

<div>

    <x-portal.breadcrumb :items="[
        ['label' => __('My Courses'),            'url' => route('student.portal.courses.index')],
        ['label' => $enrollment->course->title,  'url' => route('student.portal.courses.show', $enrollment->course_id)],
        ['label' => $module->title,              'url' => route('student.portal.courses.module', [$enrollment->course_id, $module->id])],
        ['label' => $content->title],
    ]" />

    {{-- ══════════════════════════════════════════════════════════════
         Alpine scope wraps page-head trigger + offcanvas panel.
         The trigger button lives inside lms-page-head (right side);
         the offcanvas panel renders outside the head flow.
    ══════════════════════════════════════════════════════════════ --}}
    <div x-data="{ open: false }">

        {{-- Page title + breadcrumb toggle + mobile outline trigger --}}
        <div class="lms-page-head animate-fade-up">
            <h1 wire:key="head-{{ $content->id }}">{{ $content->title }}</h1>

            {{-- Breadcrumb toggle — mobile only (hidden on ≥lg via CSS) --}}
            <button type="button"
                    @click="breadcrumbOpen = !breadcrumbOpen"
                    :title="breadcrumbOpen ? '{{ __('Hide breadcrumb') }}' : '{{ __('Show breadcrumb') }}'"
                    class="lms-breadcrumb-toggle">
                <i class="ti leading-none"
                   :class="breadcrumbOpen ? 'ti-chevrons-up' : 'ti-chevrons-down'"></i>
            </button>

            {{-- Course Outline trigger — mobile only (hidden on ≥lg) --}}
            <button @click="open = true"
                    type="button"
                    class="lg:hidden inline-flex items-center gap-2 px-3 py-1.5 rounded-lg
                           text-sm font-semibold
                           bg-[#f4f3fb] text-[#362F75] border border-[#dcdaf0]
                           hover:bg-[#362F75] hover:text-white hover:border-[#362F75]
                           transition-colors duration-150 focus:outline-none">
                <i class="ti ti-layout-sidebar-right text-base leading-none"></i>
            </button>
        </div>

        {{-- Backdrop --}}
        <div x-show="open"
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="open = false"
             class="fixed inset-0 z-40 bg-slate-900/50"
             x-cloak></div>

        {{-- Panel (slides in from the right) --}}
        <div x-show="open"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             @keydown.escape.window="open = false"
             class="fixed inset-y-0 right-0 z-50 w-80 max-w-[90vw] flex flex-col
                    bg-white shadow-2xl"
             x-cloak>

            {{-- Panel header --}}
            <div class="flex items-center justify-between gap-3 px-4 py-3
                        border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-2 font-bold text-sm text-[#362F75]">
                    <i class="ti ti-list-check text-lg leading-none"></i>
                    {{ __('Course Outline') }}
                </div>
                <button @click="open = false"
                        type="button"
                        class="flex items-center justify-center w-8 h-8 rounded-full
                               text-slate-400 hover:text-slate-700 hover:bg-slate-100
                               transition-colors duration-150 focus:outline-none"
                        aria-label="{{ __('Close') }}">
                    <i class="ti ti-x text-base leading-none"></i>
                </button>
            </div>

            {{-- Scrollable body — close panel when a lesson link is clicked --}}
            <div class="flex-1 overflow-y-auto" @click="open = false">
                <x-portal.course-outline-body
                    :courseModule="$modules"
                    :module="$module"
                    :content="$content"
                    :enrollment="$enrollment" />
            </div>
        </div>

    </div>{{-- /x-data --}}

    <div class="lms-content-layout">
    <div class="lms-content-main animate-fade-in">

        <div class="lms-card" style="overflow:hidden;">
            {{-- ── Media viewer (video / audio / pdf / mindmap / faq) ──── --}}
            <livewire:course.content-viewer
                :course-id="$courseId"
                :module-id="$moduleId"
                :content-id="$contentId"
                :key="'content-viewer'" />
        </div>{{-- /lms-card --}}

        {{-- ── Course FAQ card ──────────────────────────────────────── --}}
        <livewire:course.faq-card
            :course-id="$courseId"
            :current-content-id="$contentId"
            :key="'faq-card'" />

        {{-- ── Reels strip + full-screen feed ───────────────────────── --}}
        <livewire:course.reels-strip
            :course-id="$courseId"
            :key="'reels-strip'" />

    </div>{{-- /lms-content-main --}}

    {{-- Course outline (right sidebar) — desktop only (≥992px).
         On mobile this sidebar is hidden; use the offcanvas above. --}}
    <x-portal.course-outline :courseModule="$modules" :module="$module" :content="$content"
                             :enrollment="$enrollment" :reactive="true" />
    </div>{{-- /lms-content-layout --}}

</div>
