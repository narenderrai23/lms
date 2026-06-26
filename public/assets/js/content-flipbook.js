/**
 * DFlip flipbook instance for the admin content preview page.
 *
 * Extracted from backend/courses/content-preview.blade.php so the init logic
 * lives in a cacheable static file. The raw-PDF URL is passed in via
 * `window.ContentFlipbookConfig`, set by a tiny inline <script> in the Blade
 * view:
 *
 *     window.ContentFlipbookConfig = { fileUrl: '…', mount: '#df_book' };
 *
 * DFlip is pointed straight at the raw PDF (its bundled pdf.js renders it), so
 * no rasterised page images are needed — admins are allowed to see the original.
 */
(function () {
    var cfg = window.ContentFlipbookConfig || {};
    var fileUrl = cfg.fileUrl;
    var mountSel = cfg.mount || '#df_book';
    var barHeight = typeof cfg.barHeight === 'number' ? cfg.barHeight : 52;

    if (!fileUrl) {
        console.error('[dflip] missing ContentFlipbookConfig.fileUrl');
        return;
    }

    function bookHeight() {
        return Math.max(window.innerHeight - barHeight, 360);
    }

    function start() {
        if (!window.jQuery || !jQuery.fn.flipBook) {
            console.error('[dflip] plugin failed to load');
            return;
        }
        var mount = jQuery(mountSel);
        if (!mount.length) {
            return;
        }
        mount.flipBook(fileUrl, {
            height: bookHeight(),
            webgl: true,
            pageMode: 1, // single page (matches the portal)
            singlePageMode: 0,
            autoEnableOutline: false,
            autoEnableThumbnail: false,
            enableDownload: true, // admins may grab their own file
            soundEnable: true,
            backgroundColor: '#1f1d2b',
            paddingTop: 20,
            paddingBottom: 20,
            paddingLeft: 24,
            paddingRight: 24,
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
