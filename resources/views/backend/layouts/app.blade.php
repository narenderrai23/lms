<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->currentLocale()) }}" data-loader="enable">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    @include('partials.no-zoom')
    <meta name="description" content="{{ setting('meta_description') }}">
    <meta name="keywords" content="{{ setting('meta_keyword') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ rtrim(asset(''), '/') }}">

    <title>@yield('title') | {{ config('app.name') }}</title>

    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicon.png') }}">

    <!-- DNS prefetch for any external resources -->
    <link rel="dns-prefetch" href="//fonts.googleapis.com">

    <!-- Preconnect to asset origin for faster local asset loading -->
    <link rel="preconnect" href="{{ asset('/') }}">

    <!-- Theme Script (must load before CSS to prevent flash) -->
    <script src="{{ asset('assets/js/theme-script.js') }}"></script>
    @stack('before-styles')

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">

    <!-- VIBES Main CSS — largest file, preload to start download early -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">

      <!-- Tabler Icons — preload for faster icon rendering -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/3.35.0/tabler-icons.min.css">

    <!-- animate.css — used for flash/error/wizard transitions -->
    <link rel="stylesheet" href="{{ asset('assets/css/animate.min.css') }}">

    <style>
         /* Make the AJAX select2 filter match Bootstrap's form-select-sm look. */
        .dt-filter .select2-container { width: 100% !important; }

        .dt-filter .select2-container--default .select2-selection--single {
            height: calc(1.5em + 0.5rem + 2px);
            padding: 0.25rem 0.5rem;
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius-sm, 0.25rem);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
        }

        .dt-filter .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding: 0;
            line-height: 1.5;
            color: var(--bs-body-color);
        }

        .dt-filter .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100%;
            top: 0;
            right: 0.25rem;
        }
    </style>

    @stack('after-styles')

    @livewireStyles
</head>

<body>

    <div id="global-loader">
        <div class="page-loader"></div>
    </div>

    <!-- Main Wrapper -->
    <div class="main-wrapper">

        <!-- Header -->
        @include('backend.includes.header')
        <!-- /Header -->

        <!-- Sidebar -->
        @include('backend.includes.sidebar')
        <!-- /Sidebar -->

        <!-- Page Wrapper -->
        <div class="page-wrapper vh-100 d-flex flex-column justify-content-between">
            <div class="content flex-fill h-100">

                @include('flash::message')
                @include('backend.includes.errors')

                @yield('breadcrumbs')

                <!-- Main content -->
                @yield('content')
                <!-- /Main content -->

            </div>
        </div>
        <!-- /Page Wrapper -->

    </div>
    <!-- /Main Wrapper -->

    <!-- jQuery — loaded first, others depend on it -->
    <script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>

    <!-- Bootstrap Bundle JS -->
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Slimscroll JS -->
    <script src="{{ asset('assets/js/jquery.slimscroll.min.js') }}"></script>

    @stack('after-scripts')

    <!-- VIBES Main Script -->
    <script src="{{ asset('assets/js/script.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // Initialize tooltips
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
                new bootstrap.Tooltip(el);
            });
        });

        // Turn <a data-method="DELETE|PUT|PATCH"> links into real (method-spoofed)
        // POST form submissions. The app-backend.js bundle that used to do this
        // (resources/js/laravel.js) is not loaded on backend pages, so without
        // this the Delete/Restore links just GET the URL and silently do nothing.
        // Delegated on document so links rendered later (datatables) also work.
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[data-method]');
            if (!link) return;

            var method = (link.getAttribute('data-method') || '').toUpperCase();
            if (['PUT', 'PATCH', 'DELETE'].indexOf(method) === -1) return;

            e.preventDefault();

            var confirmMsg = link.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) return;

            var meta = document.querySelector('meta[name="csrf-token"]');
            var token = link.getAttribute('data-token') || (meta && meta.getAttribute('content')) || '';

            var form = document.createElement('form');
            form.method = 'POST';
            form.action = link.getAttribute('href');
            form.style.display = 'none';
            form.insertAdjacentHTML('beforeend',
                '<input type="hidden" name="_method" value="' + method + '">' +
                '<input type="hidden" name="_token" value="' + token + '">'
            );
            document.body.appendChild(form);
            form.submit();
        });
    </script>

    @livewireScripts

    {{-- Global loading bar for any Livewire request (actions, wire:model, navigate). --}}
    @include('partials.livewire-loader')

</body>
</html>
