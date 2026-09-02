{{-- Shared course-show styles — used by the classic page (after-styles) and
    the full-page Livewire editor (CourseShow). --}}
<style>
        /* Dark canvas for the mind-map preview; markmap node labels render as
           HTML, so a light foreground colour is enough to read them. */
        .content-markmap-preview {
            background: #0f172a;
            border-color: #1e293b !important;
            color: #e2e8f0;
        }

        /* markmap tints each label with its branch colour, which is unreadable
           on the dark canvas — force every node label to a light foreground.
           The coloured branch lines/circles are SVG strokes and keep their hue. */
        .content-markmap-preview-svg foreignObject,
        .content-markmap-preview-svg foreignObject * {
            color: #e2e8f0 !important;
        }

        .content-markmap-preview-svg foreignObject a {
            color: #fb923c !important;
        }

        /* Native-fullscreen outline editor: the wrap fills the screen and the
           textarea grows to take all the room left under its label/toolbar. */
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

        .min-w-0 {
            min-width: 0;
        }

        /* ── Course hero ─────────────────────────────────────────────── */
        .course-hero__cover {
            flex: 0 0 240px;
            max-width: 240px;
        }

        .course-hero__cover img,
        .course-hero__cover-empty {
            width: 100%;
            aspect-ratio: 16 / 10;
            object-fit: cover;
            border-radius: 12px;
            display: block;
        }

        .course-hero__cover-empty {
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #eef2ff 0%, #faf5ff 100%);
            color: #a5b4fc;
            font-size: 48px;
        }

        .course-hero__title {
            font-weight: 700;
            color: #1f2937;
        }

        @media (max-width: 991px) {
            .course-hero__cover {
                max-width: 100%;
                flex-basis: auto;
            }
        }

        /* Stat chips */
        .course-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .course-stat {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border: 1px solid #eef0f5;
            border-radius: 12px;
            background: #fff;
            min-width: 140px;
        }

        .course-stat__icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            font-size: 18px;
            flex: 0 0 auto;
        }

        .course-stat strong {
            display: block;
            font-size: 18px;
            line-height: 1.1;
            color: #1f2937;
        }

        .course-stat small {
            color: #8b90a0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        /* ── Module cards ────────────────────────────────────────────── */
        .module-card {
            border: 1px solid #e9eaf2;
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
        }

        .module-card.sortable-ghost {
            opacity: .5;
        }

        .module-card__head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: linear-gradient(0deg, #fbfbfe, #f7f7fc);
            border-bottom: 1px solid #eef0f7;
        }

        /* Chevron icon (ti-chevron-up / ti-chevron-down) is swapped in JS on collapse. */

        .module-card__num {
            flex: 0 0 28px;
            height: 28px;
            margin-right: 10px;
            display: grid;
            place-items: center;
            background: #362F75;
            color: #fff;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
        }

        /* The position badge is a <select> so a module can be moved without
           dragging. Strip the native chrome so it still reads as the number
           chip above; `display: grid` from .module-card__num does not lay out a
           select's text, hence the explicit line-height + centring here. */
        select.module-card__num {
            display: block;
            appearance: none;
            -webkit-appearance: none;
            border: 0;
            padding: 0;
            line-height: 28px;
            text-align: center;
            text-align-last: center;
            cursor: pointer;
        }

        select.module-card__num:hover,
        select.module-card__num:focus {
            background: #2a2459;
            outline: none;
            box-shadow: 0 0 0 2px rgba(54, 47, 117, .25);
        }

        /* The dropdown list itself renders on the OS surface, not the chip. */
        select.module-card__num option {
            background: #fff;
            color: #333;
            font-weight: 500;
        }

        .module-drag-handle,
        .content-drag-handle {
            color: #b9bccb;
            cursor: grab;
            margin-right: 8px;
            flex: 0 0 auto;
        }

        .module-drag-handle:hover,
        .content-drag-handle:hover {
            color: #6b7280;
        }

        .module-kind {
            font-weight: 600;
        }

        .module-kind--theory {
            background: #eef2ff;
            color: #4f46e5;
        }

        .module-kind--practical {
            background: #ecfdf5;
            color: #059669;
        }

        .module-kind--live {
            background: #fef2f2;
            color: #dc2626;
        }

        .module-kind--assessment {
            background: #fff7ed;
            color: #ea580c;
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

        /* ── Enrolled students ───────────────────────────────────────── */
        .enroll-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            background: #ecebf3;
            color: #362F75;
            font-weight: 700;
            font-size: 14px;
        }
    </style>
