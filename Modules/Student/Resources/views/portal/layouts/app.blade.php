{{--
    Student LMS portal layout — Tailwind CSS 4 edition.

    A dedicated modern shell for the student guard, separate from the admin
    backend layout. The header (topbar) and sidebar are built with Tailwind
    utilities via the Tailwind 4 Play CDN + an @theme brand palette.

    The legacy public/assets/css/lms-portal.css is still loaded so the course
    portal pages (index/show/module/content), which extend this layout but were
    not converted, keep rendering correctly.

    Navigation: Modules\Student\Support\SidebarMenu::for().
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->currentLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.no-zoom')
    <title>@yield('title', 'Learning') | {{ config('app.name') }}</title>

    {{-- Hide Alpine x-cloak elements (notification/profile dropdowns, mobile
         sidebar) from the very first paint — must be in <head> so it applies
         before the markup renders, otherwise the dropdowns flash open on reload
         until deferred Alpine boots. --}}
    <style>
        [x-cloak] { display: none !important; }
    </style>

    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tabler Icons — local copy (same as the backend), no external CDN dependency --}}
    <link rel="stylesheet" href="{{ asset('assets/css/tabler-icons.min.css') }}">

    {{-- Legacy portal CSS — keeps unconverted course pages styled. Versioned so
         CSS changes bust the browser cache instead of serving a stale file. --}}
    <link rel="stylesheet" href="{{ asset('assets/css/lms-portal.css') }}?v={{ @filemtime(public_path('assets/css/lms-portal.css')) ?: '1' }}">

    {{-- Animate.css — motion library for ambient loops + hover-triggered attention
         animations. Used via animate__* classes (continuous) and data-anim-hover
         (on-hover, wired below). Ships its own prefers-reduced-motion guard. --}}
    <link rel="stylesheet" href="{{ asset('assets/css/animate.min.css') }}?v={{ @filemtime(public_path('assets/css/animate.min.css')) ?: '1' }}">

    {{-- AOS — Animate On Scroll: drives load + scroll reveals. The page's
         animate-* classes are converted to AOS data-attributes at runtime
         (see the bridge script before </body>); hover stays on Tailwind utils. --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
    <style>
        /* Reveal elements start hidden until AOS reveals them — motion users only. */
        @media (prefers-reduced-motion: no-preference) {
            .animate-fade-up, .animate-scale-in, .animate-fade-in {
                opacity: 0 !important;
                animation: none !important;
            }
        }
    </style>
    <noscript><style>.animate-fade-up,.animate-scale-in,.animate-fade-in{opacity:1!important;}</style></noscript>

    {{-- Tailwind CSS CDN.

         The <script> MUST stay AFTER the stylesheet below. The browser build
         attaches a MutationObserver (characterData + childList) to every
         style[type="text/tailwindcss"] and rebuilds on each mutation. The HTML
         parser appends this block's text in network-sized chunks, so a script
         placed ABOVE it starts observing while the CSS is still arriving,
         compiles a half-delivered stylesheet, and throws:

             CssSyntaxError: Missing closing } at <last rule in this block>

         A classic (non-defer) script only executes once everything before it is
         fully parsed, so putting it here guarantees the block is complete on the
         first read. Do not add defer/async and do not move it up. --}}
    <style type="text/tailwindcss">
        @theme {
            /* Brand palette derived from primary #362F75 / secondary #E75524 */
            --color-primary: #362F75;
            --color-secondary: #E75524;
            --color-text: #362F75;
            --color-accent: #E75524;

            --color-brand-50: #ecebf3;
            --color-brand-100: #d7d5e8;
            --color-brand-500: #362F75;
            --color-brand-600: #2e2864;
            --color-brand-700: #251f52;
            --color-ink: #362F75;
            --color-ink-soft: #6b7280;
            --font-sans: "Inter", "Segoe UI", system-ui, sans-serif;

            /* ── Animations (use as animate-fade-up, animate-scale-in, …) ── */
            --animate-fade-up: fade-up .6s cubic-bezier(.21,.6,.35,1) both;
            --animate-fade-in: fade-in .7s ease-out both;
            --animate-scale-in: scale-in .55s cubic-bezier(.21,.6,.35,1) both;
            --animate-float: float 7s ease-in-out infinite;
            --animate-grow-x: grow-x 1.1s cubic-bezier(.25,.8,.3,1) both;
            --animate-ring: ring-fill 1.2s cubic-bezier(.25,.8,.3,1) both;
            /* Outline row fill while its lesson loads: the water level rises to
               90% and holds — a fetch reports no progress, so it must never imply
               "finished"; the row flipping to active is what ends it — while the
               surface keeps flowing so the wait still reads as alive.
               Width, not scaleX: scaling would squash the flowing gradient with it. */
            --animate-nav-fill: nav-fill 1.4s cubic-bezier(.1,.6,.3,1) forwards,
                                water-flow 1.1s linear infinite;

            @keyframes fade-up {
                from { opacity: 0; transform: translateY(18px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            @keyframes fade-in {
                from { opacity: 0; }
                to   { opacity: 1; }
            }
            @keyframes scale-in {
                from { opacity: 0; transform: scale(.94); }
                to   { opacity: 1; transform: scale(1); }
            }
            @keyframes float {
                0%, 100% { transform: translateY(0); }
                50%      { transform: translateY(-14px); }
            }
            @keyframes grow-x {
                from { transform: scaleX(0); }
                to   { transform: scaleX(1); }
            }
            @keyframes nav-fill {
                from { width: 0%; }
                to   { width: 90%; }
            }
            /* Shift the tile by exactly its own width so the loop is seamless. */
            @keyframes water-flow {
                from { background-position-x: 0; }
                to   { background-position-x: 180px; }
            }
            @keyframes ring-fill {
                from { stroke-dashoffset: var(--ring-c, 125.66); }
            }
        }

        @layer utilities {
            .bg-brand-grad {
                background-image: linear-gradient(135deg, #362F75 0%, #4a3f9e 55%, #E75524 120%);
            }

            .text-brand-grad {
                background-image: linear-gradient(135deg, #362F75, #E75524);
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
            }

            /* Flowing-water surface for the outline's loading row.
               The stops are symmetric (faint → crest → faint) and the angle is a
               flat 90deg, so each 180px tile ends where the next begins — that is
               what lets `water-flow` shift it one whole tile and loop without a seam. */
            .bg-water-flow {
                background-image: linear-gradient(90deg,
                    rgba(54, 47, 117, .06) 0%,
                    rgba(54, 47, 117, .20) 28%,
                    rgba(231, 85, 36, .30) 50%,
                    rgba(54, 47, 117, .20) 72%,
                    rgba(54, 47, 117, .06) 100%);
                background-size: 180px 100%;
                background-repeat: repeat-x;
            }
        }

        /* Respect users who prefer reduced motion — show the final state, no motion. */
        @media (prefers-reduced-motion: reduce) {
            .animate-fade-up, .animate-fade-in, .animate-scale-in,
            .animate-grow-x, .animate-ring, .animate-float {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
                stroke-dashoffset: revert !important;
            }

            /* The loading fill can't just be switched off: `animation: none` would
               leave it at width 0 and the row would show no loading state at all.
               Hold it at its resting level instead — still legible, no motion. */
            .animate-nav-fill {
                animation: none !important;
                width: 90% !important;
            }
        }
    </style>
    {{-- Loaded here, after the block above — see the note on that <style>. --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    @stack('after-styles')

    {{-- ── Content viewer assets (DFlip, mindmap, notes, viewer chrome) ────────
         Loaded unconditionally in the layout so the CSS is already present when
         the Vue content page mounts a viewer. Pushing these from the component
         view instead would leave them missing for any lesson opened after the
         first, since Vue swaps lessons without a page load. --}}
    <link rel="stylesheet" href="{{ asset('dflip/css/dflip.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dflip/css/themify-icons.min.css') }}">
    {{-- Themify claims the same `.ti-*` class names as Tabler and loads above, so
         it wins the cascade and Tabler glyphs render blank. This restores Tabler's
         codepoint for every colliding name via compound `.ti.ti-x` selectors, which
         match only elements carrying the `ti` base class — DFlip's bare `ti-*`
         controls have no `ti`, so they keep Themify. Generated; regenerate with
         `node bin/gen-icon-overrides.cjs` after upgrading either icon font. --}}
    <link rel="stylesheet" href="{{ asset('assets/css/tabler-over-themify.css') }}?v={{ @filemtime(public_path('assets/css/tabler-over-themify.css')) ?: '1' }}">
    <style>
        /* ── DFlip controls — dark portal theme ──────────────────────────── */
        .dflip-wrap .df-ui-controls {
            background-color:rgba(31,29,43,.94); box-shadow:0 8px 24px rgba(0,0,0,.45);
            border:1px solid rgba(231,85,36,.28); border-radius:10px; overflow:hidden;
            -webkit-backdrop-filter:blur(6px); backdrop-filter:blur(6px);
        }
        .dflip-wrap .df-ui-controls .df-ui-btn,
        .dflip-wrap .df-ui-controls .df-ui-wrapper { background-color:transparent; color:#cfcadf; box-shadow:none; }
        .dflip-wrap .df-ui-controls .df-ui-btn:hover { color:#fff; background-color:rgba(231,85,36,.9); }
        .dflip-wrap .df-ui-controls .df-ui-btn.df-active { color:#fff; background-color:#E75524; }
        .dflip-wrap .df-ui-btn.disabled,
        .dflip-wrap .df-ui-btn.disabled:hover { color:rgba(207,202,223,.35); background-color:transparent; }
        .dflip-wrap .df-ui-page { background-color:rgba(255,255,255,.06); }
        .dflip-wrap .df-ui-page label { color:#cfcadf; }
        .dflip-wrap .df-ui-page input { color:#fff; border-color:rgba(255,255,255,.25); }
        .dflip-wrap .df-container > .df-ui-next,
        .dflip-wrap .df-container > .df-ui-prev { color:#fff; }
        .dflip-wrap .df-container.df-floating > .df-ui-next,
        .dflip-wrap .df-container.df-floating > .df-ui-prev { background-color:rgba(31,29,43,.6); }
        .dflip-wrap .more-container,
        .dflip-wrap .search-container { background-color:#1f1d2b; box-shadow:0 8px 24px rgba(0,0,0,.5); }
        .dflip-wrap .more-container:before { border-top-color:#1f1d2b; }
        .dflip-wrap .df-controls-top .more-container:before { border-bottom-color:#1f1d2b; }
        .dflip-wrap .more-container .df-ui-btn { color:#cfcadf; border-top-color:rgba(255,255,255,.08); }
        .dflip-wrap .more-container .df-ui-btn:hover { color:#fff; background-color:rgba(231,85,36,.9); }
        .dflip-wrap .df-share-box { background-color:#1f1d2b; }
        .dflip-wrap .df-share-box span.df-share-title { color:#cfcadf; }
        .dflip-wrap .df-share-url { background-color:rgba(255,255,255,.06); color:#fff; border:1px solid rgba(255,255,255,.15); }
        .dflip-wrap .df-share-button { color:#cfcadf; }
        .dflip-wrap .df-share-button:hover { color:#E75524; }

        /* ── Mind-map viewers ─────────────────────────────────────────────── */
        .mindmap-viewer { position:relative; width:100%; height:78vh; background:#ffffff; border:1px solid #eceef5; border-radius:12px; overflow:hidden; }
        .mindmap-viewer:fullscreen { height:100vh; background:#ffffff; border:0; border-radius:0; }
        .mindmap-stage { width:100%; height:100%; overflow:hidden; cursor:grab; touch-action:none; display:flex; align-items:flex-start; justify-content:center; }
        .mindmap-stage:active { cursor:grabbing; }
        .mindmap-img { max-width:100%; height:auto; display:block; transform-origin:0 0; user-select:none; -webkit-user-drag:none; }
        .mindmap-controls { position:absolute; top:12px; right:12px; z-index:5; display:flex; gap:6px; }
        .mindmap-btn {
            width:38px; height:38px; border:0; border-radius:8px;
            background:rgba(31,29,43,.85); color:#cfcadf; cursor:pointer;
            display:inline-flex; align-items:center; justify-content:center;
            font-size:18px; line-height:1; backdrop-filter:blur(4px);
            transition:background .15s, color .15s;
        }
        .mindmap-btn:hover { background:rgba(231,85,36,.9); color:#fff; }
        .markmap-svg { width:100%; height:100%; display:block; }
        .markmap-svg text { fill:#2c2b3f; }
        .markmap-svg foreignObject, .markmap-svg .markmap-foreign { color:#2c2b3f; }
        .markmap-svg a { color:#E75524; }

        /* ── Course FAQ card (light theme, brand #362F75 / #E75524) ───────── */
        .lms-faqs-card { margin-top:16px; padding:22px 24px; }
        .lms-faqs-head { display:flex; align-items:center; gap:8px; font-weight:700; font-size:18px; color:#362F75; margin-bottom:14px; }
        .lms-faqs-head i { font-size:22px; color:#E75524; }
        .lms-faqs-list { display:flex; flex-direction:column; gap:10px; }

        .lms-faq { border:1px solid #eceef5; border-radius:12px; background:#fff; overflow:hidden; transition:border-color .15s, box-shadow .15s; }
        .lms-faq[open] { border-color:#e2ddf6; box-shadow:0 8px 20px -14px rgba(54,47,117,.45); }
        .lms-faq.is-current { border-color:#E75524; }
        .lms-faq__q { list-style:none; cursor:pointer; display:flex; align-items:center; gap:10px; padding:13px 15px; font-weight:600; font-size:14.5px; color:#2c2b3f; }
        .lms-faq__q::-webkit-details-marker { display:none; }
        .lms-faq__q .faq-ic { color:#E75524; font-size:18px; flex-shrink:0; }
        .lms-faq__qtext { min-width:0; }
        .lms-faq__q .chev { margin-left:auto; color:#9aa1b1; transition:transform .2s; flex-shrink:0; }
        .lms-faq[open] .lms-faq__q .chev { transform:rotate(180deg); }
        .lms-faq__badge { flex-shrink:0; font-size:.7rem; font-weight:600; color:#fff; background:#E75524; border-radius:999px; padding:2px 9px; }
        .lms-faq__a { padding:2px 16px 15px 43px; font-size:.92rem; line-height:1.65; color:#5c5c6e; word-break:break-word; }
        .lms-faq__a a { color:#E75524; text-decoration:none; }
        .lms-faq__a a:hover { text-decoration:underline; }
        .lms-faq__open { display:inline-flex; align-items:center; gap:6px; margin-top:6px; font-size:.82rem; font-weight:600; color:#E75524; text-decoration:none; }
        .lms-faq__open:hover { text-decoration:underline; }

        /* ── FAQ typed answer + image (full-lesson viewer) ────────────────── */
        .faq-doc { padding:24px 26px; color:#2c2b3f; font-size:1rem; line-height:1.75; max-height:75vh; overflow:auto; white-space:normal; word-break:break-word; }
        .faq-doc a { color:#E75524; text-decoration:none; }
        .faq-doc a:hover { text-decoration:underline; }
        .faq-image { display:flex; justify-content:center; background:#f4f5fb; padding:12px; }
        .faq-image img { max-width:100%; height:auto; display:block; user-select:none; -webkit-user-drag:none; }
    </style>

    {{-- Navigation progress bar ─────────────────────────────────────────────
         A slim top bar that advances from 0 → 85 % while the next lesson loads
         and snaps to 100 % + fades out when it arrives. Driven by the Vue
         content page (resources/js/portal/content/ContentPage.vue), which
         toggles .is-loading / .is-done from its `loading` state — so the bar
         only animates on the content page, the one place the portal navigates
         client-side. Pure CSS, no library.
         Brand colours: primary #362F75 → secondary #E75524 gradient. --}}
    <style>
        #lms-nav-bar {
            position: fixed;
            top: 0; left: 0;
            width: 0%;
            height: 3px;
            z-index: 9999;
            background: linear-gradient(90deg, #362F75 0%, #E75524 100%);
            border-radius: 0 2px 2px 0;
            transition: width .25s ease, opacity .3s ease .1s;
            opacity: 0;
            pointer-events: none;
        }
        #lms-nav-bar.is-loading {
            opacity: 1;
            transition: width .6s cubic-bezier(.1,.6,.3,1), opacity .1s;
        }
        #lms-nav-bar.is-done {
            width: 100% !important;
            opacity: 0;
            transition: width .15s ease, opacity .35s ease .05s;
        }
        @media (prefers-reduced-motion: reduce) {
            #lms-nav-bar { display: none !important; }
        }
    </style>
</head>

<body class="font-sans bg-[#f4f5fb] text-ink antialiased">

    {{-- Navigation progress bar element (driven by ContentPage.vue) --}}
    <div id="lms-nav-bar" role="progressbar" aria-hidden="true"></div>
    @php
        $student = Auth::guard('student')->user();
        $menu = \Modules\Student\Support\SidebarMenu::for();
        $avatar = $student && !empty($student->avatar) ? asset($student->avatar) : asset('img/default-avatar.jpg');
        $notifications = $student ? \Modules\Student\Support\StudentNotifications::for($student) : [];
    @endphp

    <div x-data="{ sidebarOpen: false, breadcrumbOpen: false }" class="min-h-screen lg:flex" x-cloak>

        {{-- ───────────────────────── Sidebar ───────────────────────── --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 w-[264px] flex flex-col bg-white border-r border-slate-100
               transform transition-transform duration-300 ease-in-out
               lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            {{-- Brand --}}
            <a href="{{ route('student.dashboard') }}" class="flex items-center gap-3 px-6 py-5">
                <span class="leading-tight">
                     <img src="{{ asset('img/logo-with-text-dark.png') }}" alt="{{ app_name() }}">
                </span>
            </a>

            {{-- Nav --}}
            <nav class="flex-1 overflow-y-auto px-3 pb-4">
                <p class="px-3 pt-4 pb-2 text-[11px] font-semibold tracking-widest uppercase text-slate-400">
                    {{ __('Menu') }}</p>
                @foreach ($menu as $item)
                    @php
                        $route = $item['route'] ?? null;
                        // Precise active-state via the base SidebarMenu::activePatterns
                        // (item's own route + optional index→show/edit, or an explicit
                        // 'active' pattern). Replaces a broad "student.portal.*" wildcard
                        // that lit up every portal page's item at once.
                        $active = \Modules\Student\Support\SidebarMenu::isActive(
                            ...\Modules\Student\Support\SidebarMenu::activePatterns($item)
                        );
                    @endphp
                    @if ($route)
                        <a href="{{ route($route) }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 mb-1 rounded-xl text-sm font-medium transition',
                            'bg-brand-grad text-white shadow-lg shadow-brand-500/25' => $active,
                            'text-slate-500 hover:bg-slate-50 hover:text-ink' => !$active,
                        ])>
                            <i
                                class="{{ \Modules\Student\Support\SidebarMenu::icon($item['icon'] ?? null) }} text-xl w-6 text-center"></i>
                            <span>{{ __($item['title']) }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

            {{-- User card --}}
            <div class="m-3 mt-auto flex items-center gap-3 p-3 rounded-xl bg-gradient-to-br from-brand-50 to-secondary/10">
                <img src="{{ $avatar }}" alt="{{ $student?->name }}"
                    class="w-10 h-10 rounded-full object-cover">
                <div class="min-w-0">
                    <p class="text-sm font-semibold truncate">{{ $student?->name }}</p>
                    <p class="text-xs text-slate-500">{{ __('Student') }}</p>
                </div>
            </div>
        </aside>

        {{-- Mobile backdrop --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

        {{-- ───────────────────────── Main ───────────────────────── --}}
        <div class="flex-1 min-w-0 lg:ml-[264px] flex flex-col">

        {{-- Header / topbar --}}
            <header
                class="sticky top-0 z-20 flex items-center gap-4 px-4 sm:px-6 py-3
                       bg-white/75 backdrop-blur-md border-b border-slate-100">
                <button type="button" @click="sidebarOpen = true"
                    class="grid place-items-center w-10 h-10 rounded-xl bg-slate-50 text-ink text-xl lg:hidden">
                    <i class="ti ti-menu-2"></i>
                </button>

                @if (Route::has('student.portal.search'))
                    <form action="{{ route('student.portal.search') }}" method="GET"
                        class="hidden sm:flex items-center gap-2 flex-1 max-w-md px-4 py-2 rounded-full
                              bg-slate-50 border border-slate-100 text-slate-400 focus-within:border-brand-100">
                        <i class="ti ti-search"></i>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Search your courses...') }}"
                            class="flex-1 bg-transparent outline-none text-sm text-ink placeholder:text-slate-400">
                    </form>
                @endif

                <div class="flex items-center gap-2 ml-auto">
                    @if (Route::has('student.portal.courses.index'))
                        <a href="{{ route('student.portal.courses.index') }}" title="{{ __('My Courses') }}"
                            class="grid place-items-center w-10 h-10 rounded-xl border border-slate-100 bg-white text-slate-500
                              text-xl hover:text-brand-500 hover:border-brand-100 transition">
                            <i class="ti ti-book"></i>
                        </a>
                    @endif

                    {{-- Notifications bell (derived: expiries + certificates) --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" type="button"
                            class="relative grid place-items-center w-10 h-10 rounded-xl border border-slate-100 bg-white text-slate-500 text-xl hover:text-brand-500 hover:border-brand-100 transition"
                            title="{{ __('Notifications') }}">
                            <i class="ti ti-bell"></i>
                            @if (count($notifications))
                                <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 grid place-items-center rounded-full bg-secondary text-white text-[10px] font-bold leading-none">{{ count($notifications) }}</span>
                            @endif
                        </button>
                        <div x-show="open" x-transition x-cloak
                            class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-2xl bg-white shadow-xl border border-slate-100 overflow-hidden z-30">
                            <div class="px-4 py-3 border-b border-slate-100 font-semibold text-sm">{{ __('Notifications') }}</div>
                            @forelse ($notifications as $n)
                                @php
                                    $tone = [
                                        'rose'    => 'bg-rose-50 text-rose-600',
                                        'amber'   => 'bg-amber-50 text-amber-600',
                                        'emerald' => 'bg-emerald-50 text-emerald-600',
                                    ][$n['tone']] ?? 'bg-brand-50 text-brand-600';
                                @endphp
                                <a href="{{ $n['url'] }}" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 border-b border-slate-50 last:border-0">
                                    <span class="grid place-items-center w-9 h-9 rounded-xl shrink-0 {{ $tone }}"><i class="{{ $n['icon'] }}"></i></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-ink truncate">{{ $n['title'] }}</span>
                                        <span class="block text-xs text-slate-500">{{ $n['text'] }}</span>
                                    </span>
                                </a>
                            @empty
                                <div class="px-4 py-8 text-center text-slate-400">
                                    <i class="ti ti-bell-off text-2xl"></i>
                                    <p class="text-sm mt-1">{{ __('You are all caught up') }}</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Profile dropdown (Alpine) --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" class="block">
                            <img src="{{ $avatar }}" alt="{{ $student?->name }}"
                                class="w-10 h-10 rounded-xl object-cover ring-2 ring-transparent hover:ring-brand-100 transition">
                        </button>
                        <div x-show="open" x-transition x-cloak
                            class="absolute right-0 mt-2 w-60 rounded-2xl bg-white shadow-xl border border-slate-100 overflow-hidden">
                            <div class="px-4 py-3">
                                <p class="font-semibold truncate">{{ $student?->name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $student?->email }}</p>
                            </div>
                            <div class="border-t border-slate-100"></div>
                            @if (Route::has('student.profile.edit'))
                                <a href="{{ route('student.profile.edit') }}"
                                    class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                                    <i class="ti ti-user-circle text-lg"></i>{{ __('My Profile') }}
                                </a>
                            @endif
                            @if (Route::has('student.devices.index'))
                                <a href="{{ route('student.devices.index') }}"
                                    class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                                    <i class="ti ti-devices text-lg"></i>{{ __('Logged In Devices') }}
                                </a>
                            @endif
                            <a href="{{ route('student.logout') }}"
                                onclick="event.preventDefault(); document.getElementById('lms-logout-form').submit();"
                                class="flex items-center gap-2 px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50">
                                <i class="ti ti-logout text-lg"></i>{{ __('Logout') }}
                            </a>
                            <form id="lms-logout-form" action="{{ route('student.logout') }}" method="POST"
                                class="hidden">@csrf</form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page content --}}
            <main class="flex-1 px-4 sm:px-6 py-6 sm:py-8">
                @include('flash::message')
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Alpine.js drives the sidebar toggle, profile dropdown + notifications
         bell. The portal is Vue/Blade, so the standalone Alpine build always
         loads (there is no Livewire bundle shipping Alpine for us). --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    {{-- The [x-cloak] rule lives in <head> so it applies before first paint. --}}

    {{-- AOS — convert the page's animate-* reveal classes into scroll-triggered
         reveals (on-load for above-the-fold, on-scroll below). Hover effects are
         handled by Tailwind hover: utilities; continuous animations (float, ring,
         progress-bar grow) keep their own CSS. --}}
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        (function () {
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            // animate-* class -> AOS animation name.
            var map = { 'animate-fade-up': 'fade-up', 'animate-scale-in': 'zoom-in', 'animate-fade-in': 'fade' };

            function bridge() {
                Object.keys(map).forEach(function (cls) {
                    document.querySelectorAll('.' + cls).forEach(function (el) {
                        if (!reduce) {
                            el.setAttribute('data-aos', map[cls]);
                            var d = parseFloat(el.style.animationDelay);   // "80ms" -> 80
                            if (d) { el.setAttribute('data-aos-delay', String(Math.round(d / 50) * 50)); }
                            el.style.animationDelay = '';
                        }
                        el.classList.remove(cls);   // hand control to AOS (or just reveal, under reduced motion)
                    });
                });

                if (reduce || typeof AOS === 'undefined') { return; }

                AOS.init({ once: true, duration: 700, easing: 'ease-out-cubic', offset: 40 });

                // After a reveal, release AOS's transform so Tailwind hover lifts work freely.
                document.addEventListener('aos:in', function (e) {
                    var el = e.detail;
                    if (!el) { return; }
                    setTimeout(function () {
                        el.removeAttribute('data-aos');
                        el.removeAttribute('data-aos-delay');
                    }, 800);
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bridge);
            } else {
                bridge();
            }
        })();
    </script>

    {{-- Animate.css hover-motion: any [data-anim-hover="<name>"] plays
         animate__<name> once on hover (e.g. data-anim-hover="pulse"). --}}
    <script>
        (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

            function play(el) {
                var name = el.getAttribute('data-anim-hover');
                if (!name || el.classList.contains('animate__animated')) { return; }
                var cls = 'animate__' + name;
                el.classList.add('animate__animated', cls);
                el.addEventListener('animationend', function done() {
                    el.classList.remove('animate__animated', cls);
                    el.removeEventListener('animationend', done);
                });
            }

            // Delegated mouseenter (via mouseover + relatedTarget guard).
            document.addEventListener('mouseover', function (e) {
                var el = e.target.closest('[data-anim-hover]');
                if (el && !el.contains(e.relatedTarget)) { play(el); }
            });
        })();
    </script>

    @stack('after-scripts')

    {{-- ── Content viewer JS libraries ────────────────────────────────────────
         Loaded unconditionally so every page finds the libraries present (same
         reason the CSS lives in the layout head). No-ops on non-content pages. --}}
    <script src="{{ asset('assets/plugins/vimeo/player.min.js') }}"></script>
    <script src="{{ asset('dflip/js/libs/jquery.min.js') }}"></script>
    <script src="{{ asset('dflip/js/dflip.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/panzoom/panzoom.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>

    {{-- ── Content-viewer orchestrator ──────────────────────────────────────
         (Re)initialises the per-lesson media viewers (DFlip, markmap, Panzoom,
         Vimeo) and the reels feed. Lives in the layout, not the content
         component, so the Vue island can call into it (window.lmsContentViewer)
         on every lesson change. Extracted to a cacheable static file; dormant on
         non-content pages. Versioned so JS changes bust the browser cache
         instead of serving a stale file. --}}
    <script src="{{ asset('assets/js/lms-content-viewer.js') }}?v={{ @filemtime(public_path('assets/js/lms-content-viewer.js')) ?: '1' }}"></script>

</body>
</html>
