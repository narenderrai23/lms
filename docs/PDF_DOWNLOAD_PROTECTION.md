# PDF Download Protection

How this project stops students from downloading the original PDF of course
content, while still letting them read it.

> **TL;DR** — Uploaded PDFs are converted to per‑page **images** on a private
> disk. Students only ever receive those page images (watermarked, served
> through short‑lived signed URLs with anti‑download headers and rendered in a
> flipbook). The **original PDF file is never sent to the browser** unless the
> admin explicitly marks the content as *downloadable*.

---

## 1. The core idea

A PDF is a single downloadable file. If you stream it to the browser — even
inside an `<iframe>` or a JS viewer — the raw bytes reach the client and can be
saved from the network tab. There is no way around that as long as the browser
receives the PDF.

So this project **never serves the PDF for protected content**. Instead, on
upload each PDF is rasterized into one WebP image per page. The reader sees a
flipbook of images; the source document stays on the server.

```
Upload PDF ──► stored on PRIVATE disk (storage/app, not web-reachable)
           └─► queued job rasterizes each page ──► page-1.webp … page-N.webp (private)
                                                        │
Student opens lesson ──► flipbook requests page images one at a time
                         via short-lived SIGNED URLs (enrollment-checked,
                         anti-download headers, watermarked overlay)
The original PDF is blocked (HTTP 403) once pages are ready.
```

---

## 2. Where each part lives

| Concern | File |
| --- | --- |
| Rasterize PDF → page images | `Modules/Course/Services/PdfPageRasterizer.php` |
| Run conversion off the request | `Modules/Course/Jobs/ConvertPdfToImages.php` |
| Backfill / re-run conversion | `Modules/Course/Console/Commands/RasterizePdfContent.php` |
| Serve page images + block original | `Modules/Course/Http/Controllers/Portal/ContentStreamController.php` |
| Flipbook viewer + on-page hardening | `Modules/Course/Resources/views/portal/courses/content.blade.php` |
| Tracking columns (`page_count`, `pages_status`, `pages_dir`) | migration `*_add_pdf_pages_to_course_contents_table.php` |
| Quality knobs (DPI / WebP quality) | `Modules/Course/Config/config.php` |

---

## 3. The protection layers

### 3.1 Private storage (the foundation)

The uploaded PDF and the generated page images are stored on the **`local`**
disk (`storage/app/...`), which is **not** under `public/` and has no web route
pointing at it. Nothing on those paths can be fetched directly by URL. Every
read goes through a controller that authorizes the request first.

### 3.2 Rasterization to images

`PdfPageRasterizer` converts the PDF to `page-1.webp … page-N.webp` under
`course-content/{courseId}/pages/{contentId}/`. The student is shown these
images — never the PDF. Reassembling a clean PDF from page screenshots is
lossy, watermarked, and tedious, which is the point: it removes the easy
"Download" path.

Quality is tunable in `config/course.php` (or `.env`):

```
COURSE_FLIPBOOK_DPI=220      # render resolution (300 = near-print)
COURSE_FLIPBOOK_QUALITY=92   # WebP quality 0-100
```

### 3.3 The original PDF is blocked

`ContentStreamController@stream` refuses to serve the source file once the
flipbook is ready:

```php
abort_if($content->flipbookReady() && ! $content->downloadable, 403,
    'This document is viewable in the flipbook only.');
```

So even a leaked signed link to the original returns **403**. The only
exception is content the admin deliberately flags as `downloadable`.

### 3.4 Short‑lived, authorized signed URLs per page

Each page image is fetched through `ContentStreamController@page` via a Laravel
**temporary signed route** (`pageSignedUrl`, default TTL 2 h). The handler
re-checks, on every request:

- a valid signature (`$request->hasValidSignature()` → else 403),
- the student is authenticated on the `student` guard,
- they have an **active enrollment** for the course,
- the module is **unlocked** and the content is **released** (drip schedule),
- the page number is within range.

