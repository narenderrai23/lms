# VIBES Academy — Converting a Page to an Optimized Full-Page Livewire 4 Component (the Course Content Viewer)

The student course-content viewer was converted from a controller-rendered Blade page into a full-page Livewire 4 component plus three children. This guide documents the final architecture, the exact conversion recipe, the optimization patterns, the asset/JS lifecycle under `wire:navigate`, the real pitfalls that were hit (and fixed), and how to verify a conversion.

### Technical Documentation

**Project:** VIBES Academy — Online Training & Learning Management Portal (LMS)
**Module:** Course / Student Portal — Content Viewer
**Status:** Current (supersedes `docs/Course_Content_Sidebar_Livewire.md`, which describes the older `selectContent()` / in-place `#[Reactive]` model that no longer exists — there is no `selectContent()` action on the page component today)
**Scope:** Converting a controller-rendered portal page to a full-page Livewire 4 component (`livewire/livewire` v4)
**Last updated:** 30 June 2026

**Related files**

| File | Role |
|---|---|
| [`Modules/Course/routes/web.php`](../Modules/Course/routes/web.php) | Route binds the content URL straight to the component class (line 22) |
| [`Modules/Course/Livewire/CourseContentPage.php`](../Modules/Course/Livewire/CourseContentPage.php) | The full-page component: `mount()` gates, `#[Computed]`, `render()->extends()->section()` |
| [`Modules/Course/Resources/views/livewire/course-content-page.blade.php`](../Modules/Course/Resources/views/livewire/course-content-page.blade.php) | Single-root view; mounts the three children with scalar IDs |
| [`Modules/Course/Livewire/CourseContentViewer.php`](../Modules/Course/Livewire/CourseContentViewer.php) | Keyed per-lesson media viewer (`#[Reactive]`) |
| [`Modules/Course/Livewire/CourseNotesCard.php`](../Modules/Course/Livewire/CourseNotesCard.php) | Aggregated Course Notes card |
| [`Modules/Course/Livewire/CourseReelsStrip.php`](../Modules/Course/Livewire/CourseReelsStrip.php) | Course-wide reels strip (`wire:ignore`, non-reactive) |
| [`Modules/Course/Livewire/Concerns/ResolvesCourseAccess.php`](../Modules/Course/Livewire/Concerns/ResolvesCourseAccess.php) | Shared trait: scalar-ID → `#[Computed(persist:true)]` enrollment/outline + access gates |
| [`Modules/Course/Providers/CourseServiceProvider.php`](../Modules/Course/Providers/CourseServiceProvider.php) | Manual `Livewire::component()` registration (lines 41–46) |
| [`Modules/Student/Resources/views/portal/layouts/app.blade.php`](../Modules/Student/Resources/views/portal/layouts/app.blade.php) | Persistent shell: viewer CSS/JS libs + the once-guarded orchestrator |
| [`resources/views/components/portal/course-outline.blade.php`](../resources/views/components/portal/course-outline.blade.php) | Sidebar; lesson links use `wire:navigate` |

---

## 1. Overview & goal

The route `courses/{course}/modules/{module}/contents/{content}` previously resolved to a `CoursesController` action that ran the enrollment query, built the outline tree (unlock/release flags), minted signed media URLs, and rendered a single ~867-line Blade view (`Modules/Course/Resources/views/portal/courses/content.blade.php`, now deleted). That view used real Blade directives — `@extends`, `@section`, and `@push('after-styles')` / `@push('after-scripts')` for all the DFlip / markmap / Panzoom / Vimeo CSS and JS.

It is now a **full-page Livewire 4 component**, `Modules\Course\Livewire\CourseContentPage`, composed of three child Livewire components and one Blade outline. The sibling actions `index` / `show` / `module` remain controller-rendered Blade.

**Why a full-page Livewire component rather than a controller page?**

| Concern | Controller-rendered Blade | Full-page Livewire component |
|---|---|---|
| Lesson navigation | Full page reload per lesson | `wire:navigate` SPA body-swap (XHR + history), prefetchable |
| Per-region updates | None (whole page) | `wire:poll` re-renders just one child; `#[Reactive]` syncs a child |
| State/access logic | One fat controller + one fat view | Small composable components, gates re-applied per component |
| Payload | n/a | Scalar-ID snapshots; heavy Eloquent rebuilt server-side via `#[Computed]` |

> The page is invoked **as a class route action** — `Route::get($uri, CourseContentPage::class)`. Laravel resolves a class action to its `__invoke()`, which Livewire supplies via the `HandlesPageComponents` trait. Do **not** write `::class@__invoke`.

---

## 2. Final architecture

