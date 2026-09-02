{{--
    Public website layout — resources/views/frontend/*.

    The site is a single page (index.blade.php) whose sections — home, courses,
    about, centers, contact — are reached through #anchors from the sticky
    header; only the legal pages (privacy, terms) render separately. A light
    marketing shell (sticky header, page content, footer) built on the local
    Bootstrap 5 + Tabler Icons bundles the auth pages already use, with the
    site's own stylesheet (public/assets/css/frontend.css) on top. The brand
    palette mirrors the student portal's @theme (indigo #362F75 with the
    orange #E75524 accent).

    Sections a page can fill:
      @section('title')             — page <title> (prefixed to the app name)
      @section('meta_description')  — per-page description (defaults to Settings → Meta)
      @section('meta_image')        — per-page share image (defaults to Settings → Meta)
      @section('content')           — the page body
      @push('after-styles') / @push('after-scripts')
--}}
@use('App\Support\Frontend')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->currentLocale()) }}" class="no-js">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('Home')) | {{ Frontend::brand() }}</title>

    <meta name="description" content="@yield('meta_description', setting('meta_description'))">
    <meta name="keywords" content="{{ setting('meta_keyword') }}">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Social sharing --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ setting('meta_site_name', Frontend::brand()) }}">
    <meta property="og:title" content="@yield('title', __('Home')) | {{ Frontend::brand() }}">
    <meta property="og:description" content="@yield('meta_description', setting('meta_description'))">
    <meta property="og:image" content="@yield('meta_image', asset(setting('meta_image', 'img/logo-with-text.png')))">
    @if (filled(setting('meta_fb_app_id')))
        <meta property="fb:app_id" content="{{ setting('meta_fb_app_id') }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    @if (filled(setting('meta_twitter_site')))
        <meta name="twitter:site" content="{{ setting('meta_twitter_site') }}">
    @endif
    @if (filled(setting('meta_twitter_creator')))
        <meta name="twitter:creator" content="{{ setting('meta_twitter_creator') }}">
    @endif
    <meta name="twitter:title" content="@yield('title', __('Home')) | {{ Frontend::brand() }}">
    <meta name="twitter:description" content="@yield('meta_description', setting('meta_description'))">
    <meta name="twitter:image" content="@yield('meta_image', asset(setting('meta_image', 'img/logo-with-text.png')))">

    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicon.png') }}">

    {{-- Flag JS availability before first paint so scroll-reveal never hides
         content for visitors without JavaScript. --}}
    <script>document.documentElement.classList.replace('no-js', 'js');</script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/frontend.css') }}?v={{ filemtime(public_path('assets/css/frontend.css')) }}">

    @stack('after-styles')

    @if (filled(setting('custom_css_block')))
        <style>{!! setting('custom_css_block') !!}</style>
    @endif

    <x-google-analytics />
</head>

<body class="fe-body">
    <a class="visually-hidden-focusable" href="#fe-main">{{ __('Skip to content') }}</a>

    @include('frontend.includes.navbar')

    <main id="fe-main">
        @yield('content')
    </main>

    @include('frontend.includes.footer')

    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/frontend.js') }}?v={{ filemtime(public_path('assets/js/frontend.js')) }}" defer></script>

    @stack('after-scripts')
</body>

</html>
