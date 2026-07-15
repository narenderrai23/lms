{{-- Shared layout for the standalone Tailwind student OTP auth screens
     (otp-request, otp-verify). Provides the split-screen shell: a left brand
     panel with the 3D-animated logo, and a right form panel. Children fill:

       @section('title')        — page <title>
       @section('head')         — extra <head> markup (page-specific <style>)
       @section('panel-class')  — extra classes on the left <aside>
                                  (defaults to the brand gradient)
       @section('brand')        — left-panel copy under the logo
       @section('right-top')    — optional content above the right-panel form
       @section('content')      — right-panel form area (inside the centered card)
       @section('scripts')      — page-specific scripts before </body>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('student::auth.partials.tailwind-head', ['title' => $__env->yieldContent('title', config('app.name'))])
    @yield('head')
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">

    <div class="flex min-h-screen">

        {{-- ── Left brand panel (desktop only) ── --}}
        <aside class="relative hidden w-1/2 overflow-hidden lg:flex lg:flex-col lg:items-center lg:justify-center @yield('panel-class', 'bg-gradient-to-br from-brand-dark to-brand')">
            {{-- soft decorative blobs --}}
            <div class="pointer-events-none absolute -left-24 -top-24 z-[1] h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-16 z-[1] h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>

            <div class="relative z-10 max-w-md px-10 text-center text-white">
                {{-- transparent PNG logo rendered on a floating, tilting 3D plane --}}
                <div class="mx-auto mb-6 inline-block rounded-2xl">
                    <canvas id="otp-logo-three" class="block"></canvas>
                    <noscript>
                        <img src="{{ asset('img/logo-with-text-dark.png') }}" alt="{{ config('app.name') }}" class="w-auto">
                    </noscript>
                </div>
                @yield('brand')
            </div>
        </aside>

        {{-- ── Right form panel ── --}}
        <main class="flex w-full flex-col px-5 py-8 sm:px-10 lg:w-1/2">

            {{-- Compact brand header for mobile / tablet — the left brand panel
                 (with the logo) is lg+ only, so small screens would otherwise show
                 an unbranded form. --}}
            <div class="mb-8 flex justify-center lg:hidden">
                <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ config('app.name') }}"
                    class="h-10 w-auto max-w-[280px] object-contain sm:h-12">
            </div>

            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                @yield('content')
            </div>

            {{-- footer --}}
            <div class="mt-10 text-center text-sm text-slate-400">
                &copy; {{ date('Y') }} {{ config('app.name') }}
            </div>
        </main>
    </div>

    {{-- ── Three.js 3D animation of the brand logo (left panel) ── --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script>
        (function () {
            const canvas = document.getElementById('otp-logo-three');
            if (!canvas || typeof THREE === 'undefined') return;

            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const scene    = new THREE.Scene();
            const camera   = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
            camera.position.z = 8;

            const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

            // ── logo as a textured, transparent plane ──
            const loader = new THREE.TextureLoader();
            const logo   = new THREE.Group();
            scene.add(logo);

            loader.load("{{ asset('img/logo-with-text-dark.png') }}", function (texture) {
                texture.minFilter = THREE.LinearFilter;
                if (renderer.capabilities.getMaxAnisotropy) {
                    texture.anisotropy = renderer.capabilities.getMaxAnisotropy();
                }

                const img    = texture.image;
                const aspect = (img && img.width && img.height) ? img.width / img.height : 3;
                const H = 2.4, W = H * aspect;

                const plane = new THREE.Mesh(
                    new THREE.PlaneGeometry(W, H),
                    new THREE.MeshBasicMaterial({ map: texture, transparent: true })
                );
                logo.add(plane);
                resize();
            });

            function resize() {
                const w = canvas.clientWidth, h = canvas.clientHeight;
                if (!w || !h) return;
                renderer.setSize(w, h, false);
                camera.aspect = w / h;
                camera.updateProjectionMatrix();
            }
            resize();
            window.addEventListener('resize', resize);

            // ── mouse parallax tilt (tracks pointer anywhere on the panel) ──
            const panel = canvas.closest('aside') || canvas;
            let mx = 0, my = 0;
            panel.addEventListener('mousemove', function (e) {
                const r = panel.getBoundingClientRect();
                mx = (e.clientX - r.left) / r.width - 0.5;
                my = (e.clientY - r.top) / r.height - 0.5;
            });

            function frame(t) {
                const time = t * 0.001;
                // gentle idle float + 3D sway, plus pointer-driven tilt
                logo.rotation.y = Math.sin(time * 0.8) * 0.35 + mx * 0.6;
                logo.rotation.x = Math.sin(time * 0.6) * 0.10 - my * 0.4;
                logo.position.y = Math.sin(time * 1.2) * 0.12;
                renderer.render(scene, camera);
                if (!reduce) requestAnimationFrame(frame);
            }
            requestAnimationFrame(frame);
        })();
    </script>

    @yield('scripts')
</body>
</html>
