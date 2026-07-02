{{--
    Global Livewire loading bar.

    Shows a thin animated bar at the very top of the viewport whenever one or
    more Livewire network requests are in flight — component actions, wire:model
    updates, lazy loads and wire:navigate page swaps. Included once per layout
    (backend + portal). Safe on non-Livewire pages: the hooks simply never fire.

    A concurrency counter keeps the bar visible until the LAST in-flight request
    finishes, so overlapping requests don't hide it prematurely.
--}}
<div id="lw-loader" aria-hidden="true"></div>

<style>
    #lw-loader {
        position: fixed; top: 0; left: 0; height: 3px; width: 0; z-index: 3000;
        background: linear-gradient(90deg, #4f46e5, #7c3aed, #db2777);
        box-shadow: 0 0 10px rgba(124, 58, 237, .5);
        opacity: 0; pointer-events: none; transition: opacity .3s ease;
    }
    #lw-loader.is-loading { opacity: 1; transition: width 8s cubic-bezier(.1, .7, .1, 1), opacity .15s ease; }
    #lw-loader.is-done    { opacity: 0; transition: width .2s ease, opacity .4s ease .1s; }
</style>

<script>
    (function () {
        var bar = document.getElementById('lw-loader');
        var count = 0, timer = null;

        function show() {
            if (!bar) return;
            clearTimeout(timer);
            bar.classList.remove('is-done');
            bar.style.width = '0%';
            // Double rAF so the browser paints width:0 before the creep animates.
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    bar.classList.add('is-loading');
                    bar.style.width = '85%';
                });
            });
        }

        function hide() {
            if (!bar) return;
            clearTimeout(timer);
            bar.classList.remove('is-loading');
            bar.classList.add('is-done');
            bar.style.width = '100%';
            timer = setTimeout(function () {
                bar.classList.remove('is-done');
                bar.style.width = '0%';
            }, 400);
        }

        // Reference-count in-flight requests so the bar spans the whole burst.
        function inc() { if (count++ === 0) show(); }
        function dec() { if (count > 0 && --count === 0) hide(); }

        function hookRequests() {
            if (!window.Livewire || typeof window.Livewire.hook !== 'function') return false;
            window.Livewire.hook('request', function (ctx) {
                inc();
                // Exactly one decrement per request, whether it responds or errors.
                var done = false;
                var finish = function () { if (!done) { done = true; dec(); } };
                if (ctx && typeof ctx.respond === 'function') ctx.respond(finish);
                if (ctx && typeof ctx.fail === 'function') ctx.fail(finish);
                if (!ctx || (!ctx.respond && !ctx.fail)) finish();
            });
            return true;
        }

        // wire:navigate page swaps (v4 lifecycle events).
        document.addEventListener('livewire:navigate', show);
        document.addEventListener('livewire:navigated', hide);

        // Register the request hook whether Livewire is already booted or not.
        if (!hookRequests()) {
            document.addEventListener('livewire:init', hookRequests);
        }
    })();
</script>
