{{--
    Scripts powering the shared module-content manager:
      • chunked Uppy uploads (S3-multipart → private-disk endpoints),
      • file ⇄ Vimeo ⇄ mind-map source toggling per content form,
      • drag-and-drop reordering of content rows (and modules, when present),
      • the mind-map outline preview popup.
    All hooks are class-based (.content-*, .contents-sortable), so this works on
    any page that renders partials/content-manager + partials/markmap-modal.
--}}
<script src="{{ asset('assets/plugins/uppy/uppy.min.js') }}"></script>
<script>
    /**
     * Per-content-form behaviour: toggle file/Vimeo/outline inputs, drive a
     * chunked Uppy uploader, and gate submit until a required upload completes.
     */
    (function() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var CSRF = meta ? meta.getAttribute('content') : '';
        var MP_BASE = @json(url('admin/chunk-upload/multipart'));
        var CREATE_URL = @json(route('backend.chunk-upload.create'));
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

            if (source && (source.value === 'vimeo' || source.value === 'markmap')) {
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
                shouldUseMultipart: function() {
                    return true;
                },
                getChunkSize: function() {
                    return 5 * 1024 * 1024;
                }, // 5 MB parts
                createMultipartUpload: function(file) {
                    return fetch(CREATE_URL, {
                            method: 'POST',
                            headers: jsonHeaders(),
                            body: JSON.stringify({
                                filename: file.name,
                                type: file.type
                            }),
                        }).then(function(r) {
                            return r.json();
                        })
                        .then(function(d) {
                            return {
                                uploadId: d.uploadId,
                                key: d.key
                            };
                        });
                },
                signPart: function(file, data) {
                    return fetch(MP_BASE + '/' + data.uploadId + '/' + data.partNumber, {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF
                        },
                    }).then(function(r) {
                        return r.json();
                    });
                },
                listParts: function(file, data) {
                    return fetch(MP_BASE + '/' + data.uploadId, {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF
                        },
                    }).then(function(r) {
                        return r.json();
                    });
                },
                completeMultipartUpload: function(file, data) {
                    return fetch(MP_BASE + '/' + data.uploadId + '/complete', {
                            method: 'POST',
                            headers: jsonHeaders(),
                            body: JSON.stringify({
                                parts: data.parts
                            }),
                        }).then(function(r) {
                            return r.json();
                        })
                        .then(function(d) {
                            tokenEl.value = data.uploadId;
                            return {
                                location: d.location
                            };
                        });
                },
                abortMultipartUpload: function(file, data) {
                    return fetch(MP_BASE + '/' + data.uploadId, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF
                        },
                    }).then(function() {});
                },
            });

            uppy.on('file-added', function() {
                tokenEl.value = '';
                form._uppyUploading = true;
                updateSubmit(form);
            });
            uppy.on('upload', function() {
                form._uppyUploading = true;
                updateSubmit(form);
            });
            uppy.on('complete', function() {
                form._uppyUploading = false;
                updateSubmit(form);
            });
            uppy.on('upload-error', function() {
                form._uppyUploading = false;
                updateSubmit(form);
            });
            uppy.on('error', function() {
                form._uppyUploading = false;
                updateSubmit(form);
            });
            uppy.on('file-removed', function() {
                tokenEl.value = '';
                form._uppyUploading = false;
                updateSubmit(form);
            });

            form._uppy = uppy;
        }

        // ── File ⇄ Vimeo toggle (Vimeo only for video/reel) ───────────────────
        document.querySelectorAll('form .content-type-select').forEach(function(typeSelect) {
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

            function sync() {
                var type = typeSelect.value;
                var isVideo = ['video', 'reel'].includes(type);
                var isMindmap = type === 'mindmap';

                if (vimeoOpt) vimeoOpt.hidden = !isVideo;
                if (markmapOpt) markmapOpt.hidden = !isMindmap;
                if (source.value === 'vimeo' && !isVideo) source.value = 'upload';
                if (source.value === 'markmap' && !isMindmap) source.value = 'upload';

                sourceWrap.style.display = (isVideo || isMindmap) ? '' : 'none';

                var useVimeo = isVideo && source.value === 'vimeo';
                var useMarkmap = isMindmap && source.value === 'markmap';

                fileWrap.style.display = (useVimeo || useMarkmap) ? 'none' : '';
                vimeoWrap.style.display = useVimeo ? '' : 'none';
                vimeoInput.disabled = !useVimeo;
                vimeoInput.required = useVimeo;
                if (markmapWrap) {
                    markmapWrap.style.display = useMarkmap ? '' : 'none';
                    markmapInput.disabled = !useMarkmap;
                    markmapInput.required = useMarkmap;
                }
                updateSubmit(form);
            }

            typeSelect.addEventListener('change', sync);
            source.addEventListener('change', sync);
            sync();
        });

        // ── Init Uppy when a content form's collapse opens ────────────────────
        document.querySelectorAll('.collapse').forEach(function(col) {
            if (!col.querySelector('.content-uppy')) return;
            col.addEventListener('shown.bs.collapse', function() {
                col.querySelectorAll('form').forEach(function(form) {
                    if (form.querySelector('.content-uppy')) {
                        initUppy(form);
                        updateSubmit(form);
                    }
                });
            });
        });
    })();
