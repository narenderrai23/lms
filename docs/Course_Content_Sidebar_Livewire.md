# VIBES Academy — Reactive Content Sidebar (No-Refresh Lesson Navigation)

### Technical Documentation

**Project:** VIBES Academy – Online Training & Learning Management Portal (LMS)
**Module:** Course / Student Portal — Content Viewer
**Version:** 1.0
**Last updated:** 30 June 2026

---

## 1. Overview

The student content viewer (the lesson page with the video/PDF/mind-map on the left and the **Course Content** list on the right) is a **full-page Livewire component composed of three child Livewire components** — the media **viewer**, the **Course Notes** card, and the course-wide **reels** strip. Clicking a lesson in the right sidebar swaps the lesson **in place — without a full page reload**: the URL, page title, breadcrumb, main viewer, and "Course Notes" highlight all update, while the heavy media viewers (flipbook, mind-map, reels, Vimeo) are torn down and rebuilt for the new lesson.

The page owns the "which lesson is open" state and the `selectContent()` navigation action; the open lesson flows down to the viewer and notes-card children as `#[Reactive]` props, so they re-render in the **same round-trip** when it changes. The reels strip takes no reactive props and never re-renders (its feed's player/observer state survives navigation untouched). Each child resolves its own data from scalar IDs and re-applies the same student-scoped unlock/release gates (shared via the `ResolvesCourseAccess` trait), so no heavy Eloquent collections cross the component boundary.

**Why Livewire rather than plain links?**

| Before (plain links) | After (Livewire) |
|---|---|
| Every lesson click = full page reload (white flash, re-download of CSS/JS, re-init of everything). | Lesson click = small AJAX round-trip; only the lesson region re-renders. |
| Server re-rendered the whole layout each time. | Server re-renders only the component's HTML. |
| Browser history worked natively. | History is kept in sync via `history.pushState` so Back/Forward and refresh still work. |

**Key files**

| File | Role |
|---|---|
| [`Modules/Course/Livewire/CourseContentPage.php`](../Modules/Course/Livewire/CourseContentPage.php) | The full-page Livewire component (server side) — owns lesson state + `selectContent()`. |
| [`Modules/Course/Resources/views/livewire/course-content-page.blade.php`](../Modules/Course/Resources/views/livewire/course-content-page.blade.php) | Page view: styles, the three child `<livewire:…>` tags, sidebar + the JS "viewer orchestrator". |
| [`Modules/Course/Livewire/CourseContentViewer.php`](../Modules/Course/Livewire/CourseContentViewer.php) + [view](../Modules/Course/Resources/views/livewire/course-content-viewer.blade.php) | Child: the keyed per-lesson media viewer. Reactive `moduleId`/`contentId`. |
| [`Modules/Course/Livewire/CourseNotesCard.php`](../Modules/Course/Livewire/CourseNotesCard.php) + [view](../Modules/Course/Resources/views/livewire/course-notes-card.blade.php) | Child: aggregated Course Notes card. Reactive `currentContentId`; links call `$parent.selectContent`. |
| [`Modules/Course/Livewire/CourseReelsStrip.php`](../Modules/Course/Livewire/CourseReelsStrip.php) + [view](../Modules/Course/Resources/views/livewire/course-reels-strip.blade.php) | Child: course-wide reels strip + feed. No reactive props → never re-renders. |
| [`Modules/Course/Livewire/Concerns/ResolvesCourseAccess.php`](../Modules/Course/Livewire/Concerns/ResolvesCourseAccess.php) | Shared trait: rebuilds the enrollment + gated outline tree from `courseId` for every component. |
| [`resources/views/components/portal/course-outline.blade.php`](../resources/views/components/portal/course-outline.blade.php) | The right sidebar. `:reactive` prop turns lesson links into Livewire actions. |
| [`Modules/Course/Providers/CourseServiceProvider.php`](../Modules/Course/Providers/CourseServiceProvider.php) | Registers the page + three child components (`course.content-page`, `course.content-viewer`, `course.notes-card`, `course.reels-strip`). |
| [`Modules/Course/routes/web.php`](../Modules/Course/routes/web.php) | Route `student.portal.courses.content` points at the component class. |
| [`Modules/Student/Resources/views/portal/layouts/app.blade.php`](../Modules/Student/Resources/views/portal/layouts/app.blade.php) | Portal layout — carries `@livewireStyles` / `@livewireScripts`. |

---

## 2. How a lesson click flows (end to end)

```
┌─────────────────────────────────────────────────────────────────────────┐
│ 1. Student clicks a lesson in the right sidebar (course-outline.blade)     │
│       <a wire:click.prevent="selectContent(moduleId, contentId)">          │
└───────────────────────────────┬───────────────────────────────────────────┘
                                 │  (AJAX, no page reload)
                                 ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ 2. SERVER — CourseContentPage::selectContent($moduleId, $contentId)        │
│      • re-checks module is unlocked AND content is released (security)     │
│      • updates $moduleId / $contentId                                      │
│      • clears the cached module/content computed props                     │
│      • dispatches browser event:  content-selected { url, title }          │
└───────────────────────────────┬───────────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ 3. SERVER — render() runs again for the new lesson                         │
│      • fresh signed stream URL, fresh PDF page list, fresh mind-map tree   │
│      • returns only the component's HTML                                   │
└───────────────────────────────┬───────────────────────────────────────────┘
                                 │  (HTML diff sent back)
                                 ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ 4. BROWSER — Livewire "morphs" the DOM                                     │
│      • the main viewer subtree is keyed (wire:key="viewer-{id}") so it is  │
│        REPLACED wholesale with the new lesson's markup                     │
│      • the reels strip/feed is wire:ignore'd → left untouched              │
└───────────────────────────────┬───────────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ 5. BROWSER — orchestrator handles the content-selected event               │
│      • history.pushState(url)  → address bar + refresh/back work           │
│      • document.title = new lesson title                                   │
│      • teardown() previous viewers, then mount the new lesson's viewer     │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## 3. The right sidebar (`course-outline`)

The sidebar is the shared `<x-portal.course-outline>` Blade component. It is used on three pages (course show, module, and the content viewer). Only the content viewer needs reactive behaviour, so the component takes a `reactive` flag:

```blade
{{-- props --}}
@props([
    'courseModule', 'module', 'content', 'enrollment',
    'reactive' => false,   // true only inside the Livewire content page
])
```

A released lesson row renders as:

```blade
<a href="{{ route('student.portal.courses.content', [$enrollment->course_id, $m->id, $c->id]) }}"
   @if ($reactive)
       wire:click.prevent="selectContent({{ $m->id }}, {{ $c->id }})"
       wire:key="lesson-{{ $c->id }}"
   @endif
   class="lms-nav-lesson {{ $isCurrent ? 'is-active' : '' }}">
   ...
</a>
```

**Why both `href` and `wire:click.prevent`:**
- `wire:click.prevent` intercepts the click and runs the Livewire action **without navigating** (no reload).
- The real `href` is kept as a fallback: it makes the link copyable/openable in a new tab and degrades gracefully if JS is unavailable.

On the content viewer page the component is invoked with `:reactive="true"`:

```blade
<x-portal.course-outline :courseModule="$modules" :module="$module"
                         :content="$content" :enrollment="$enrollment"
                         :reactive="true" />
```

On the other pages it is invoked **without** `:reactive`, so the links stay ordinary navigations — those pages are not Livewire components and are unchanged.

> Locked / unreleased lessons render as a non-clickable `<span>` (a lock or "Day N" badge), exactly as before. Reels are intentionally excluded from the outline — they live in their own strip.

---

## 4. The Livewire component (`CourseContentPage`)

### 4.1 State

Three public properties define "which lesson is open". Only `moduleId`/`contentId` change as the student navigates:

```php
public int $courseId;   // immutable in practice
public int $moduleId;
public int $contentId;
```

### 4.2 Mount (initial page load / refresh)

The route `courses/{course}/modules/{module}/contents/{content}` binds straight to the component; `mount()` receives the three route params and re-applies the same gates the old controller used:

```php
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

Because the URL is updated on every in-place navigation (Section 6), a **browser refresh** re-enters `mount()` with the current lesson's params and lands exactly where the student was.

### 4.3 Data (computed properties)

```php
#[Computed(persist: true)] public function enrollment() { ... }  // course-wide, cached
#[Computed(persist: true)] public function modules()    { ... }  // outline tree, cached
#[Computed] public function module()  { ... }   // recomputed per lesson
#[Computed] public function content() { ... }   // recomputed per lesson
```

- `enrollment` and `modules` are **course-wide** and don't change while navigating within a course, so they `persist` for the request.
- `module` and `content` are cleared on each navigation so they reflect the newly-selected lesson.

`render()` passes these into the view as the same `$enrollment / $module / $content / $modules` variables the original page used — which is why the 800-line markup barely changed — and renders into the traditional `@yield`-based portal layout:

```php
return view('course::livewire.course-content-page', [...])
    ->extends('student::portal.layouts.app')
    ->section('content');
```

> `->extends()->section('content')` is the bridge between Livewire full-page components and a classic `@yield('content')` layout. It also makes the view's `@push('after-styles')` / `@push('after-scripts')` land in the layout's `@stack`s on the initial render.

### 4.4 Navigation action (the no-refresh swap)

```php
public function selectContent(int $moduleId, int $contentId): void
{
    $module = $this->resolveModule($moduleId);
    if (! $this->enrollment->isModuleUnlocked($module)) {
        return;                       // locked → ignore the click
    }

    $content = $this->resolveContent($module, $contentId);
    if (! $content->isReleasedFor($this->enrollment)) {
        return;                       // not yet released → ignore
    }

    $this->moduleId  = $moduleId;
    $this->contentId = $contentId;
    unset($this->module, $this->content);   // drop caches → recompute for new lesson

    $this->dispatch(
        'content-selected',
        url:   route('student.portal.courses.content', [$this->courseId, $moduleId, $contentId]),
        title: $content->title,
    );
}
```

**Security:** the gates are re-checked **server-side on every call**. A tampered request (e.g. a hand-crafted `selectContent` with a locked module's id) is silently ignored — the state does not change and no event is dispatched. The enrollment is always scoped to the authenticated student, so one student can never reach another's or a locked/unreleased lesson.

### 4.5 The three child components

The lesson region is split into three nested Livewire components, registered alongside the page in `CourseServiceProvider`:

| Component (alias) | Re-renders on nav? | How it gets the open lesson |
|---|---|---|
| `course.content-viewer` | **Yes** — `#[Reactive] moduleId/contentId` | Page passes the IDs down; on change the child re-renders with fresh signed URLs / page list / mind-map tree. |
| `course.notes-card` | **Yes** — `#[Reactive] currentContentId` | Used only to move the "Viewing" highlight; the "Open notes" links call `wire:click="$parent.selectContent(...)"`. |
| `course.reels-strip` | **No** — no reactive props | Course-wide; mounted once and never re-rendered, so its feed's player/`IntersectionObserver` state survives navigation. Inner feed is also `wire:ignore`d. |

```blade
{{-- in course-content-page.blade.php --}}
<livewire:course.content-viewer :course-id="$courseId" :module-id="$moduleId" :content-id="$contentId" :key="'content-viewer'" />
<livewire:course.notes-card      :course-id="$courseId" :current-content-id="$contentId" :key="'notes-card'" />
<livewire:course.reels-strip     :course-id="$courseId" :key="'reels-strip'" />
```

**Data sharing — IDs, not models.** Each child receives only scalar IDs and rebuilds the enrollment + outline tree itself via the shared `ResolvesCourseAccess` trait (the `enrollment`/`modules` `#[Computed(persist: true)]` props and `resolveModule`/`resolveContent` helpers). This keeps the Livewire payloads small (no dehydrating/rehydrating of large Eloquent collections across components) and re-applies the same student-scoped gates in every component — the viewer, for instance, refuses to mint a signed stream URL for a lesson that isn't unlocked + released, even though the page already gated the click.

**Why `#[Reactive]` + `$parent` rather than four independent components:** the page stays the single owner of "which lesson is open" and the single security gate. A child never mutates that state directly — the notes card routes its navigation through `$parent.selectContent`, which re-checks the gates and then lets the new `contentId` flow back down as a reactive prop. One click → one round-trip → page + viewer + notes all update together.

---

## 5. Keeping the media viewers alive (the hard part)

Livewire updates the page by **morphing** the DOM (patching it in place). Third-party JS widgets — the **DFlip** PDF flipbook, **markmap** interactive mind-maps, **Panzoom** image mind-maps, the **Vimeo** SDK player, and the Instagram-style **reel feed** — are all initialised by imperative JavaScript at page load. A naive morph would leave them broken. Four techniques keep them working:

### 5.1 Load all viewer libraries once, unconditionally

The original page loaded markmap only for mind-map lessons. With in-place navigation you can jump from a video to a mind-map without a reload, so **every** viewer library is loaded once at page render:

```blade
@push('after-scripts')
    <script src="...vimeo/player.min.js"></script>
    <script src="...dflip/js/libs/jquery.min.js"></script>
    <script src="...dflip/js/dflip.min.js"></script>
    <script src="...panzoom/panzoom.min.js"></script>
    <script src="...markmap/d3.min.js"></script>
    <script src="...markmap/markmap-view.min.js"></script>
    ...
@endpush
```

### 5.2 Per-content data lives in the morphable DOM — not in a one-time push

`@push` blocks run **only on the first render**. So per-lesson data (PDF page-image URLs, the mind-map node tree, the Vimeo id, the signed stream URL) is emitted **inside** the viewer subtree, where the morph keeps it current:

```blade
<div class="protected-viewer"
     wire:key="viewer-{{ $content->id }}"
     data-content-id="{{ $content->id }}"
     data-content-type="{{ $content->type }}"
     data-content-title="{{ $content->title }}">
     ...
     {{-- PDF: page-image URLs read by the orchestrator on (re)init --}}
     <script type="application/json" class="js-pdf-pages">@json($pdfPages)</script>
</div>
```

### 5.3 `wire:key` to force a clean swap; `wire:ignore` to protect stable widgets

- The main viewer wrapper carries `wire:key="viewer-{{ $content->id }}"`. When the content id changes, Livewire sees a different key and **replaces the whole subtree** with fresh markup, rather than trying to morph one widget's internals into another's. The orchestrator then initialises the new viewer from clean DOM.
- The **reels** strip and full-screen feed are course-wide (identical for every lesson in the course) and hold their own player/observer state, so they are wrapped in `wire:ignore`. Livewire never touches them, so their JS survives navigation untouched.

### 5.4 An idempotent JS "orchestrator"

A single self-contained script (in the component view's `@push('after-scripts')`) owns viewer lifecycle. It:

1. Binds document-level listeners **once** (screenshot guards, the reel feed's click/keyboard handlers, window resize).
2. Defines `mountViewers()` — reads the current `.protected-viewer` DOM and initialises whichever viewer it finds (Vimeo / DFlip / markmap / Panzoom), and sets `document.title`.
3. Defines `teardown()` — disposes the previous flipbook (frees the WebGL context), destroys Vimeo players, disconnects the markmap `ResizeObserver`.
4. `refresh() = teardown() + mountViewers()`.

> The orchestrator lives in the **page** view and queries the **global DOM** (`document.querySelector('.protected-viewer')`, `#reelFeed`, …), not component-scoped DOM. That is why splitting the markup into child components is **invisible** to it: the viewer's elements still render into the page with the same ids/classes, and the page still dispatches the one `content-selected` event the orchestrator listens for. No JS changed in the split.

Wiring to Livewire's lifecycle:

```js
document.addEventListener('livewire:init', function () {
    Livewire.on('content-selected', function (payload) {
        var d = (Array.isArray(payload) ? payload[0] : payload) || {};
        if (d.url) { window.history.pushState({}, '', d.url); }       // URL stays in sync
        requestAnimationFrame(function () {                            // let the morph settle
            requestAnimationFrame(refresh);                            // rebuild viewers
        });
    });
});

// First paint:
mountViewers();
```

---

## 6. URL, title, history & refresh

| Concern | Behaviour |
|---|---|
| **Address bar** | After each in-place navigation the orchestrator calls `history.pushState(url)` with the selected lesson's canonical URL. |
| **Refresh (F5)** | Hits the same route; the component's `mount()` reads the params and reopens that exact lesson. |
| **Back / Forward** | Browser history holds each visited lesson URL (via `pushState`). |
| **Page title** | Updated from the dispatched `title` (and from the `data-content-title` attribute on first paint). |
| **Breadcrumb** | Re-rendered server-side each navigation, so module/lesson labels stay correct. |

---

## 7. What changed vs. the old implementation

| Area | Old | New |
|---|---|---|
| Route target | `CoursesController@content` (controller action) | `CourseContentPage::class` (full-page Livewire component) |
| Sidebar links | Plain `<a href>` → full reload | `wire:click.prevent="selectContent()"` → in-place swap (with `href` fallback) |
| Old view | `portal/courses/content.blade.php` | Removed; replaced by `livewire/course-content-page.blade.php` |
| "Preparing document" PDF poll | `<script>setTimeout(reload, 6000)</script>` | `wire:poll.6s` (re-renders without a hard reload) |
| Viewer libraries | Loaded conditionally per type | Loaded once, unconditionally |
| Viewer init | Inline IIFEs that ran once | Re-runnable orchestrator keyed to `content-selected` |
| Lesson region | One component; viewer/notes/reels were Blade `@include` partials | Three nested Livewire components (viewer, notes, reels) fed by `#[Reactive]` props + `$parent.selectContent` |

---

## 8. Prerequisites & gotchas

- **Livewire must be installed.** It is (`livewire/livewire` v4). Both portal and backend layouts carry `@livewireStyles` / `@livewireScripts`.
- **Module components are registered manually.** Livewire auto-discovery only scans `App\Livewire`; module components are registered in the module provider — the page **and** its three children:
  `Livewire::component('course.content-page', …)`, `'course.content-viewer'`, `'course.notes-card'`, `'course.reels-strip'`. A nested `<livewire:course.content-viewer …>` whose alias isn't registered fails with "Unable to find component".
- **Child components must have a single root element.** The notes card and reels strip render nothing when the course has no notes/reels, so each wraps its `@if` in an always-present outer `<div>` — a Livewire component that renders empty (or multi-root) throws.
- **Pass IDs, not Eloquent models, between components.** Children rebuild enrollment/outline from `courseId` (the `ResolvesCourseAccess` trait). Passing the model collections as props would dehydrate/rehydrate them on every request and is easy to misuse.
- **Never write a Blade directive word inside JavaScript.** Blade parses `@push`, `@if`, etc. *anywhere* — even inside `<script>` or a JS comment. A literal `@push` in a comment compiles to broken PHP. Phrase comments to avoid the `@` prefix.
- **Signed-URL longevity for reels.** Because the reels feed is `wire:ignore`d, its signed URLs (10-minute expiry) are minted once at page load, not per lesson. In a very long idle session a reel opened late could 403. If this becomes an issue, refresh those URLs on demand.

---

## 9. Manual test checklist

1. Open a course → open any lesson. The Course Content sidebar lists modules/lessons; the open lesson is highlighted.
2. Click a different lesson in the sidebar — the lesson swaps **without a white-flash reload**; URL, title, breadcrumb and "Viewing" badge update.
3. Navigate across types: **video → PDF (flipbook) → mind-map → notes → audio**. Each viewer must render and be interactive after the swap.
4. Open a **reel** from the reels strip — the full-screen feed still works after navigating between lessons.
5. Press **refresh** on a deep lesson — it reopens the same lesson.
6. Press **Back** — returns to the previous lesson.
7. Locked module / unreleased lesson rows are not clickable.
