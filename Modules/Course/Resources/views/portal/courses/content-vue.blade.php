{{--
================================================================================
 COURSE CONTENT VIEWER — Vue-island version (course::portal.courses.content-vue)
 Host page for the Vue 3 rewrite of the student content viewer.
================================================================================

 This is the default content viewer. Route: student.portal.courses.content →
 CourseContentVueController@show. The legacy Livewire page (course::livewire.course-content-page)
 stays reachable at student.portal.courses.content-livewire for comparison / fallback.

 DELIVERY (Vite SFC build):
   The whole page below #course-content-app is rendered by Vue 3 single-file
   components (resources/js/portal/content/*.vue), bundled by Vite via
   @vitejs/plugin-vue and loaded with @vite() below — so this page needs
   `npm run build` (or `npm run dev`). The app boots from the JSON payload
   embedded below and drives lesson navigation client-side via the History API
   + the .../data endpoint.

 ALPINE / VUE COEXISTENCE:
   The portal layout root is an Alpine scope (sidebarOpen / breadcrumbOpen). Vue
   mounts on #course-content-app, which carries x-ignore so Alpine skips the whole
   Vue subtree — the two never fight over the same DOM. The left sidebar + header
   hamburger keep working through Alpine, outside the Vue root.

 NOTE: this view intentionally does NOT set app()->instance('portal.livewire.active'),
   so the layout loads the standalone CDN Alpine (for the shell) and skips
   @livewireScripts — this page has no Livewire components.
--}}
@extends('student::portal.layouts.app')

@section('title', $payload['current']['title'])

@section('content')
    {{-- Vue mount point. x-ignore keeps Alpine out of the Vue-owned subtree.
         The initial state is embedded as JSON (HEX flags prevent a </script>
         breakout) and read by the app on boot. --}}
    <div id="course-content-app" x-ignore>
        <script type="application/json" id="course-content-data">
            @json($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
        </script>

        {{-- Lightweight first-paint placeholder, replaced once Vue mounts. --}}
        <div class="lms-page-head">
            <h1>{{ $payload['current']['title'] }}</h1>
        </div>
        <div class="lms-card" style="padding:28px;text-align:center;color:#6b7280;">
            <i class="ti ti-loader-2" style="font-size:26px;"></i>
            <div style="margin-top:8px;">{{ __('Loading…') }}</div>
        </div>
    </div>
@endsection

@push('after-scripts')
    {{-- Vue content viewer — SFC bundle built by Vite (@vitejs/plugin-vue).
         Requires `npm run build` (or `npm run dev`); the entry is registered in
         vite.config.js. Loads as a deferred module, i.e. after the viewer libs +
         orchestrator, so the app can mount the media viewer immediately. --}}
    @vite('resources/js/portal/content/main.js')
@endpush
