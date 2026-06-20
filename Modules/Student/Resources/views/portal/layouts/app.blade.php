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
</head>

<body class="font-sans bg-[#f4f5fb] text-ink antialiased">
    @php
        $student = Auth::guard('student')->user();
        $menu = \Modules\Student\Support\SidebarMenu::for();
        $avatar = $student && !empty($student->avatar) ? asset($student->avatar) : asset('img/default-avatar.jpg');
    @endphp

    <div x-data="{ sidebarOpen: false, headerCollapsed: false }" class="min-h-screen lg:flex" x-cloak>

        {{-- ───────────────────────── Sidebar ───────────────────────── --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 w-[264px] flex flex-col bg-white border-r border-slate-100
               transform transition-transform duration-300 ease-in-out
               lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            {{-- Brand --}}
            <a href="{{ route('student.dashboard') }}" class="flex items-center gap-3 px-6 py-5">
                <span class="leading-tight">
                     <img src="{{ asset('img/logo-with-text-dark.png') }}" alt="{{ app_name() }}" width="100">
                    <span class="block text-[11px] tracking-wide text-slate-400 font-medium">Learning Portal</span>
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

    {{-- Alpine.js drives the sidebar toggle + profile dropdown --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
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
</body>

</html>
