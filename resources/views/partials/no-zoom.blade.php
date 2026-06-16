{{-- Disable page zoom site-wide. Note: a browser's own menu zoom can't be
     fully blocked from JS; this covers pinch-zoom, Ctrl+mouse-wheel, and the
     Ctrl +/-/0 keyboard shortcuts. --}}
<style>
    html { touch-action: pan-x pan-y; }
</style>
<script>
    (function () {
        // Block Ctrl/Cmd + mouse-wheel zoom.
        window.addEventListener('wheel', function (e) {
            if (e.ctrlKey || e.metaKey) { e.preventDefault(); }
        }, { passive: false });

        // Block Ctrl/Cmd + (+ / - / 0 / =) keyboard zoom.
        window.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && ['+', '-', '=', '0'].includes(e.key)) {
                e.preventDefault();
            }
        });

        // Block multi-touch pinch-zoom gestures (Safari).
        document.addEventListener('gesturestart', function (e) { e.preventDefault(); });
    })();
</script>
