/**
 * wire:navigate progress-bar driver for the student LMS portal.
 *
 * Extracted from Modules/Student/Resources/views/portal/layouts/app.blade.php.
 * Drives the slim #lms-nav-bar top bar: advances from 0 → 85 % while the next
 * page loads and snaps to 100 % + fades out once livewire:navigated fires.
 *
 * Must run after @livewireScripts so the Livewire navigate events are available.
 */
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
