{{-- Styles for the shared module-content manager (rows, drag handles, Uppy,
     mind-map preview). Mirrors the inline styles on the course show page. --}}
<link href="{{ asset('assets/plugins/uppy/uppy.min.css') }}" rel="stylesheet">
<style>
    .min-w-0 {
        min-width: 0;
    }

    /* ── Mind-map preview ────────────────────────────────────────── */
    .content-markmap-preview {
        background: #0f172a;
        border-color: #1e293b !important;
        color: #e2e8f0;
    }

    .content-markmap-preview-svg foreignObject,
    .content-markmap-preview-svg foreignObject * {
        color: #e2e8f0 !important;
    }

    .content-markmap-preview-svg foreignObject a {
        color: #fb923c !important;
    }

    .content-markmap-wrap:fullscreen {
        background: #fff;
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        overflow: auto;
    }

    .content-markmap-wrap:fullscreen .content-markmap-input {
        flex: 1 1 auto;
        height: auto !important;
        resize: none;
    }

    /* ── Uppy uploader ───────────────────────────────────────────── */
    .content-uppy {
        margin-top: 2px;
        --uppy-accent: #f97316;
        --uppy-accent-soft: #fff7ed;
    }

    .content-uppy .uppy-Dashboard-inner {
        width: 100% !important;
        min-height: 240px;
        border: 0;
        border-radius: 14px;
        background: linear-gradient(180deg, #fafbff 0%, #f4f6fb 100%);
    }

    /* Drop area: dashed, rounded, lifts on hover/drag */
    .content-uppy .uppy-Dashboard-AddFiles {
        margin: 12px;
        border: 2px dashed #d4d9e6;
        border-radius: 12px;
        background: #fff;
        transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
    }

    .content-uppy .uppy-Dashboard-inner:hover .uppy-Dashboard-AddFiles,
    .content-uppy .uppy-Dashboard--isDraggingOver .uppy-Dashboard-AddFiles {
        border-color: var(--uppy-accent);
        background: var(--uppy-accent-soft);
        box-shadow: 0 6px 18px -10px rgba(249, 115, 22, .55);
    }

    /* Cloud-upload glyph above the prompt */
    .content-uppy .uppy-Dashboard-AddFiles-title::before {
        content: "";
        display: block;
        width: 46px;
        height: 46px;
        margin: 0 auto 12px;
        background: var(--uppy-accent);
        border-radius: 50%;
        -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/%3E%3Cpolyline points='17 8 12 3 7 8'/%3E%3Cline x1='12' y1='3' x2='12' y2='15'/%3E%3C/svg%3E") center / 22px no-repeat;
        mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/%3E%3Cpolyline points='17 8 12 3 7 8'/%3E%3Cline x1='12' y1='3' x2='12' y2='15'/%3E%3C/svg%3E") center / 22px no-repeat;
        background-clip: padding-box;
        opacity: .95;
    }

    .content-uppy .uppy-Dashboard-AddFiles-title {
        font-size: 15px;
        font-weight: 600;
        color: #334155;
    }

    /* "browse files" link in brand colour */
    .content-uppy .uppy-Dashboard-browse {
        color: var(--uppy-accent);
        font-weight: 600;
        text-decoration: none;
        border-bottom: 1px solid transparent;
    }

    .content-uppy .uppy-Dashboard-browse:hover,
    .content-uppy .uppy-Dashboard-browse:focus {
        border-bottom-color: var(--uppy-accent);
    }

    .content-uppy .uppy-Dashboard-note {
        color: #94a3b8;
        font-size: 12px;
    }

    /* Match Uppy's primary actions to the brand */
    .content-uppy .uppy-StatusBar-actionBtn--upload,
    .content-uppy .uppy-Dashboard-Item-action--copyLink:hover {
        background-color: var(--uppy-accent);
    }

    .content-uppy .uppy-StatusBar.is-uploading .uppy-StatusBar-progress {
        background-color: var(--uppy-accent);
    }

    /* ── Drag handles ────────────────────────────────────────────── */
    .content-drag-handle {
        color: #b9bccb;
        cursor: grab;
        margin-right: 8px;
        flex: 0 0 auto;
    }

    .content-drag-handle:hover {
        color: #6b7280;
    }

    /* ── Content rows ────────────────────────────────────────────── */
    .content-row {
        padding: 10px 4px;
        border-bottom: 1px solid #f1f2f7;
    }

    .content-row:last-child {
        border-bottom: 0;
    }

    .content-row.sortable-ghost {
        opacity: .5;
    }

    .content-row__icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        margin-right: 12px;
        display: grid;
        place-items: center;
        font-size: 18px;
        flex: 0 0 auto;
    }

    .content-type-badge {
        font-weight: 600;
    }
</style>
