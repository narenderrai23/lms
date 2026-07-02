{{--
    Client behaviour for the Livewire modules manager, ported from the legacy
    show.blade.php @push scripts and adapted for Livewire:

      * type <-> source show/hide (Vimeo/markmap/text only for their content family)
      * chunked Uppy uploader; the completed upload id is pushed into the
        component via $wire.set('cUploadToken', id)   <-- the Livewire bridge
      * SortableJS drag-reorder for modules + contents (posts to data-reorder-url)

    initAll() is idempotent (per-element guards) and is re-run after every DOM
    change via a MutationObserver, so forms revealed by wire:click (add/edit
    content) and rows re-rendered after an action get wired without depending on
    a specific Livewire hook name.
--}}
@assets
    <link href="{{ asset('assets/plugins/uppy/uppy.min.css') }}" rel="stylesheet">
    <script src="{{ asset('assets/plugins/uppy/uppy.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/sortablejs/Sortable.min.js') }}"></script>
@endassets

@script
<script>
    var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var MP_BASE = @json(url('admin/chunk-upload/multipart'));
    var CREATE_URL = @json(route('backend.chunk-upload.create'));
    var MAX_BYTES = 512000 * 1024; // 500 MB

    function jsonHeaders() {
        return { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
    }

    // Enable/disable a form's submit based on source + upload state.
    function updateSubmit(form) {
        var submit = form.querySelector('button[type="submit"]');
        if (!submit) return;
        var source = form.querySelector('.content-source-select');
        var tokenEl = form.querySelector('.content-upload-token');
        var keepsExistingFile = form.dataset.fileOptional === '1';

        if (source && ['vimeo', 'markmap', 'text'].indexOf(source.value) !== -1) {
            submit.disabled = false; return;
        }
        if (form._uppyUploading) { submit.disabled = true; return; }
        if (keepsExistingFile) { submit.disabled = false; return; }
        submit.disabled = !(tokenEl && tokenEl.value);
    }

    // Lazily create one Uppy instance per form (once). Pushes the finished
    // upload id into the Livewire component through $wire.
    function initUppy(form) {
        var Bundle = window.Uppy || {};
        var UppyCore = Bundle.Uppy, Dashboard = Bundle.Dashboard, AwsS3 = Bundle.AwsS3;
        if (form._uppyInited || !UppyCore || !AwsS3 || !Dashboard) return;
        var mount = form.querySelector('.content-uppy');
        var tokenEl = form.querySelector('.content-upload-token');
        if (!mount || !tokenEl) return;
        form._uppyInited = true;
        // Which Livewire property receives the finished upload id (cUploadToken
        // for content, rUploadToken for reels).
        var tokenProp = form.dataset.tokenProp || 'cUploadToken';

        var uppy = new UppyCore({
            autoProceed: true,
            restrictions: { maxNumberOfFiles: 1, maxFileSize: MAX_BYTES },
        });
        uppy.use(Dashboard, {
            inline: true, target: mount, height: 240,
            proudlyDisplayPoweredByUppy: false, showProgressDetails: true,
            note: 'Up to 500 MB - large files upload in chunks and resume on interruption.',
        });
        uppy.use(AwsS3, {
            shouldUseMultipart: function () { return true; },
            getChunkSize: function () { return 5 * 1024 * 1024; },
            createMultipartUpload: function (file) {
                return fetch(CREATE_URL, {
                    method: 'POST', headers: jsonHeaders(),
                    body: JSON.stringify({ filename: file.name, type: file.type }),
                }).then(function (r) { return r.json(); })
                  .then(function (d) { return { uploadId: d.uploadId, key: d.key }; });
            },
            signPart: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId + '/' + data.partNumber, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                }).then(function (r) { return r.json(); });
            },
            listParts: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                }).then(function (r) { return r.json(); });
            },
            completeMultipartUpload: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId + '/complete', {
                    method: 'POST', headers: jsonHeaders(),
                    body: JSON.stringify({ parts: data.parts }),
                }).then(function (r) { return r.json(); })
                  .then(function (d) {
                      tokenEl.value = data.uploadId;
                      $wire.set(tokenProp, data.uploadId); // Livewire bridge
                      return { location: d.location };
                  });
            },
            abortMultipartUpload: function (file, data) {
                return fetch(MP_BASE + '/' + data.uploadId, {
                    method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                }).then(function () {});
            },
        });

        uppy.on('file-added', function () { tokenEl.value = ''; $wire.set(tokenProp, null); form._uppyUploading = true; updateSubmit(form); });
        uppy.on('upload', function () { form._uppyUploading = true; updateSubmit(form); });
        uppy.on('complete', function () { form._uppyUploading = false; updateSubmit(form); });
        uppy.on('upload-error', function () { form._uppyUploading = false; updateSubmit(form); });
        uppy.on('error', function () { form._uppyUploading = false; updateSubmit(form); });
        uppy.on('file-removed', function () { tokenEl.value = ''; $wire.set(tokenProp, null); form._uppyUploading = false; updateSubmit(form); });

        form._uppy = uppy;
    }

    // Set a value and let Livewire's wire:model pick it up.
    function setSynced(el, value) {
        if (!el) return;
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // type <-> source show/hide + enable/disable, mirroring the legacy form.
    function initTypeSource(form) {
        var typeSelect = form.querySelector('.content-type-select');
        if (!typeSelect) return;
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
            var isVideo = ['video', 'reel'].indexOf(type) !== -1;
            var isMindmap = type === 'mindmap';
            var isNotes = type === 'notes';

            if (vimeoOpt) vimeoOpt.hidden = !isVideo;
            if (markmapOpt) markmapOpt.hidden = !isMindmap;
            if (textOpt) textOpt.hidden = !isNotes;
            if (source.value === 'vimeo' && !isVideo) setSynced(source, 'upload');
            if (source.value === 'markmap' && !isMindmap) setSynced(source, 'upload');
            if (source.value === 'text' && !isNotes) setSynced(source, 'upload');

            if (sourceWrap) sourceWrap.style.display = (isVideo || isMindmap || isNotes) ? '' : 'none';

            var useVimeo = isVideo && source.value === 'vimeo';
            var useMarkmap = isMindmap && source.value === 'markmap';
            var useText = isNotes && source.value === 'text';

            if (fileWrap) fileWrap.style.display = (useVimeo || useMarkmap || useText) ? 'none' : '';
            if (vimeoWrap) vimeoWrap.style.display = useVimeo ? '' : 'none';
            if (vimeoInput) { vimeoInput.disabled = !useVimeo; vimeoInput.required = useVimeo; }
            if (markmapWrap) { markmapWrap.style.display = useMarkmap ? '' : 'none'; markmapInput.disabled = !useMarkmap; markmapInput.required = useMarkmap; }
            if (textWrap) { textWrap.style.display = useText ? '' : 'none'; textInput.disabled = !useText; textInput.required = useText; }
            updateSubmit(form);
        }

        typeSelect.addEventListener('change', sync);
        if (source) source.addEventListener('change', sync);
        // Expose sync so initAll() can re-assert visibility after a Livewire
        // morph resets the wraps' inline display styles to their defaults.
        form._lmsSync = sync;
        sync();
    }

    function persistOrder(el, itemSel, idKey) {
        var order = Array.prototype.map.call(el.querySelectorAll(itemSel), function (item) {
            return item.dataset[idKey];
        });
        fetch(el.dataset.reorderUrl, {
            method: 'POST', headers: jsonHeaders(), body: JSON.stringify({ order: order }),
        });
    }

    function renumberModules(el) {
        var pos = 1;
        el.querySelectorAll('.module-item .module-position').forEach(function (span) { span.textContent = pos++; });
    }

    function initSortable(root) {
        var Sortable = window.Sortable;
        if (!Sortable) return;
        var modulesEl = root.querySelector('#modules-sortable');
        if (modulesEl && !modulesEl._sortable) {
            modulesEl._sortable = Sortable.create(modulesEl, {
                handle: '.module-drag-handle', draggable: '.module-item', animation: 150,
                onEnd: function () { persistOrder(modulesEl, '.module-item', 'moduleId'); renumberModules(modulesEl); },
            });
        }
        root.querySelectorAll('.contents-sortable').forEach(function (listEl) {
            if (listEl._sortable) return;
            listEl._sortable = Sortable.create(listEl, {
                handle: '.content-drag-handle', draggable: '.content-item', animation: 150,
                onEnd: function () { persistOrder(listEl, '.content-item', 'contentId'); },
            });
        });
    }

    // Module collapse chevron swap + "collapse/expand all" (modules tab only).
    function syncCollapseAll(root) {
        var btn = root.querySelector('#modules-collapse-all');
        if (!btn) return;
        var bodies = root.querySelectorAll('[id^="module-body-"]');
        if (!bodies.length) return;
        var anyOpen = Array.prototype.some.call(bodies, function (b) { return b.classList.contains('show'); });
        var label = btn.querySelector('.label');
        var icon = btn.querySelector('.ti');
        if (label) label.textContent = anyOpen ? btn.dataset.collapseLabel : btn.dataset.expandLabel;
        if (icon) icon.className = 'ti ' + (anyOpen ? 'ti-chevrons-up' : 'ti-chevrons-down');
    }

    function initModuleCollapse(root) {
        root.querySelectorAll('[id^="module-body-"]').forEach(function (body) {
            if (body._collapseWired) return;
            body._collapseWired = true;
            var toggle = root.querySelector('.module-collapse-toggle[data-bs-target="#' + body.id + '"]');
            var setIcon = function (open) {
                if (!toggle) return;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                var i = toggle.querySelector('.ti');
                if (i) i.className = 'ti ' + (open ? 'ti-chevron-up' : 'ti-chevron-down');
            };
            body.addEventListener('shown.bs.collapse', function () { setIcon(true); syncCollapseAll(root); });
            body.addEventListener('hidden.bs.collapse', function () { setIcon(false); syncCollapseAll(root); });
        });
        var btn = root.querySelector('#modules-collapse-all');
        if (btn && !btn._wired && window.bootstrap && window.bootstrap.Collapse) {
            btn._wired = true;
            btn.addEventListener('click', function () {
                var bodies = root.querySelectorAll('[id^="module-body-"]');
                var anyOpen = Array.prototype.some.call(bodies, function (b) { return b.classList.contains('show'); });
                bodies.forEach(function (b) {
                    var inst = window.bootstrap.Collapse.getOrCreateInstance(b, { toggle: false });
                    anyOpen ? inst.hide() : inst.show();
                });
            });
        }
        syncCollapseAll(root);
    }

    function initAll(root) {
        root.querySelectorAll('.lms-content-form').forEach(function (form) {
            if (!form._lmsInited) {
                form._lmsInited = true;
                initTypeSource(form);
                initUppy(form);
            }
            // Re-run the show/hide toggle on every pass so a Livewire re-render
            // that reset the wraps' inline styles can't leave a vimeo/markmap/text
            // content showing the file uploader.
            if (form._lmsSync) form._lmsSync();
            updateSubmit(form);
        });
        initSortable(root);
        initModuleCollapse(root);
    }

    var root = $wire.$el;
    initAll(root);

    // Per-module "Add Assessment Test" button (rendered in the modules list) →
    // switch to the Assessments tab and open the Livewire create form with the
    // module preselected. Delegated + guarded so it survives Livewire re-renders
    // and binds only once across the page.
    if (!window.__lmsAddAssessmentBound) {
        window.__lmsAddAssessmentBound = true;
        document.addEventListener('click', function (e) {
            var link = e.target.closest('.js-add-assessment');
            if (!link) return;
            e.preventDefault();
            var navBtn = document.querySelector('.nav-tabs [data-bs-target="#tab-assessments"]');
            if (navBtn && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(navBtn).show();
            }
            if (window.Livewire) {
                window.Livewire.dispatch('open-add-assessment', { moduleId: link.dataset.moduleId || null });
            }
        });
    }

    // Re-wire after any Livewire re-render / wire:click-revealed form.
    var scheduled = false;
    var observer = new MutationObserver(function () {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(function () { scheduled = false; initAll(root); });
    });
    observer.observe(root, { childList: true, subtree: true });
</script>
@endscript
