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

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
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
        }
    </style>

    @stack('after-styles')

    @livewireStyles

    {{-- ── Content viewer assets (DFlip, mindmap, notes, viewer chrome) ────────
         Loaded unconditionally in the layout so wire:navigate page swaps always
         find the CSS already present. Putting these in @push('after-styles') inside
         the component view means they only arrive on the first hard load and are
         missing after every wire:navigate swap.  --}}
    <link rel="stylesheet" href="{{ asset('dflip/css/dflip.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dflip/css/themify-icons.min.css') }}">
    {{-- Themify's `[class^="ti-"]:before` rule overwrites Tabler icons globally.
         Restore the Tabler font for any element that also carries the `.ti` base
         class, so DFlip's bare `ti-*` controls stay on Themify while Tabler icons
         (sidebar, outline, reels strip, etc.) render correctly. --}}
    <style>
        i.ti::before, [class~="ti"]::before { font-family: "tabler-icons" !important; }
        .ti.ti-arrow-right::before          { content: "\ea1f" !important; }
        .ti.ti-book::before                 { content: "\ea39" !important; }
        .ti.ti-calendar::before             { content: "\ea53" !important; }
        .ti.ti-chevrons-down::before        { content: "\ea63" !important; }
        .ti.ti-chevrons-up::before          { content: "\ea66" !important; }
        .ti.ti-clipboard::before            { content: "\ea6f" !important; }
        .ti.ti-file::before                 { content: "\eaa4" !important; }
        .ti.ti-files::before                { content: "\edef" !important; }
        .ti.ti-help::before                 { content: "\eabf" !important; }
        .ti.ti-layout-sidebar-right::before { content: "\ead9" !important; }
        .ti.ti-list::before                 { content: "\eb6b" !important; }
        .ti.ti-lock::before                 { content: "\eae2" !important; }
        .ti.ti-search::before               { content: "\eb1c" !important; }
        .ti.ti-user::before                 { content: "\eb4d" !important; }
        .ti.ti-volume::before               { content: "\eb51" !important; }
    </style>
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
        .mindmap-viewer { position:relative; width:100%; height:78vh; background:#14121d; }
        .mindmap-viewer:fullscreen { height:100vh; background:#14121d; }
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
        .markmap-svg text { fill:#f1f0f6; }
        .markmap-svg foreignObject, .markmap-svg .markmap-foreign { color:#f1f0f6; }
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

    {{-- wire:navigate progress bar ─────────────────────────────────────────
         A slim top bar that advances from 0 → 85 % while the next page loads
         and snaps to 100 % + fades out once livewire:navigated fires.
         Pure CSS + vanilla JS — no extra library required.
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

    {{-- wire:navigate progress bar element --}}
    <div id="lms-nav-bar" role="progressbar" aria-hidden="true"></div>
    @php
        $student = Auth::guard('student')->user();
        $menu = \Modules\Student\Support\SidebarMenu::for();
        $avatar = $student && !empty($student->avatar) ? asset($student->avatar) : asset('img/default-avatar.jpg');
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
                        $parent = $route ? \Illuminate\Support\Str::beforeLast($route, '.') : null;
                        $patterns = array_filter([
                            $route,
                            $parent && \Illuminate\Support\Str::substrCount($parent, '.') >= 1 ? $parent . '.*' : null,
                        ]);
                        $active = $route && \Modules\Student\Support\SidebarMenu::isActive(...$patterns);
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

                <label
                    class="hidden sm:flex items-center gap-2 flex-1 max-w-md px-4 py-2 rounded-full
                          bg-slate-50 border border-slate-100 text-slate-400 focus-within:border-brand-100">
                    <i class="ti ti-search"></i>
                    <input type="text" placeholder="{{ __('Search your courses...') }}"
                        class="flex-1 bg-transparent outline-none text-sm text-ink placeholder:text-slate-400">
                </label>

                <div class="flex items-center gap-2 ml-auto">
                    @if (Route::has('student.portal.courses.index'))
                        <a href="{{ route('student.portal.courses.index') }}" title="{{ __('My Courses') }}"
                            class="grid place-items-center w-10 h-10 rounded-xl border border-slate-100 bg-white text-slate-500
                              text-xl hover:text-brand-500 hover:border-brand-100 transition">
                            <i class="ti ti-book"></i>
                        </a>
                    @endif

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

    {{-- Alpine.js drives the sidebar toggle + profile dropdown.
         Livewire bundles its own Alpine, so on Livewire pages we load
         @livewireScripts (below) instead and skip this standalone copy — two
         Alpine instances collide and stop Livewire initialising its components. --}}
    @unless(app()->bound('portal.livewire.active'))
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @endunless
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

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

    {{-- Livewire (with its bundled Alpine) is loaded only on Livewire pages;
         non-Livewire portal pages use the standalone Alpine loaded above. --}}
    @if(app()->bound('portal.livewire.active'))
        @livewireScripts
    @endif

    {{-- ── Content viewer JS libraries ────────────────────────────────────────
         Loaded unconditionally so wire:navigate page swaps always find the
         libraries present (same reason the CSS lives in the layout head).
         These are no-ops on non-content pages — they just sit dormant. --}}
    <script src="{{ asset('assets/plugins/vimeo/player.min.js') }}"></script>
    <script src="{{ asset('dflip/js/libs/jquery.min.js') }}"></script>
    <script src="{{ asset('dflip/js/dflip.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/panzoom/panzoom.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>

    {{-- ── Content-viewer orchestrator ──────────────────────────────────────
         (Re)initialises the per-lesson media viewers (DFlip, markmap, Panzoom,
         Vimeo) and the reels feed. Lives here, not in the content component, so
         a Livewire component renders a single root element and so the orchestrator
         survives wire:navigate body swaps. Dormant on non-content pages. --}}
    <script>
        // ════════════════════════════════════════════════════════════════
        //  Content-viewer orchestrator
        //
        //  Navigation uses wire:navigate — Livewire fetches the next page and
        //  swaps the entire <body>, so this script lives in the layout (the
        //  persistent shell) rather than the component view: it binds its
        //  listeners once and re-mounts viewers on every swap.
        //
        //  livewire:navigate-start  → teardown() cleans up the current viewers
        //  livewire:navigated       → mountViewers() + initReelFeed() on fresh DOM
        //  First paint              → same as navigated, triggered by DOMContentLoaded
        // ════════════════════════════════════════════════════════════════
        (function () {
            // Bind once: under wire:navigate the <body> (and this inline
            // script) is re-evaluated on every page swap. Guard so the
            // document-level listeners + first-paint boot run a single time;
            // the livewire:navigated listener bound here drives every later swap.
            if (window.__lmsViewerOrchestrator) { return; }
            window.__lmsViewerOrchestrator = true;

            // Instances that must be torn down before the next lesson mounts.
            var live = { flip: null, vimeo: [], markmap: null, markmapRO: null, panzoom: null };

            function viewerRoot() { return document.querySelector('.protected-viewer'); }

            // ── Teardown ──────────────────────────────────────────────────
            function teardown() {
                // DFlip flipbook
                if (live.flip && typeof live.flip.dispose === 'function') {
                    try { live.flip.dispose(); } catch (e) {}
                }
                live.flip = null;

                // Vimeo players
                live.vimeo.forEach(function (p) { try { p.destroy(); } catch (e) {} });
                live.vimeo = [];

                // Markmap: disconnect observer, destroy the instance, wipe the SVG
                // so the next initMarkmap starts from a clean element.
                if (live.markmapRO) { try { live.markmapRO.disconnect(); } catch (e) {} live.markmapRO = null; }
                if (live.markmap)   { try { live.markmap.destroy();      } catch (e) {} live.markmap   = null; }
                var oldSvg = document.getElementById('markmapSvg');
                if (oldSvg) { oldSvg.innerHTML = ''; }

                // Panzoom: remove wheel listener, then destroy instance
                if (live.panzoom) {
                    try {
                        if (live.panzoom._wheelHandler && live.panzoom._wheelTarget) {
                            live.panzoom._wheelTarget.removeEventListener('wheel', live.panzoom._wheelHandler);
                        }
                        live.panzoom.destroy();
                    } catch (e) {}
                    live.panzoom = null;
                }
            }

            // ── Main Vimeo player ─────────────────────────────────────────
            function initVimeo(root) {
                if (!window.Vimeo || !Vimeo.Player) { return; }
                root.querySelectorAll('.main-vimeo[data-vimeo-id]').forEach(function (el) {
                    if (el._vimeoInited) { return; }
                    el._vimeoInited = true;
                    live.vimeo.push(new Vimeo.Player(el, {
                        id: parseInt(el.dataset.vimeoId, 10),
                        dnt: false, byline: false, portrait: false, title: false,
                        like: false, watch_later: false, share: false,
                        vimeo_logo: false, chromecast: false,
                    }));
                });
            }

            // ── DFlip flipbook ────────────────────────────────────────────
            function bookHeight() { return Math.round(Math.min(Math.max(window.innerHeight * 0.78, 420), 900)); }

            function initFlip(root) {
                var mount  = root.querySelector('#df_book');
                var dataEl = root.querySelector('.js-pdf-pages');
                var loader = root.querySelector('#df-loader');
                if (!mount || !dataEl) { return; }

                var pages;
                try { pages = JSON.parse(dataEl.textContent); } catch (e) { return; }
                if (!pages || !pages.length) { return; }

                function hideLoader() { if (loader) { loader.classList.add('is-hidden'); } }

                if (!window.jQuery || !jQuery.fn.flipBook) {
                    hideLoader();
                    console.error('[dflip] plugin failed to load');
                    return;
                }

                live.flip = jQuery(mount).flipBook(pages, {
                    height: bookHeight(),
                    webgl: true,
                    pageMode: 1,             // 1 = single page
                    singlePageMode: 0,
                    autoEnableOutline: false,
                    autoEnableThumbnail: false,
                    enableDownload: false,
                    soundEnable: true,
                    backgroundColor: '#1f1d2b',
                    paddingTop: 20, paddingBottom: 20, paddingLeft: 24, paddingRight: 24,
                    onReady: hideLoader,
                });
                mount._flipBook = live.flip;
                setTimeout(hideLoader, 8000); // safety: drop preloader even if onReady never fires
            }

            // ── Interactive mind map (markmap) ────────────────────────────
            function initMarkmap(root) {
                var svg    = root.querySelector('#markmapSvg');
                var dataEl = root.querySelector('#markmapData');
                var viewer = root.querySelector('#markmapViewer');
                if (!svg || !dataEl || !viewer || !window.markmap || !window.markmap.Markmap) { return; }

                var rootData;
                try { rootData = JSON.parse(dataEl.textContent); } catch (e) { return; }
                if (!rootData || typeof rootData !== 'object') { return; }

                // Wipe any stale SVG content left from a previous lesson or
                // a failed teardown — markmap appends into the SVG, so a dirty
                // element produces duplicate trees.
                svg.innerHTML = '';

                function hasBox() {
                    var r = svg.getBoundingClientRect();
                    return r.width > 0 && r.height > 0;
                }
                function ensureCreated() {
                    if (live.markmap) { return true; }
                    if (!hasBox()) { return false; }
                    live.markmap = window.markmap.Markmap.create(svg, {
                        autoFit: true, duration: 250,
                        spacingVertical: 8, spacingHorizontal: 80, paddingX: 16,
                    }, rootData);
                    return true;
                }

                if (window.ResizeObserver) {
                    live.markmapRO = new ResizeObserver(function () {
                        if (ensureCreated() && live.markmap) { live.markmap.fit(); }
                    });
                    live.markmapRO.observe(viewer);
                }
                requestAnimationFrame(ensureCreated);

                viewer.querySelectorAll('[data-mk]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        if (!ensureCreated() || !live.markmap) { return; }
                        var a = btn.dataset.mk;
                        if (a === 'in')  { live.markmap.rescale(1.25); }
                        if (a === 'out') { live.markmap.rescale(0.8); }
                        if (a === 'fit') { live.markmap.fit(); }
                        if (a === 'full') {
                            if (document.fullscreenElement) { document.exitFullscreen(); }
                            else if (viewer.requestFullscreen) { viewer.requestFullscreen(); }
                        }
                    });
                });
            }

            // ── Image mind map (Panzoom) ──────────────────────────────────
            function initPanzoom(root) {
                var viewer = root.querySelector('#mindmapViewer');
                var stage  = root.querySelector('#mindmapViewer .mindmap-stage');
                var img    = root.querySelector('#mindmapImg');
                if (!viewer || !stage || !img || !window.Panzoom) { return; }

                function init() {
                    // Guard: if a Panzoom instance is still alive from a previous
                    // navigation (teardown may not have run yet), destroy it first.
                    if (live.panzoom) { try { live.panzoom.destroy(); } catch (e) {} live.panzoom = null; }

                    var pz = Panzoom(img, { maxScale: 8, minScale: 1, contain: 'outside', cursor: 'grab' });
                    live.panzoom = pz;

                    // Store the bound wheel handler so teardown can remove it.
                    var wheelHandler = pz.zoomWithWheel;
                    stage.addEventListener('wheel', wheelHandler);
                    // Attach to the pz instance for teardown access.
                    pz._wheelHandler = wheelHandler;
                    pz._wheelTarget  = stage;

                    viewer.querySelectorAll('[data-mm]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var a = btn.dataset.mm;
                            if (a === 'in')    { pz.zoomIn(); }
                            if (a === 'out')   { pz.zoomOut(); }
                            if (a === 'reset') { pz.reset(); }
                            if (a === 'full') {
                                if (document.fullscreenElement) { document.exitFullscreen(); }
                                else if (viewer.requestFullscreen) { viewer.requestFullscreen(); }
                            }
                        });
                    });
                }
                if (img.complete && img.naturalWidth) { init(); }
                else { img.addEventListener('load', init, { once: true }); }
            }

            // ── (Re)mount whichever viewer the current lesson rendered ────
            function mountViewers() {
                var root = viewerRoot();
                if (!root) { return; }
                initVimeo(root);
                initFlip(root);
                initMarkmap(root);
                initPanzoom(root);
            }

            function refresh() { teardown(); mountViewers(); }

            // ── Document-level handlers bound ONCE ────────────────────────            // Casual screenshot / save guards.
            document.addEventListener('keydown', function (e) {
                var k = (e.key || '').toLowerCase();
                if ((e.ctrlKey || e.metaKey) && ['s', 'u', 'p'].includes(k)) { e.preventDefault(); }
                if (k === 'printscreen') { e.preventDefault(); }
            });

            // Re-fit a live flipbook / mind map on viewport changes.
            var resizeTimer = null;
            window.addEventListener('resize', function () {
                if (live.flip && typeof live.flip.resize === 'function') {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(function () { live.flip.resize(); }, 200);
                }
                if (live.markmap) { live.markmap.fit(); }
            });
            document.addEventListener('fullscreenchange', function () {
                if (live.flip && typeof live.flip.resize === 'function') { setTimeout(function () { live.flip.resize(); }, 60); }
                if (live.markmap) { setTimeout(function () { live.markmap.fit(); }, 60); }
            });
            window.addEventListener('pagehide', teardown);

            // ── Instagram-style reel feed ─────────────────────────────────
            // Called on first paint AND after every wire:navigate swap, because
            // the full <body> is replaced and the feed DOM is brand-new each time.
            function initReelFeed() {
                var feed = document.getElementById('reelFeed');
                if (!feed) { return; }
                var scroller = document.getElementById('reelScroller');
                if (!scroller) { return; }
                var slides = Array.prototype.slice.call(scroller.querySelectorAll('.reel-slide'));
                if (!slides.length) { return; }

                function activate(slide) {
                    if (slide.classList.contains('is-active')) { return; }
                    slides.forEach(function (s) { if (s !== slide) { deactivate(s); } });
                    slide.classList.add('is-active');
                    var stage = slide.querySelector('.reel-slide__stage');

                    if (slide.dataset.reelMode === 'vimeo') {
                        if (!slide._player && window.Vimeo && Vimeo.Player) {
                            slide._player = new Vimeo.Player(stage, {
                                id: parseInt(slide.dataset.reelId, 10),
                                loop: true, dnt: true, byline: false, portrait: false, title: false,
                                like: false, watch_later: false, share: false,
                                vimeo_logo: false, chromecast: false,
                            });
                        }
                        var player = slide._player;
                        if (player) {
                            player.ready()
                                .then(function () { return player.setCurrentTime(0).catch(function () {}); })
                                .then(function () { return player.play(); })
                                .catch(function () {
                                    player.setMuted(true).then(function () { return player.play(); }).catch(function () {});
                                });
                        }
                    } else {
                        stage.innerHTML = '<video src="' + slide.dataset.reelSrc + '" loop playsinline controls '
                            + 'controlslist="nodownload noremoteplayback" disablepictureinpicture></video>';
                        var v = stage.querySelector('video');
                        var p = v && v.play();
                        if (p && p.catch) { p.catch(function () {}); }
                    }
                }

                function deactivate(slide) {
                    if (!slide.classList.contains('is-active')) { return; }
                    slide.classList.remove('is-active');
                    if (slide._player) { slide._player.pause().catch(function () {}); return; }
                    var stage = slide.querySelector('.reel-slide__stage');
                    if (stage) { stage.innerHTML = ''; }
                }

                var io = new IntersectionObserver(function (entries) {
                    if (!feed.classList.contains('is-open')) { return; }
                    entries.forEach(function (en) {
                        if (en.isIntersecting && en.intersectionRatio >= 0.6) { activate(en.target); }
                    });
                }, { root: scroller, threshold: [0, 0.6, 1] });
                slides.forEach(function (s) { io.observe(s); });

                function open(index) {
                    feed.classList.add('is-open');
                    feed.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                    var target = slides[index] || slides[0];
                    requestAnimationFrame(function () { target.scrollIntoView(); activate(target); });
                }
                function close() {
                    slides.forEach(deactivate);
                    feed.classList.remove('is-open');
                    feed.setAttribute('aria-hidden', 'true');
                    document.body.style.overflow = '';
                }
                function step(dir) {
                    var active = scroller.querySelector('.reel-slide.is-active');
                    var next   = slides[slides.indexOf(active) + dir];
                    if (next) { next.scrollIntoView({ behavior: 'smooth' }); }
                }

                // Delegated handlers — scoped to this feed instance so they don't
                // accumulate across navigations. Use the feed element as the root
                // for click delegation; keydown stays on document (only one at a time).
                feed.addEventListener('click', function (e) {
                    if (e.target.closest('[data-reel-close]')) { close(); return; }
                    if (e.target.closest('[data-reel-next]'))  { step(1); return; }
                    if (e.target.closest('[data-reel-prev]'))  { step(-1); return; }
                });
                document.addEventListener('click', function (e) {
                    var tile = e.target.closest('.reel-play');
                    if (tile) { e.preventDefault(); open(parseInt(tile.dataset.reelIndex, 10) || 0); }
                });
                document.addEventListener('keydown', function (e) {
                    if (!feed.classList.contains('is-open')) { return; }
                    if (e.key === 'Escape')         { close(); }
                    else if (e.key === 'ArrowDown') { step(1);  e.preventDefault(); }
                    else if (e.key === 'ArrowUp')   { step(-1); e.preventDefault(); }
                });
            }

            // ── Course outline sidebar: keep the active lesson in view ─────
            // The sidebar (.lms-content-nav) is its own scroll container
            // (sticky + overflow-y:auto), so a wire:navigate swap re-renders
            // it scrolled back to the top even though the newly active lesson
            // may be further down the list.
            function scrollOutlineToActive() {
                var nav = document.querySelector('.lms-content-nav');
                var active = nav && nav.querySelector('.lms-nav-lesson.is-active');
                if (active) { active.scrollIntoView({ block: 'nearest' }); }
            }

            // ── Lifecycle wiring ──────────────────────────────────────────
            // wire:navigate swaps the full <body> on every lesson click.
            // Teardown before the swap so no viewer keeps running in the background.
            // After the swap: remount viewers and rebind the reel feed to fresh DOM.
            document.addEventListener('livewire:navigate-start', teardown);
            document.addEventListener('livewire:navigated', function () {
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        mountViewers();
                        initReelFeed();
                        scrollOutlineToActive();
                    });
                });
            });

            // First paint (hard load, not a wire:navigate swap).
            function boot() { mountViewers(); initReelFeed(); scrollOutlineToActive(); }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', boot);
            } else {
                boot();
            }
        })();
    </script>

    {{-- wire:navigate progress bar driver ───────────────────────────────────
         Listens to Livewire's navigate lifecycle events. Runs after
         @livewireScripts so the Livewire object is available. --}}
    <script>
        (function () {
            var bar   = document.getElementById('lms-nav-bar');
            var timer = null;

            function start() {
                if (!bar) { return; }
                clearTimeout(timer);
                bar.classList.remove('is-done');
                bar.style.width = '0%';
                // Small tick to let the browser paint width:0 before animating.
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        bar.classList.add('is-loading');
                        bar.style.width = '85%';
                    });
                });
            }

            function finish() {
                if (!bar) { return; }
                clearTimeout(timer);
                bar.classList.remove('is-loading');
                bar.classList.add('is-done');
                // Reset after the fade-out completes so the next start is clean.
                timer = setTimeout(function () {
                    bar.classList.remove('is-done');
                    bar.style.width = '0%';
                }, 600);
            }

            // Hook into Livewire navigate events (only fire when Livewire is active).
            document.addEventListener('livewire:navigate-start', start);
            document.addEventListener('livewire:navigated',      finish);
        })();
    </script>

    {{-- Global loading bar for any Livewire request (actions, wire:model, navigate). --}}
    @include('partials.livewire-loader')

</body>
</html>