```
 Route: GET courses/{course}/modules/{module}/contents/{content}
        → CourseContentPage::class            (routes/web.php:22)
                │
                │  mount(int $course,int $module,int $content)  → 3 scalar IDs + abort gates
                │  render()->extends('student::portal.layouts.app')->section('content')
                ▼
 ┌──────────────────────────────────────────────────────────────────────────┐
 │  PERSISTENT SHELL  —  student::portal.layouts.app  (survives wire:navigate)│
 │   <head>  viewer CSS (DFlip dark theme, markmap, notes, themify fix)  [A]  │
 │   <body>                                                                    │
 │     @yield('content')  ◀── the component's SINGLE <div> root is injected here│
 │     @if portal.livewire.active → @livewireScripts                     [B]  │
 │     6 JS libs: vimeo, jQuery, dflip, panzoom, d3, markmap-view        [C]  │
 │     orchestrator <script> (window-guarded IIFE)                       [D]  │
 └──────────────────────────────────────────────────────────────────────────┘
                │  injected single root <div>  (course-content-page.blade.php:44-87)
                ▼
   ┌──────────────────────────────┐
   │ CourseContentPage (the page) │  public int $courseId/$moduleId/$contentId
   │  #[Computed] module()/content()                                          │
   └──────────────────────────────┘
        │ scalar :course-id / :module-id / :content-id  (constant :key strings)
        │ (children take PROPS from these tags, NOT route-model binding)
        ├──▶ <livewire:course.content-viewer>  #[Reactive] moduleId/contentId  → .protected-viewer
        ├──▶ <livewire:course.notes-card>      #[Reactive] currentContentId
        ├──▶ <livewire:course.reels-strip>     NO reactive props + wire:ignore
        └──▶ <x-portal.course-outline>         (Blade) lesson links use wire:navigate

   All four Livewire components `use ResolvesCourseAccess`:
     #[Computed(persist:true)] enrollment()  ← firstOrFail active student enrollment
     #[Computed(persist:true)] modules()      ← outline with ->unlocked / ->released flags
```

Layout line-reference legend: **[A]** CSS head ≈ 143–240 · **[B]** `@livewireScripts` 505–507 · **[C]** JS libs 513–518 · **[D]** orchestrator `<script>` 525–882 (IIFE body 538–881).

Key principle: a Livewire component renders **exactly one root element**, so anything that must be a *sibling* of that root — `<link>`, `<style>`, `<script>`, `@push` / `@stack` — lives in the **layout**, not the component view.

Note that the children are mounted as `<livewire:…>` tags with **scalar props** (`:course-id`, `:content-id`); they do **not** receive route parameters via a `mount(int $course, …)` signature the way the page does. Only the page is route-bound; each child takes its IDs by prop-injection from the parent tag and rebuilds everything else through the trait.

---

## 3. Step-by-step conversion recipe

### 3.1 Point the route at the component class

```php
// Modules/Course/routes/web.php:13, 22
use Modules\Course\Livewire\CourseContentPage;

Route::get('courses/{course}/modules/{module}/contents/{content}', CourseContentPage::class)
    ->name('courses.content'); // inside the prefix('student/portal')->name('student.portal.')->middleware(['web','auth.guard:student']) group
```

### 3.2 Receive route params in `mount()`; mirror the controller's gates

Type the params as `int` so they arrive as **raw IDs** (no implicit model binding). Re-apply the controller's authorization gates here — a Livewire request hits the component directly.

```php
// Modules/Course/Livewire/CourseContentPage.php:35-45
public function mount(int $course, int $module, int $content): void
{
    $this->courseId  = $course;
    $this->moduleId  = $module;
    $this->contentId = $content;

    $mod = $this->resolveModule($module);
    abort_unless($this->enrollment->isModuleUnlocked($mod), 423, 'Module is locked.');
    abort_unless($this->resolveContent($mod, $content)->isReleasedFor($this->enrollment), 425, 'Content not yet released.');
}
```

Note the order of failures here:

