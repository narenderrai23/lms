{{-- Shared <head> for authentication pages (login, register, OTP, password
     reset, …). Mirrors the backend layout's core assets so the auth screens
     pick up the same Bootstrap + theme styling and icons. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
@include('partials.no-zoom')
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', __('Login')) | {{ config('app.name') }}</title>

<link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/favicon.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicon.png') }}">

{{-- Bootstrap + theme + icons (same paths as the backend layout). --}}
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/3.35.0/tabler-icons.min.css">

@stack('after-styles')
