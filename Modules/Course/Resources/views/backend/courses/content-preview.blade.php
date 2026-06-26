{{--
    Admin content preview (opened in a new tab from the course edit form).
    PDFs render in a DFlip flipbook pointed straight at the raw file (DFlip's
    bundled pdf.js), mirroring the student portal's viewer. Other file types
    fall back to a native inline player. Self-contained page — it does not pull
    in the admin layout, only the DFlip assets.
--}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $content->title }} — @lang('course::text.preview')</title>
    <link rel="stylesheet" href="{{ asset('dflip/css/dflip.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dflip/css/themify-icons.min.css') }}">
    <style>
        html, body { margin: 0; height: 100%; background: #1f1d2b; color: #cfcadf;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .pv-bar { display: flex; align-items: center; gap: .75rem; height: 52px;
            padding: 0 1rem; background: #17151f; border-bottom: 1px solid rgba(255, 255, 255, .08); box-sizing: border-box; }
        .pv-bar h1 { font-size: 1rem; margin: 0; font-weight: 600; color: #fff;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pv-bar .pv-type { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em;
            color: #1f1d2b; background: #E75524; border-radius: 4px; padding: .15rem .45rem; }
        .pv-bar a { margin-left: auto; color: #E75524; text-decoration: none; font-size: .9rem; white-space: nowrap; }
        .pv-bar a:hover { text-decoration: underline; }
        .pv-stage { height: calc(100vh - 52px); }
        #df_book { height: calc(100vh - 52px); }
        .pv-center { display: flex; align-items: center; justify-content: center;
            height: calc(100vh - 52px); text-align: center; padding: 2rem; box-sizing: border-box; }
        .pv-center video, .pv-center audio, .pv-center img { max-width: 100%; max-height: calc(100vh - 100px); }
        .pv-center iframe { width: 100%; height: 100%; border: 0; }
    </style>
</head>

<body>
    <div class="pv-bar">
        <span class="pv-type">{{ strtoupper($content->type) }}</span>
        <h1>{{ $content->title }}</h1>
    </div>

    @if (!$exists)
        <div class="pv-center">The file for this content was not found on disk.</div>
    @elseif ($kind === 'pdf')
        <div class="pv-stage dflip-wrap">
            <div id="df_book" class="df-book"></div>
        </div>
        {{-- DFlip needs jQuery; this page ships none, so load it first. DFlip then
             auto-loads its bundled three.js / pdf.js from dflip/js/libs/. --}}
        <script src="{{ asset('dflip/js/libs/jquery.min.js') }}"></script>
        <script src="{{ asset('dflip/js/dflip.min.js') }}"></script>
        <script>
            // Raw-PDF URL for the flipbook (Blade -> external JS).
            window.ContentFlipbookConfig = {
                fileUrl: @json($fileUrl),
                mount: '#df_book',
                barHeight: 52,
            };
        </script>
        <script src="{{ asset('assets/js/content-flipbook.js') }}"></script>
    @elseif ($kind === 'video')
        <div class="pv-center">
            <video src="{{ $fileUrl }}" controls playsinline controlslist="nodownload"></video>
        </div>
    @elseif ($kind === 'audio')
        <div class="pv-center">
            <audio src="{{ $fileUrl }}" controls></audio>
        </div>
    @elseif ($kind === 'image')
        <div class="pv-center">
            <img src="{{ $fileUrl }}" alt="{{ $content->title }}">
        </div>
    @else
        <div class="pv-center">Preview isn’t available for this file type.</div>
    @endif
</body>

</html>