- A bad **module** id 404s first — `resolveModule()` is a `findOrFail` on `CourseModule` (`ResolvesCourseAccess.php:61`) called on line 42, before `$this->enrollment` is ever touched.
- A student with **no active enrollment** 404s next — `$this->enrollment` (the trait's `#[Computed(persist:true)]`) calls `active()->firstOrFail()` (`ResolvesCourseAccess.php:38`), which throws before `isModuleUnlocked()` / `isReleasedFor()` run.
- Only after those does the `423` (locked module) / `425` (unreleased content) gate fire.

### 3.3 Resolve heavy data with `#[Computed]`, not public props

Public state is **only the three ints**. Models are derived on demand:

```php
// Modules/Course/Livewire/CourseContentPage.php:47-57
#[Computed]
public function module(): CourseModule   { return $this->resolveModule($this->moduleId); }

#[Computed]
public function content(): CourseContent { return $this->resolveContent($this->module, $this->contentId); }
```

### 3.4 `render()` — bridge to the layout with the View macro, **not** Blade `@extends`

```php
// Modules/Course/Livewire/CourseContentPage.php:59-67
public function render()
{
    return view('course::livewire.course-content-page', [
        'enrollment' => $this->enrollment,
        'module'     => $this->module,
        'content'    => $this->content,
        'modules'    => $this->modules,
    ])->extends('student::portal.layouts.app')->section('content');
}
```

`->extends()` and `->section()` are **View macros** registered by Livewire (`vendor/livewire/livewire/src/Features/SupportPageComponents/SupportPageComponents.php:56` and `:32`). `->extends()` sets `PageComponentConfig` to `type='extends'`, `view=<layout>`, `slotOrSection='content'` (the macro body at `:59-61`). Livewire then wraps your single-root HTML into the layout by `Blade::render`ing a real `@extends/@section` template (`SupportPageComponents.php:184-195`), so the body lands in the portal layout's `@yield('content')`. This is why the **component view must not contain a literal `@extends` directive** — the wrapping is done for you.

Choosing the layout bridge: use **`->extends('layout')->section('content')`** for a classic `@yield`-based layout (the portal layout is one — `app.blade.php` uses `@yield('content')`). Use `->layout('layout')` (or `#[Layout]`) only for an `x-slot` / `{{ $slot }}`-based layout. `#[Title]` / `->title()` fill `@yield('title')`; without one it falls back to the layout's `@yield('title','Learning')` (`app.blade.php:22`).

### 3.5 Write a single-root view

The entire page is one `<div>` (lines 44–87). No `@push` / `@stack` / `@section` as siblings of the root. A no-output `@php` block (lines 36–42) sets the Alpine gating flag (§5).

```blade
{{-- Modules/Course/Resources/views/livewire/course-content-page.blade.php:36-87 --}}
@php app()->instance('portal.livewire.active', true); @endphp

<div>
    <x-portal.breadcrumb :items="[ ... ]" />

    <div class="lms-page-head animate-fade-up">
        <h1 wire:key="head-{{ $content->id }}">{{ $content->title }}</h1>
    </div>

    <div class="lms-content-layout">
      <div class="lms-content-main animate-fade-in">
        <div class="lms-card" style="overflow:hidden;">
            <livewire:course.content-viewer
                :course-id="$courseId" :module-id="$moduleId" :content-id="$contentId"
                :key="'content-viewer'" />
        </div>

        <livewire:course.notes-card  :course-id="$courseId" :current-content-id="$contentId" :key="'notes-card'" />
        <livewire:course.reels-strip :course-id="$courseId" :key="'reels-strip'" />
      </div>

      <x-portal.course-outline :courseModule="$modules" :module="$module"
                               :content="$content" :enrollment="$enrollment" :reactive="true" />
    </div>
</div>
```

> The `:reactive="true"` flag on the outline is legacy back-compat — see `course-outline.blade.php:17` ("kept for back-compat; wire:navigate now handles SPA nav"). Lesson navigation is driven by `wire:navigate` links (`course-outline.blade.php:67`), **not** a reactive prop.

### 3.6 Register every module component by hand

Module components are **not** auto-discovered — discovery only scans `App\Livewire` (`config/livewire.php` `class_namespace => 'App\Livewire'`). Register the page and all children in the module provider:

```php
// Modules/Course/Providers/CourseServiceProvider.php:41-46
Livewire::component('course.enrollment-form', EnrollmentForm::class);
Livewire::component('course.content-page',    CourseContentPage::class);
Livewire::component('course.content-viewer',  CourseContentViewer::class);
Livewire::component('course.notes-card',      CourseNotesCard::class);
Livewire::component('course.reels-strip',     CourseReelsStrip::class);
```

A missing registration is silent until a `<livewire:course.*>` tag throws "Unable to find component".

### 3.7 Move CSS / JS libs / orchestrator to the layout

Everything in the old view's `@push('after-styles')` / `@push('after-scripts')` was relocated to `student::portal.layouts.app` (CSS in `<head>` ≈ 143–240; six libs 513–518; orchestrator `<script>` 525–882). See §5 for why.

### 3.8 Delete the old controller view, then grep for orphans

Deleting the old `CoursesController@content` action and its `portal/courses/content.blade.php` view is part of the conversion, not an afterthought — and it carries a **cleanup obligation**. Because the JS libraries are now loaded **unconditionally** from the layout, any lingering `@push('after-scripts')` lib tag in a leftover view would load the same library (jQuery, DFlip, Vimeo, d3, markmap, Panzoom) a **second** time. Double-loading jQuery/DFlip re-defines the global and can detach already-bound flipBook plugins.

After deleting the old view, grep the codebase for each old asset path and confirm every library is referenced **exactly once** (only in the layout), e.g.:

```bash
grep -rn "dflip.min.js\|panzoom.min.js\|markmap-view.min.js\|vimeo/player" \
     resources Modules --include="*.blade.php"
```

---

## 4. Optimization patterns

#### Scalar IDs, not Eloquent collections

Children receive only `:course-id` / `:module-id` / `:content-id`. Each `use ResolvesCourseAccess` and rebuilds the enrollment + outline server-side. This keeps every component's serialized snapshot to a few ints, and re-applies the unlock/release gate in every layer (defence in depth).

```php
// Modules/Course/Livewire/Concerns/ResolvesCourseAccess.php:29-57
#[Computed(persist: true)]
public function enrollment(): CourseEnrollment
{
    $student = Auth::guard('student')->user();
    return CourseEnrollment::with(['course.modules.contents', 'course.modules.quiz'])
        ->where('student_id', $student->id)->where('course_id', $this->courseId)
        ->active()->firstOrFail();
}

#[Computed(persist: true)]
public function modules() { /* maps ->unlocked / ->released onto each module/content */ }
```

`#[Computed(persist:true)]` is more than a request memo, but its cross-request benefit is limited here. Verified in `vendor/livewire/livewire/src/Features/SupportComputed/BaseComputed.php`: `persist:true` calls `Cache::remember($key, 3600, …)` on the **default cache store**, keyed `lw_computed.{componentId}.{name}` (`:80`/`:115`), plus an in-request memo (`:35`). Because the key embeds the per-page-load component id, cross-request reuse is limited — the **dominant benefit here is the in-request memo** that stops every child re-running the enrollment eager-load.

Two cautions follow from the persisted store:

- If the default store is `array` (common in tests), the value never survives the request at all — so behaviour falls back entirely to the in-request memo.
- On a shared store, the `3600`s TTL means a **stale enrollment/outline can be served for up to an hour** after an admin changes module-unlock rules. Given that the real win is the in-request memo, a plain `#[Computed]` (no `persist`) would behave nearly identically here while avoiding the staleness window — `persist:true` is arguably the wrong tool for data whose access gates can change mid-session.

#### Defence-in-depth re-gating

The viewer independently re-checks before minting a signed URL — never trust the parent alone:

```php
// Modules/Course/Livewire/CourseContentViewer.php:50-56
$released  = $this->enrollment->isModuleUnlocked($module) && $content->isReleasedFor($this->enrollment);
$streamUrl = $released ? ContentStreamController::signedUrl($content, 600) : null;
```

> Signed URLs are regenerated on **every** `render()`, including each `wire:poll.6s` tick while a PDF is processing. That is correct (the gate is re-checked each time); just do not assume a stable media URL across polls.

#### `#[Reactive]` where the parent drives state; constant `:key` so the child instance persists

```php
// Modules/Course/Livewire/CourseContentViewer.php:36-41
#[Reactive] public int $moduleId;
#[Reactive] public int $contentId;
```

The children are mounted with **constant** keys (`'content-viewer'`, `'notes-card'`, `'reels-strip'`), so their instances persist across parent re-renders and only props update — that is what lets `#[Reactive]` do in-place updates rather than re-mounting. `CourseNotesCard` uses `#[Reactive] currentContentId` purely to move the "Viewing" highlight.

> **Vestigial today:** under the shipped `wire:navigate` model the outline re-mounts the whole page (new URL/body), and `CourseContentPage` has **no action that mutates `moduleId`/`contentId`** server-side after `mount()`. So these `#[Reactive]` props are effectively dead code right now — they would only fire if a `selectContent()`-style in-place swap were re-introduced (the parent mutating the IDs in a round-trip without a URL change). The same applies to the viewer's docblock (`CourseContentViewer.php:20-22`) and the page docblock (`course-content-page.blade.php:25-26`), which still describe a `content-selected` event and a `refresh()` call — those comments are **stale**; the live wiring is `navigate-start → teardown` and `navigated → mountViewers()`. Do not trust them when maintaining this code; consider removing the `#[Reactive]` attributes and correcting the comments.

#### `wire:ignore` + no reactive props for JS-owned regions

`CourseReelsStrip` has only `public int $courseId` (no `#[Reactive]`, no `wire:model`). Its JS state survives lesson navigation for two concrete reasons:

1. Navigation is a `wire:navigate` **full-body swap** that re-mounts everything from scratch — there is no in-place Livewire morph of this region to disturb it; and
2. the feed DOM is wrapped in `wire:ignore`, so even a same-round-trip morph would leave it untouched.

```blade
{{-- Modules/Course/Resources/views/livewire/course-reels-strip.blade.php:24 --}}
<div wire:ignore wire:key="reels-{{ $courseId }}"> … JS-built feed … </div>
```

A common misreading to avoid: the absence of reactive props does **not** make Livewire skip the child's update. `SupportReactiveProps::shouldSkipUpdate()` (`vendor/livewire/livewire/src/Features/SupportReactiveProps/SupportReactiveProps.php:53-84`) is the *reactive-prop* fast-path — it returns `true` (skip the child round-trip) **only** when the component *has* `#[Reactive]` props and every one of them already matches the parent's pending params. With no reactive props it returns `false` at `:59` (no skip). So a non-reactive child would in fact re-render on a same-round-trip parent re-render; reels survives purely because of the `wire:navigate` + `wire:ignore` combination above.

#### Single-root even when empty

Notes and reels wrap their `@if(...isNotEmpty())` body **inside** an always-present outer `<div>`, so the component still has one root when the course has no notes/reels. Moving the `@if` outside the root would render zero root elements and trip the single-root rule.

#### `wire:key` morph isolation

Content-id-keyed roots force Livewire to *replace* (not patch) the subtree on lesson change — important for the media DOM the orchestrator re-binds: `wire:key="head-{id}"` (page view `:54`), `viewer-{id}` (viewer view), `note-{id}` (notes), `lesson-{id}` (outline `:68`), `reels-{courseId}` (reels).

#### `wire:poll` scoped to one child

The viewer's "preparing" PDF state carries `wire:poll.6s`, which re-renders only that child until `flipbookReady()` flips true — no hard reload, SPA state preserved.

#### SPA navigation

Outline lesson links are `<a wire:navigate wire:key="lesson-{id}">` (`course-outline.blade.php:66-69`). `wire:navigate.hover` can be added to prefetch the destination on hover for snappier lesson switching.

#### `#[Lazy]` candidates

The below-the-fold `reels-strip` / `notes-card` are good candidates for `#[Lazy]` + a skeleton `placeholder()` to shrink the initial payload (the global `component_placeholder` is `null` in `config/livewire.php`).

---

## 5. Assets & JavaScript under `wire:navigate` (the critical section)

`wire:navigate` fetches the next page over XHR, **swaps the entire `<body>`, and re-executes every `<script>` in it**. Two consequences drive every decision here.

A foundational caveat that ties this whole section together: SPA continuity only holds **between Livewire pages**. Because `@livewireScripts` is gated on `portal.livewire.active` (Pitfall (d)), navigating from the content page to a **non-Livewire** portal page (dashboard, course `show`) loads standalone Alpine and **no** `@livewireScripts` — Livewire is torn down, and navigating back is effectively a fresh boot. This is exactly why the `content → dashboard → content` round-trip defeats `data-navigate-once` (§5.4) and why a window-level guard, not a script attribute, is required.

### 5.1 Why CSS / libs / orchestrator live in the layout

`@push('after-styles')` / `@push('after-scripts')` inside a component view writes into a layout `@stack` **only on the first hard render**. After a `wire:navigate` body swap the component HTML is morphed but the pushed stack content is not re-emitted — the assets silently vanish. So the layout loads them **unconditionally** (dormant on non-content pages):

```blade
{{-- Modules/Student/Resources/views/portal/layouts/app.blade.php:513-518 --}}
<script src="{{ asset('assets/plugins/vimeo/player.min.js') }}"></script>
<script src="{{ asset('dflip/js/libs/jquery.min.js') }}"></script>
<script src="{{ asset('dflip/js/dflip.min.js') }}"></script>      {{-- needs jQuery above --}}
<script src="{{ asset('assets/plugins/panzoom/panzoom.min.js') }}"></script>
<script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
<script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script> {{-- needs d3 above --}}
```

The top-to-bottom source order here is **load-bearing under `wire:navigate`**: `prepNewBodyScriptTagsToRun` re-executes new-body scripts in document order, so this fixed ordering is what guarantees jQuery is defined before DFlip (and d3 before markmap) on **every** swap. Moving these into `@assets` (which de-dupes by key, not by source order) could break that dependency.

> **Per-lesson data that JS needs stays inside the morphable component DOM**, not the layout: the PDF page-image URL list rides in `<script type="application/json" class="js-pdf-pages">@json($pdfPages)</script>` and the markmap tree in `#markmapData` inside `.protected-viewer`. The orchestrator reads them by class/id after each swap.

### 5.2 The bind-once orchestrator (window guard)

Because the inline orchestrator `<script>` is re-executed on every swap (§6b), it is wrapped in a window-level once-guard so document/window listeners bind exactly **once per hard load**; the `livewire:navigated` listener bound here then drives every subsequent swap:

```js
// Modules/Student/Resources/views/portal/layouts/app.blade.php:538-544, 864-880
(function () {
    if (window.__lmsViewerOrchestrator) { return; }   // ← the actual variable name
    window.__lmsViewerOrchestrator = true;

    // … teardown() / mountViewers() / initReelFeed() …

    document.addEventListener('livewire:navigate-start', teardown);   // clean up before the swap
    document.addEventListener('livewire:navigated', function () {
        requestAnimationFrame(function () { requestAnimationFrame(function () {
            mountViewers(); initReelFeed();     // double-rAF lets the morphed DOM settle before measuring
        }); });
    });

    // First paint on a hard load (not a wire:navigate swap).
    function boot() { mountViewers(); initReelFeed(); }
    document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', boot)
        : boot();
})();
```

The `boot()` path (`app.blade.php:874-880`) is essential: on a **hard** page load there is no `livewire:navigated` event, so the first mount is driven by `DOMContentLoaded` (or runs immediately if the DOM is already parsed). The `livewire:navigated` listener only covers subsequent SPA swaps.

The double `requestAnimationFrame` is not cosmetic. DFlip's `bookHeight()` and markmap's layout both measure `getBoundingClientRect()`; if they run at `livewire:navigated` time the morphed DOM may still be zero-height, producing a **collapsed / 0-px flipbook** or a markmap that never creates (its `ensureCreated` keeps returning false until a later resize). The two frames let layout settle before measuring — do not "simplify" it to a single frame or a microtask.

### 5.3 Idempotent viewer init

`teardown()` runs on `livewire:navigate-start` (dispose DFlip, destroy Vimeo players, disconnect the markmap `ResizeObserver` + wipe `#markmapSvg`, remove the Panzoom wheel listener). `initFlip()` stores `mount._flipBook = live.flip` (`app.blade.php:631`) as the disposal handle. Idempotency today rests on the **teardown-before-mount discipline plus that handle**, not a literal early-return.

This is a specific instance of a general rule worth stating outright:

> **Every mount must have a symmetric teardown.** Anything `initFlip` / `initMarkmap` / `initPanzoom` / `initVimeo` creates — library instances, `ResizeObserver`s, manually-added document/window listeners, fullscreen handlers — must have a matching disposal in `teardown()`. If it does not, it leaks across navigations exactly like the `initReelFeed` listeners do (§5.6). When adapting this orchestrator to a new widget, audit the new `init*` against `teardown()` first.

> **Hardening tip (recommended addition — not currently present):** for a pure re-entrancy guard against a stray double `mountViewers()` with no intervening teardown, add `if (mount._flipBook) { return; }` immediately after `var mount = root.querySelector('#df_book')` in `initFlip()`. The shipped code does not have this early-return; it relies on teardown-before-mount.

### 5.4 `data-navigate-once` and its limitation

`data-navigate-once` only skips a script when its hash matches a script in the **immediately-previous** body (`prepNewBodyScriptTagsToRun` → `cloneScriptTag` in `vendor/livewire/livewire/dist/livewire.esm.js`). A `content → dashboard → content` round-trip re-runs the script because the previous body wasn't a content page — and, per the Alpine gate, the dashboard is a non-Livewire page with no orchestrator script at all, so it can never match. That is why the explicit `window.__lmsViewerOrchestrator` boolean is required; `data-navigate-once` alone is insufficient.

### 5.5 The idiomatic Livewire-4 alternative (`@script` / `@assets`)

For new component-scoped JS, Livewire 4 offers `@script…@endscript` (runs after the component mounts, re-runs on update, has `$wire`) and `@assets…@endassets` (head assets loaded **once per page-load**, de-duplicated by key). These are the canonical replacements for `@push`. The LMS deliberately **deviates**: DFlip / markmap / Panzoom / Vimeo are heavy third-party widgets that must persist across full body-swaps and exist on every SPA page, so they were hoisted to the persistent layout with one window-guarded orchestrator. Default to `@script` / `@assets`; deviate to the layout only for cross-page-persistent third-party widgets like these (and recall that `@assets` de-dupes by key, not source order — see §5.1).

### 5.6 Residual caveat — `initReelFeed` listener accumulation

`initReelFeed()` (`app.blade.php:764-858`) adds a document-level `click` opener (848–851) and `keydown` handler (852–857) **every time it runs** — and it runs on every `livewire:navigated` plus first boot. Across N navigations there are N of each on `document`. The feed-scoped `click` at 843–847 is garbage-collected **specifically because `wire:navigate` replaces the entire `<body>`** — it would **not** be cleaned up on a non-navigate re-render (though `reels-strip` has no reactive props, so that path does not fire today); the two `document` listeners leak regardless. **Fix:** guard them behind a window flag, or bind a single delegated handler once outside `initReelFeed`, mirroring the orchestrator's once-guard. This is the concrete example of the symmetric-teardown rule in §5.3.

---

## 6. Pitfalls & gotchas

### (a) A Blade directive as literal text inside a `<script>` JS comment

- **Symptom:** the component dehydrated to **only its `<script>` tags** — root Livewire attributes landed on a `<script>`, the `<div>` body vanished, and (in debug) `SupportMultipleRootElementDetection` crashed with "Attempt to read property childNodes on null".
- **Root cause:** Blade's compiler is a text preprocessor — it compiles `@push` / `@section` / `@if` even inside a `// …` JS comment or a string. A literal `@push('after-scripts')` in a comment opened a nested push and corrupted the output-buffer/push stack.
- **Fix:** never let a registered directive name appear as literal `@word(` text in JS. Use `{{-- --}}` Blade comments (stripped at compile time) or reword. The current orchestrator comments deliberately say "wire:navigate" / "livewire:navigated" and contain no `@directive(` text.

### (b) `wire:navigate` re-executes body `<script>`s

- **Symptom:** duplicate DFlip flipbooks / Vimeo players piled up; document/window listeners stacked; one `livewire:navigated` fired `mountViewers()` several times.
- **Root cause:** `prepNewBodyScriptTagsToRun` clones+replaces each new-body `<script>` into a fresh executable tag, re-running it.
- **Fix:** the `window.__lmsViewerOrchestrator` once-guard (§5.2) + idempotent init/teardown (§5.3). `data-navigate-once` alone is insufficient (§5.4).

### (c) `SupportMultipleRootElementDetection` debug crash

- **Symptom:** "Attempt to read property childNodes on null" instead of a clean error — masking the real cause.
- **Root cause:** the check runs as a post-`mount` callback (`SupportMultipleRootElementDetection.php:12-18`), only when `config('app.debug')` is true. When (a) had dehydrated the component to script-only HTML, the detector stripped `<script>` / `<style>`, `loadHTML()` produced no `<body>`, and iterating `$body->childNodes` threw on null.
- **Fix:** fix the real cause (a), and verify the component emits exactly one root element with a non-null body (§7).

### (d) Double Alpine

- **Symptom:** Livewire initialises zero components — `wire:click` is dead and clicks fall back to full reloads.
- **Root cause:** the layout loads the standalone CDN Alpine **and** `@livewireScripts` (which bundles its own Alpine); two Alpine instances collide.
- **Fix:** gate them mutually-exclusively on a request-time container flag. The page view sets it with `app()->instance('portal.livewire.active', true)` (`course-content-page.blade.php:41`); the layout branches on it:

```blade
{{-- app.blade.php:420-422 (standalone Alpine only when NOT a Livewire page) --}}
@unless(app()->bound('portal.livewire.active'))
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endunless

{{-- app.blade.php:505-507 (Livewire + its bundled Alpine only on Livewire pages) --}}
@if(app()->bound('portal.livewire.active'))
    @livewireScripts
@endif
```

> **Ordering dependency:** this works only because the component view is rendered (via `render()->extends()->section()`) **before** the layout's closing-body `@if` / `@unless` evaluate, so the binding already exists. `app()->instance()` (not `bind` / `singleton`) registers an already-resolved value, so `app()->bound()` returns true immediately. If a future page forgets the `@php` line — or puts it after `@yield('content')` — the layout silently falls back to standalone Alpine and Livewire never boots.

### (e) Themify-vs-Tabler icon collision

- **Symptom:** Tabler icons render as wrong glyphs after loading the DFlip/Themify CSS.
- **Root cause:** `themify-icons.min.css` declares `[class^="ti-"]:before`, which globally overrides Tabler.
- **Fix:** the reconciliation block in the layout head (`app.blade.php:144-162`) re-asserts Tabler for elements carrying the `.ti` base class via `i.ti::before, [class~="ti"]::before { font-family:"tabler-icons" !important; }` (`:149`) plus per-glyph content overrides. Keep this block when hoisting the Themify CSS into a shared layout.

---

## 7. How to verify

### 7.1 Single-root / non-null-body harness (tinker / CLI)

Mount the page component out-of-band, with debug on so the detection logic is active like the browser. The detector runs as a post-`mount` callback (`SupportMultipleRootElementDetection.php:12-18`) only when `config('app.debug')` is true, so it fires on the initial component mount; the harness below re-implements its `getRootElementCount` (`:30-53`) exactly. **Derive the IDs from a real seeded enrollment** rather than hard-coding them — bad IDs `findOrFail`-404 before any single-root check runs.

```php
$enrollment = \Modules\Course\Models\CourseEnrollment::with('course.modules.contents')->active()->firstOrFail();
Auth::guard('student')->login($enrollment->student);
config(['app.debug' => true]);   // detection active, like the browser

function rootCount($html) {
    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html);
    $html = preg_replace('/<style\b[^>]*>.*?<\/style>/si', '', $html);
    $dom  = new DOMDocument(); @$dom->loadHTML($html, LIBXML_NOERROR);
    $body = $dom->getElementsByTagName('body')->item(0);
    if ($body === null) return 'NULL-BODY-CRASH';     // ← Pitfall (a)/(c)
    $c = 0; foreach ($body->childNodes as $n) { if ($n->nodeType === XML_ELEMENT_NODE) $c++; }
    return "rootElements=$c";                          // ← must be exactly 1
}

// Pick a few real (module, content) pairs covering pdf / mindmap / notes / video.
foreach ($enrollment->course->modules->flatMap->contents->take(4) as $content) {
    $html = app('livewire')->mount('course.content-page', [
        'course'  => $enrollment->course_id,
        'module'  => $content->course_module_id,
        'content' => $content->id,
    ]);
    echo sprintf("content %-5d (%-8s): %s\n", $content->id, $content->type, rootCount($html));
}
```

Expect `rootElements=1` (never `NULL-BODY-CRASH`, never `≠1`) for every content type. A sweep variant should also assert the first top-level tag is `<div>` and that no `<script>` / `<style>` sits at the top level.

### 7.2 Component-test the mount gates

```php
Livewire::test(CourseContentPage::class, ['course'=>$c,'module'=>$m,'content'=>$locked])
    ->assertStatus(423);   // locked module
Livewire::test(CourseContentPage::class, ['course'=>$c,'module'=>$m,'content'=>$unreleased])
    ->assertStatus(425);   // unreleased content
Livewire::test(CourseContentPage::class, ['course'=>$c,'module'=>$m,'content'=>$ok])
    ->assertSet('contentId', $ok)->assertSee($lessonTitle);
```

### 7.3 Duplicate-viewer regression — needs the **browser**

The script re-run bug only manifests across real `wire:navigate` swaps. Manually click: outline → lesson A → lesson B → dashboard → back to a lesson, and confirm:

- exactly **one** DFlip flipbook mounts (no piled-up books);
- document/window listeners do **not** accumulate (no duplicate `keydown` / `resize` handlers — watch the `initReelFeed` document listeners in §5.6 specifically);
- a single `livewire:navigated` fires one `mountViewers()`;
- `window.__lmsViewerOrchestrator === true` and re-entering the page does **not** re-run the IIFE body past the guard;
- a **hard reload** of a lesson still mounts the viewer (exercises the `boot()` / `DOMContentLoaded` path, not just `livewire:navigated`).

---

## 8. Professional conversion checklist

1. [ ] Route points at the component class (`Route::get($uri, MyComponent::class)`), **not** `::class@__invoke`.
2. [ ] `mount()` types route params as `int` (raw IDs) and re-applies the controller's authorization gates (`abort_unless` 423/425).
3. [ ] Public state is **scalar IDs only**; heavy models come from `#[Computed]`. Prefer plain `#[Computed]`; reserve `persist:true` for genuinely stable data, knowing it caches on the default store for 3600s (staleness risk) and that the dominant win is the in-request memo.
4. [ ] `render()` uses `->extends('layout')->section('content')` (or `->layout()` / `#[Layout]` for a slot layout) — never a literal `@extends` in the view.
5. [ ] The component view emits **exactly one root element**; no `@push` / `@stack` / `@section` / `<script>` / `<style>` as siblings of the root.
6. [ ] Children receive scalar IDs (prop-injection from the parent tag, **not** route binding), use a shared access trait, and **re-apply the access gate** independently.
7. [ ] Child `:key` strings are **constant** (so `#[Reactive]` updates in place and JS state survives); morph regions carry content-id `wire:key`s.
8. [ ] JS-stateful regions are `wire:ignore` and take **no** reactive props (survival comes from `wire:navigate` + `wire:ignore`, not from a `shouldSkipUpdate` short-circuit).
9. [ ] Every module Livewire component (page + children) is registered in the module provider with `Livewire::component('alias', Class::class)`.
10. [ ] The old controller action **and** its view are deleted, and a grep confirms each hoisted library is referenced exactly once (only in the layout) — no duplicate lib loads.
11. [ ] Viewer CSS + JS libraries + the orchestrator live in the **persistent layout**, loaded unconditionally (not in component `@push`), in correct top-to-bottom dependency order.
12. [ ] The orchestrator has a `window.__…` once-guard; `init*` and `teardown()` are symmetric/idempotent; lifecycle wired to `livewire:navigate-start` / `livewire:navigated` **and** a `DOMContentLoaded` first-paint `boot()`.
13. [ ] No registered Blade directive (`@push` / `@section` / `@if` / `@extends`) appears as literal text inside any `<script>` — use `{{-- --}}` or reword.
14. [ ] The page view sets `app()->instance('portal.livewire.active', true)` **before** the layout's closing scripts evaluate; standalone Alpine and `@livewireScripts` are mutually exclusive on that flag.
15. [ ] Themify/Tabler (or equivalent) icon reconciliation is preserved when hoisting third-party CSS into the shared layout.
16. [ ] Verified: single-root/non-null-body harness passes for every content type; mount-gate component tests pass; browser navigation (including a hard reload) shows no duplicate viewers or leaked listeners.
17. [ ] Residual `initReelFeed` document-listener accumulation is fixed or knowingly accepted; stale `refresh()` / `content-selected` docblocks are corrected.
