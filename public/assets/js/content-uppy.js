/**
 * Chunked Uppy uploader for the module-content manager.
 *
 * Extracted from partials/content-scripts.blade.php so the Uppy instance lives
 * in a cacheable static file. Server-generated values (URLs) are passed in via
 * `window.ContentUploadConfig` set by a tiny inline <script> in the Blade view:
 *
 *     window.ContentUploadConfig = { mpBase: '…', createUrl: '…' };
 *
 * Responsibilities:
 *   • drive a chunked Uppy upload (S3-multipart → private-disk endpoints),
 *   • toggle file ⇄ Vimeo ⇄ mind-map source inputs per content form,
 *   • gate submit until a required upload completes,
 *   • warn once when an upload reaches 99%+ (finalising).
 */
(function () {
    var meta = document.querySelector('meta[name="csrf-token"]');
    var CSRF = meta ? meta.getAttribute('content') : '';

    var cfg = window.ContentUploadConfig || {};
    var MP_BASE = cfg.mpBase || '';
    var CREATE_URL = cfg.createUrl || MP_BASE; // create posts to the same base
    var MAX_BYTES = 512000 * 1024; // 500 MB

    var Bundle = window.Uppy || {};
    var UppyCore = Bundle.Uppy,
        Dashboard = Bundle.Dashboard,
        AwsS3 = Bundle.AwsS3;

    function jsonHeaders() {
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF
        };
    }

    // Enable/disable a form's submit based on source + upload state.
    function updateSubmit(form) {
        var submit = form.querySelector('button[type="submit"]');
        if (!submit) return;
        var source = form.querySelector('.content-source-select');
        var tokenEl = form.querySelector('.content-upload-token');
        var fileOptional = form.hasAttribute('data-file-optional');

        if (source && (source.value === 'vimeo' || source.value === 'markmap' || source.value === 'text')) {
            // Vimeo link / interactive outline / typed notes need no file upload.
            submit.disabled = false;
            return;
        }
        if (form._uppyUploading) {
            submit.disabled = true;
            return;
        }
        if (fileOptional) {
            submit.disabled = false;
            return;
        } // edit: keep existing file
        submit.disabled = !(tokenEl && tokenEl.value); // add: a new upload is required
    }

    // Lazily create one Uppy instance per form (once).
    function initUppy(form) {
        if (form._uppyInited || !UppyCore || !AwsS3 || !Dashboard) return;
        var mount = form.querySelector('.content-uppy');
        var tokenEl = form.querySelector('.content-upload-token');
        if (!mount || !tokenEl) return;
        form._uppyInited = true;

        var uppy = new UppyCore({
            autoProceed: true,
            restrictions: {
                maxNumberOfFiles: 1,
                maxFileSize: MAX_BYTES
            },
        });

        uppy.use(Dashboard, {
            inline: true,
            target: mount,
            height: 240,
            proudlyDisplayPoweredByUppy: false,
            showProgressDetails: true,
            note: 'Up to 500 MB · large files upload in chunks and resume on interruption.',
        });

        uppy.use(AwsS3, {
            shouldUseMultipart: function () {
                return true;
            },
            getChunkSize: function () {
                return 5 * 1024 * 1024;
            }, // 5 MB parts
            createMultipartUpload: function (file) {
                return fetch(CREATE_URL, {
                        method: 'POST',
                        headers: jsonHeaders(),
                        body: JSON.stringify({
                            filename: file.name,
                            type: file.type
                        }),
                    }).then(function (r) {
                        return r.json();
                    })
                    .then(function (d) {
                        return {
                            uploadId: d.uploadId,
                            key: d.key
                        };
                    });
            },
            signPart: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId + '/' + data.partNumber, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF
                    },
                }).then(function (r) {
                    return r.json();
                });
            },
            listParts: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF
                    },
                }).then(function (r) {
                    return r.json();
                });
            },
            completeMultipartUpload: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId + '/complete', {
                        method: 'POST',
                        headers: jsonHeaders(),
                        body: JSON.stringify({
                            parts: data.parts
                        }),
                    }).then(function (r) {
                        return r.json();
                    })
                    .then(function (d) {
                        tokenEl.value = data.uploadId;
                        return {
                            location: d.location
                        };
                    });
            },
            abortMultipartUpload: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF
                    },
                }).then(function () {});
            },
        });

        uppy.on('file-added', function () {
            tokenEl.value = '';
            form._uppyUploading = true;
            form._alerted99 = false; // reset the ≥99% warning for the new file
            updateSubmit(form);
        });
        uppy.on('upload', function () {
            form._uppyUploading = true;
            updateSubmit(form);
        });
        // Warn once when the upload reaches 99%+. Finalising (assembling the
        // chunks server-side) happens after 100%, so a long pause here usually
        // means the server is still stitching the file together.
        function warnAt99(pct) {
            if (form._alerted99 || !(pct >= 99)) return;
            form._alerted99 = true;
            alert('Upload is at ' + Math.round(pct) + '% — finalising the file. Please wait…');
        }
        // Per-file progress: handle both the {percentage} and {bytes…} shapes.
        uppy.on('upload-progress', function (file, progress) {
            if (!progress) return;
            var pct = (typeof progress.percentage === 'number') ?
                progress.percentage :
                (progress.bytesTotal ? (progress.bytesUploaded / progress.bytesTotal * 100) : 0);
            warnAt99(pct);
        });
        // Overall progress fallback (fires with a 0–100 number).
        uppy.on('progress', function (pct) {
            warnAt99(typeof pct === 'number' ? pct : 0);
        });
        uppy.on('complete', function () {
            form._uppyUploading = false;
            updateSubmit(form);
        });
        uppy.on('upload-error', function () {
            form._uppyUploading = false;
            updateSubmit(form);
        });
        uppy.on('error', function () {
            form._uppyUploading = false;
            updateSubmit(form);
        });
        uppy.on('file-removed', function () {
            tokenEl.value = '';
            form._uppyUploading = false;
            updateSubmit(form);
        });

        form._uppy = uppy;
    }

    // ── Type-driven field toggles: Vimeo source (video/reel only), markmap /
    //    typed-text sources ──────────────────────────────────────────────────
    document.querySelectorAll('form .content-type-select').forEach(function (typeSelect) {
        var form = typeSelect.closest('form');
        var sourceWrap = form.querySelector('.content-source-wrap');
        var source = form.querySelector('.content-source-select');
        var fileWrap = form.querySelector('.content-file-wrap');
        var vimeoWrap = form.querySelector('.content-vimeo-wrap');
        var vimeoInput = form.querySelector('.content-vimeo-input');
        var vimeoOpt = source ? source.querySelector('.src-vimeo') : null;
        var markmapOpt = source ? source.querySelector('.src-markmap') : null;
        var markmapWrap = form.querySelector('.content-markmap-wrap');
        var markmapInput = form.querySelector('.content-markmap-input');
        var textOpt = source ? source.querySelector('.src-text') : null;
        var textWrap = form.querySelector('.content-text-wrap');
        var textInput = form.querySelector('.content-text-input');

        function sync() {
            var type = typeSelect.value;
            var isVideo = ['video', 'reel'].includes(type);
            var isMindmap = type === 'mindmap';
            var isNotes = type === 'notes';

            // Each alternate source applies to one content family only.
            if (vimeoOpt) vimeoOpt.hidden = !isVideo;
            if (markmapOpt) markmapOpt.hidden = !isMindmap;
            if (textOpt) textOpt.hidden = !isNotes;
            // Reset to plain upload when the current source isn't valid here.
            if (source.value === 'vimeo' && !isVideo) source.value = 'upload';
            if (source.value === 'markmap' && !isMindmap) source.value = 'upload';
            if (source.value === 'text' && !isNotes) source.value = 'upload';

            sourceWrap.style.display = (isVideo || isMindmap || isNotes) ? '' : 'none';

            var useVimeo = isVideo && source.value === 'vimeo';
            var useMarkmap = isMindmap && source.value === 'markmap';
            var useText = isNotes && source.value === 'text';

            fileWrap.style.display = (useVimeo || useMarkmap || useText) ? 'none' : '';
            vimeoWrap.style.display = useVimeo ? '' : 'none';
            vimeoInput.disabled = !useVimeo;
            vimeoInput.required = useVimeo;
            if (markmapWrap) {
                markmapWrap.style.display = useMarkmap ? '' : 'none';
                markmapInput.disabled = !useMarkmap;
                markmapInput.required = useMarkmap;
            }
            if (textWrap) {
                textWrap.style.display = useText ? '' : 'none';
                textInput.disabled = !useText;
                textInput.required = useText;
            }
            updateSubmit(form);
        }

        typeSelect.addEventListener('change', sync);
        source.addEventListener('change', sync);
        sync();
    });

    // ── Init Uppy when a content form's collapse opens ────────────────────
    document.querySelectorAll('.collapse').forEach(function (col) {
        if (!col.querySelector('.content-uppy')) return;
        col.addEventListener('shown.bs.collapse', function () {
            col.querySelectorAll('form').forEach(function (form) {
                if (form.querySelector('.content-uppy')) {
                    initUppy(form);
                    updateSubmit(form);
                }
            });
        });
    });
})();
