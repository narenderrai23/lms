{{-- Shared <head> contents for the standalone Tailwind student auth screens
     (otp-request, otp-verify, …). Pass a $title. This renders the meta tags,
     the Tailwind v4 browser build, the @theme tokens, Tabler icons and the
     Inter font — everything identical across these pages. Each page keeps its
     own <head>…</head> wrapper so it can add page-specific <style> after this. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? config('app.name') }} | {{ config('app.name') }}</title>

<link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/favicon.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicon.png') }}">

{{-- Tabler icons + Inter font --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/3.35.0/tabler-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style type="text/tailwindcss">
    @theme {
        --font-sans: "Inter", ui-sans-serif, system-ui, sans-serif;
        --color-brand: #1a8fe3;
        --color-brand-dark: #0f4c81;
    }
</style>

{{-- Tailwind v4 browser build. MUST load AFTER the @theme block above: the
     browser build observes style[type="text/tailwindcss"] and recompiles on
     every mutation, so a script placed above the block can read it while the
     HTML parser is still streaming it in and throw
     "CssSyntaxError: Missing closing }". A classic script here only runs once
     everything above is parsed. Same rule as the portal layout. --}}
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<style>
    body { font-family: "Inter", ui-sans-serif, system-ui, sans-serif; }
    
    #otp-logo-three{
        width : 100%
    }
</style>
