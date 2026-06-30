/**
 * Cover-image Uppy uploader for the Course create/edit form.
 *
 * Gives the cover_image field a drag-and-drop dashboard with a live image
 * preview, while keeping the plain multipart form submit untouched: the file
 * the user picks/drops in Uppy is mirrored back into a hidden
 * <input type="file" name="cover_image"> via DataTransfer, so the existing
 * server-side handling (and the "Remove this image" checkbox) keep working
 * with no backend changes.
 *
 * Markup contract (see backend/courses/form.blade.php):
 *   <div data-uppy-cover data-input="cover_image"></div>
 *   <input type="file" id="cover_image" name="cover_image" class="visually-hidden">
 */
(function () {
    var Bundle = window.Uppy || {};
    var UppyCore = Bundle.Uppy,
        Dashboard = Bundle.Dashboard;

    if (!UppyCore || !Dashboard) return;

    var MAX_BYTES = 8 * 1024 * 1024; // 8 MB — cover images are small.

    // Mirror an Uppy File (or null) into the real <input type="file">.
    function syncInput(input, file) {
        try {
            var dt = new DataTransfer();
            if (file) dt.items.add(file);
            input.files = dt.files;
            // Let any other listeners (validation, etc.) know it changed.
            input.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (e) {
            // DataTransfer is unsupported on very old browsers — the visible
            // input is hidden, so nothing else to fall back to here.
        }
    }

    function init(mount) {
        if (mount._uppyInited) return;
        var input = document.getElementById(mount.getAttribute('data-input'));
        if (!input) return;
        mount._uppyInited = true;

        var uppy = new UppyCore({
            autoProceed: false,
            restrictions: {
                maxNumberOfFiles: 1,
                allowedFileTypes: ['image/*'],
                maxFileSize: MAX_BYTES,
            },
        });

        uppy.use(Dashboard, {
            inline: true,
            target: mount,
            width: '100%',
            height: 220,
            hideUploadButton: true, // we don't network-upload; form carries the file
            proudlyDisplayPoweredByUppy: false,
            note: 'Drag & drop or browse — JPG / PNG / WEBP up to 8 MB',
        });

        uppy.on('file-added', function (file) {
            syncInput(input, file.data);
        });

        uppy.on('file-removed', function () {
            // Only one file is allowed, so a removal always clears the input.
            syncInput(input, null);
        });
    }

    function boot() {
        var mounts = document.querySelectorAll('[data-uppy-cover]');
        for (var i = 0; i < mounts.length; i++) init(mounts[i]);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