</script>
<script src="{{ asset('assets/plugins/sortablejs/Sortable.min.js') }}"></script>
<script>
    (function() {
        var token = document.querySelector('meta[name="csrf-token"]');
        token = token ? token.getAttribute('content') : '';

        // POST the new order to the given endpoint; revert visual state on failure.
        function persist(url, order, onError) {
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    order: order
                }),
            }).then(function(res) {
                if (!res.ok) throw new Error('Reorder failed (' + res.status + ')');
            }).catch(function(e) {
                if (typeof onError === 'function') onError(e);
                window.location.reload();
            });
        }

        function renumberModules(container) {
            container.querySelectorAll(':scope > .module-item .module-position')
                .forEach(function(el, i) {
                    el.textContent = i + 1;
                });
        }

        // ── Modules (only present on the course show page) ─────────────────
        var modulesEl = document.getElementById('modules-sortable');
        if (modulesEl && window.Sortable) {
            Sortable.create(modulesEl, {
                handle: '.module-drag-handle',
                draggable: '.module-item',
                animation: 150,
                ghostClass: 'bg-light',
                onEnd: function() {
                    var order = Array.prototype.map.call(
                        modulesEl.querySelectorAll(':scope > .module-item'),
                        function(el) {
                            return parseInt(el.dataset.moduleId, 10);
                        }
                    );
                    renumberModules(modulesEl);
                    persist(modulesEl.dataset.reorderUrl, order);
                },
            });
        }

        // ── Content within each module ────────────────────────────────────
        if (window.Sortable) {
            document.querySelectorAll('.contents-sortable').forEach(function(listEl) {
                Sortable.create(listEl, {
                    handle: '.content-drag-handle',
                    draggable: '.content-item',
                    animation: 150,
                    ghostClass: 'bg-light',
                    onEnd: function() {
                        var order = Array.prototype.map.call(
                            listEl.querySelectorAll(':scope > .content-item'),
                            function(el) {
                                return parseInt(el.dataset.contentId, 10);
                            }
                        );
                        persist(listEl.dataset.reorderUrl, order);
                    },
                });
            });
        }
    })();
</script>

{{-- Mind-map outline preview (markmap), opened in a popup from any outline editor. --}}
<script src="{{ asset('assets/plugins/markmap/d3.min.js') }}"></script>
<script src="{{ asset('assets/plugins/markmap/markmap-view.min.js') }}"></script>
<script>
    (function() {
        var PREVIEW_URL = @json(route('backend.courses.mindmap-preview'));
        var token = document.querySelector('meta[name="csrf-token"]');
        token = token ? token.getAttribute('content') : '';

        var modalEl = document.getElementById('markmap-preview-modal');
        if (!modalEl || !window.markmap || !window.markmap.Markmap || !window.bootstrap) {
            return;
        }

        var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        var svg = modalEl.querySelector('.content-markmap-preview-svg');
        var mm = null;
        var activeInput = null;
        var activeTitle = null;

        function fetchTree(body, title) {
            return fetch(PREVIEW_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    body: body,
                    title: title
                }),
            }).then(function(res) {
                if (!res.ok) throw new Error('Preview failed (' + res.status + ')');
                return res.json();
            }).then(function(json) {
                return json.tree;
            });
        }

        function render() {
            if (!activeInput) return;
            fetchTree(activeInput.value, activeTitle ? activeTitle.value : '')
                .then(function(tree) {
                    if (!mm) {
                        mm = window.markmap.Markmap.create(svg, {
                            autoFit: true,
                            duration: 250,
                            spacingVertical: 8,
                            spacingHorizontal: 80,
                            paddingX: 16,
                        }, tree);
                    } else {
                        mm.setData(tree);
                    }
                    setTimeout(function() {
                        if (mm) mm.fit();
                    }, 80);
                })
                .catch(function() {/* transient — keep the last good render */});
        }

        document.querySelectorAll('.content-markmap-preview-btn').forEach(function(btn) {
            var wrap = btn.closest('.content-markmap-wrap');
            var form = btn.closest('form');
            if (!wrap || !form) return;

            var input = wrap.querySelector('.content-markmap-input');
            if (!input) return;
            var titleInput = form.querySelector('input[name="title"]');

            btn.addEventListener('click', function() {
                activeInput = input;
                activeTitle = titleInput;
                modal.show();
            });
        });

        modalEl.addEventListener('shown.bs.modal', render);

        var dialog = modalEl.querySelector('.modal-dialog');
        var fsBtn = modalEl.querySelector('.markmap-fullscreen-btn');
        if (dialog && fsBtn) {
            fsBtn.addEventListener('click', function() {
                var full = dialog.classList.toggle('modal-fullscreen');
                fsBtn.querySelector('i').className =
                    full ? 'ti ti-arrows-minimize' : 'ti ti-arrows-maximize';
                setTimeout(function() {
                    if (mm) mm.fit();
                }, 80);
            });
            modalEl.addEventListener('hidden.bs.modal', function() {
                dialog.classList.remove('modal-fullscreen');
                fsBtn.querySelector('i').className = 'ti ti-arrows-maximize';
            });
        }

        // Expand the outline editor itself to native full screen.
        var FS_OPEN = @json(__('course::text.fullscreen'));
        var FS_EXIT = @json(__('course::text.exit_fullscreen'));
        var expandButtons = document.querySelectorAll('.content-markmap-expand-btn');
        expandButtons.forEach(function(btn) {
            var wrap = btn.closest('.content-markmap-wrap');
            if (!wrap) return;

            btn.addEventListener('click', function() {
                if (document.fullscreenElement === wrap) {
                    document.exitFullscreen();
                } else if (wrap.requestFullscreen) {
                    wrap.requestFullscreen();
                }
            });
        });

        document.addEventListener('fullscreenchange', function() {
            expandButtons.forEach(function(btn) {
                var wrap = btn.closest('.content-markmap-wrap');
                var full = wrap && document.fullscreenElement === wrap;
                btn.querySelector('i').className =
                    full ? 'ti ti-arrows-minimize' : 'ti ti-arrows-maximize';
                btn.lastChild.textContent = ' ' + (full ? FS_EXIT : FS_OPEN);
            });
        });
    })();
</script>