Page URLs cannot be guessed or shared usefully: they expire and are bound to the
signed parameters.

### 3.5 Anti‑download HTTP headers

Both the page and stream responses set:

```
Content-Disposition: inline; filename="page-N.webp"
Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0
Pragma: no-cache
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
Accept-Ranges: none
```

`inline` (not `attachment`) avoids triggering a save dialog, `no-store` keeps
images out of the disk cache, and `X-Frame-Options` blocks embedding the viewer
on other sites.

### 3.6 Per‑viewer watermark

The viewer overlays the student's **name + enrollment number / email** on top of
the pages (`.watermark` in `content.blade.php`). Any screenshot or photo of the
screen carries an identifier traceable back to the account that leaked it — a
strong deterrent against re-sharing.

### 3.7 On‑page hardening

In `content.blade.php` the viewer disables the obvious capture/save shortcuts:

- right‑click context menu, text selection, and image dragging are blocked
  (`oncontextmenu` / `onselectstart` / `ondragstart` return `false`,
  `pointer-events: none` on the images),
- `Ctrl/Cmd + S / U / P` and `PrintScreen` are intercepted,
- page zoom is disabled site‑wide (pinch, `Ctrl`+wheel, `Ctrl` +/-/0) — see
  `resources/views/partials/no-zoom.blade.php`.

### 3.8 On‑demand page loading

The flipbook does **not** preload pages. Only the first visible page is fetched
on load; every other page is fetched over AJAX (`fetch()` → blob URL) as the
reader flips to it — the current page ± 1, just enough to render a flip. Each
page is requested with the session cookie and an `X-Requested-With` marker, and
the signed URL is never used as an `<img src>` (the bytes are shown from an
in‑memory blob URL). The full document is therefore never delivered up front,
and individual page images can't be lifted from the DOM or opened in a new tab.

The reader toolbar exposes: prev/next, **zoom** in/out, a **single ↔ two-page**
toggle, a **flip ↔ continuous-scroll** mode toggle, and a **page-turn sound**
toggle (a synthesised rustle — no audio asset). Every mode (flip and scroll)
loads pages through the same secure AJAX → blob path, so the protections above
hold regardless of how the student reads the document.

---

## 4. Operational requirements

The rasterization pipeline needs native tooling on **every** host (dev + prod):

- `php-imagick` (the `ext-imagick` extension, enabled for CLI **and** php-fpm),
- `ghostscript`,
- ImageMagick's PDF policy set to allow read (Ubuntu blocks it by default in
  `/etc/ImageMagick-*/policy.xml` — the #1 silent cause of failed conversions),
- a running **queue worker** (`php artisan queue:work`) so uploads convert.

Backfill or re-render existing PDFs (e.g. after changing DPI):

```bash
php artisan course:rasterize-pdf --all          # all PDF uploads
php artisan course:rasterize-pdf 31             # one content row
php artisan course:rasterize-pdf --all --failed # only not-yet-ready ones
```

These are also recorded in project memory under `pdf-flipbook-native-deps`.

---

## 5. Honest limitations

No browser-based viewer can make content truly un-copyable — the pixels must
reach the screen to be read. This design **raises the effort and lowers the
value** of copying rather than making it impossible:

- **Screenshots / screen recording / phone photos** cannot be prevented by a
  web app. The per-viewer watermark is the mitigation (attribution, not
  prevention).
- **The page images themselves** are still downloadable from the network tab by
  a determined user — but they get watermarked, single-page WebP images, not the
  clean source PDF.
- **A browser's own menu zoom** (View → Zoom) can't be blocked from JavaScript;
  only gesture/keyboard zoom is intercepted.
- **DRM-grade protection** (hardware-backed, encrypted, screenshot-blocking)
  requires a native app or a commercial DRM service and is out of scope here.

For the goal stated — *stop casual downloading of the original PDF* — the
combination above is effective: there is no "Download" button, no PDF on the
wire, and anything captured is watermarked and traceable.
