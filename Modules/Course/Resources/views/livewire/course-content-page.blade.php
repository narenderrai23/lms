{{--
================================================================================
 COURSE CONTENT VIEWER — course::livewire.course-content-page
 View for the full-page Livewire component Modules\Course\Livewire\CourseContentPage
================================================================================

 This page is composed of three child Livewire components:
   <livewire:course.content-viewer>  — the keyed media viewer (per lesson)
   <livewire:course.notes-card>       — aggregated Course Notes card
   <livewire:course.reels-strip>      — course-wide reels strip + feed

 SINGLE ROOT ELEMENT (Livewire requirement):
   A Livewire component must render exactly ONE root element. Everything in this
   view therefore lives inside the one <div> below — no @push/@stack blocks as
   siblings of the root. The viewer's CSS, the JS libraries (DFlip, markmap,
   Panzoom, Vimeo) AND the content-viewer orchestrator script all live in the
   portal layout (student::portal.layouts.app) instead, where they are loaded
   unconditionally so a wire:navigate page swap always finds them present.

 HOW LESSON NAVIGATION WORKS (wire:navigate):
   Sidebar links and notes-card links carry wire:navigate. Livewire intercepts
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

    <div class="lms-page-head animate-fade-up">
        <h1 wire:key="head-{{ $content->id }}">{{ $content->title }}</h1>
    </div>

    <div class="lms-content-layout">
    <div class="lms-content-main animate-fade-in">

        <div class="lms-card" style="overflow:hidden;">
            {{-- ── Media viewer (video / audio / pdf / mindmap / notes) ─── --}}
            <livewire:course.content-viewer
                :course-id="$courseId"
                :module-id="$moduleId"
                :content-id="$contentId"
                :key="'content-viewer'" />
        </div>{{-- /lms-card --}}

        {{-- ── Course Notes card ─────────────────────────────────────── --}}
        <livewire:course.notes-card
            :course-id="$courseId"
            :current-content-id="$contentId"
            :key="'notes-card'" />

        {{-- ── Reels strip + full-screen feed ───────────────────────── --}}
        <livewire:course.reels-strip
            :course-id="$courseId"
            :key="'reels-strip'" />

    </div>{{-- /lms-content-main --}}

    {{-- Course outline (right sidebar) — links use wire:navigate for SPA nav. --}}
    <x-portal.course-outline :courseModule="$modules" :module="$module" :content="$content"
                             :enrollment="$enrollment" :reactive="true" />
    </div>{{-- /lms-content-layout --}}

</div>
