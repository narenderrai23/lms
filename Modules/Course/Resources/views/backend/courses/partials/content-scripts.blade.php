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
    // Server-generated URLs for the chunked uploader (Blade -> external JS).
    window.ContentUploadConfig = {
        mpBase: @json(url('admin/chunk-upload/multipart')),
        createUrl: @json(route('backend.chunk-upload.create')),
    };
</script>
<script src="{{ asset('assets/js/content-uppy.js') }}"></script>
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

        // ── Content preview popup ─────────────────────────────────────────
        // Point the modal iframe at the standalone preview page on open, and
        // reset it on close so any playing video/audio stops immediately.
        var previewModal = document.getElementById('contentPreviewModal');
        if (previewModal) {
            var previewFrame = previewModal.querySelector('.content-preview-frame');
            var previewTitle = previewModal.querySelector('.content-preview-title');

            previewModal.addEventListener('show.bs.modal', function(e) {
                var btn = e.relatedTarget;
                if (!btn) return;
                if (previewFrame) previewFrame.src = btn.getAttribute('data-preview-url') || 'about:blank';
                if (previewTitle) previewTitle.textContent =
                    btn.getAttribute('data-preview-title') || previewTitle.textContent;
            });

            previewModal.addEventListener('hidden.bs.modal', function() {
                if (previewFrame) previewFrame.src = 'about:blank';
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
