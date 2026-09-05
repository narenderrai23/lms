<?php
use App\Support\SidebarMenu;

// Resolve the active user from the panel this URL belongs to. Several panel
// guards can share one browser session, so the guard cannot be picked by a
// fixed order here — see SidebarMenu::activeGuard().
$activeGuard = SidebarMenu::activeGuard();
$user        = $activeGuard ? auth($activeGuard)->user() : null;

// Role label — only admin/web users have the HasRoles trait; portal users fall
// back to the name of their own panel.
$userRoleLabel = ($user && method_exists($user, 'getRoleNames'))
    ? ($user->getRoleNames()->first() ?? __('User'))
    : __(ucfirst($activeGuard ?? 'user'));

$avatar = $user && ! empty($user->avatar) ? asset($user->avatar) : asset('img/default-avatar.jpg');

// Permission- and route-filtered menu for the active panel, already split into
// the titled groups this view renders as "menu-title" headings.
$sections = SidebarMenu::sections();
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <a href="{{ route('backend.home') }}" class="logo logo-normal">
            <img src="{{ asset('img/logo-with-text-dark.png') }}" alt="{{ app_name() }}" width="200">
        </a>
        <a href="{{ route('backend.home') }}" class="logo-small">
            <img src="{{ asset('img/favicon.png') }}" alt="{{ app_name() }}">
        </a>
        <a href="{{ route('backend.home') }}" class="dark-logo">
            <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ app_name() }}" width="200">
        </a>
    </div>
    <!-- /Logo -->

    <!-- Modern Profile (shown by the "modern" layout) -->
    <div class="modern-profile p-3 pb-0">
        <div class="text-center rounded bg-light p-3 mb-4 user-profile">
            <div class="avatar avatar-lg online mb-3">
                <img src="{{ $avatar }}" alt="{{ $user?->name }}" class="img-fluid rounded-circle">
            </div>
            <h6 class="fs-12 fw-normal mb-1">{{ $user?->name }}</h6>
            <p class="fs-10">{{ $userRoleLabel }}</p>
        </div>
        <div class="sidebar-nav mb-3">
            <ul class="nav nav-tabs nav-tabs-solid nav-tabs-rounded nav-justified bg-transparent" role="tablist">
                <li class="nav-item"><a class="nav-link active border-0" href="#">{{ __('Menu') }}</a></li>
            </ul>
        </div>
    </div>

    <!-- Sidebar Header (shown by the "without header" layout) -->
    <div class="sidebar-header p-3 pb-0 pt-2">
        <div class="text-center rounded bg-light p-2 mb-4 sidebar-profile d-flex align-items-center">
            <div class="avatar avatar-md">
                <img src="{{ $avatar }}" alt="{{ $user?->name }}" class="img-fluid rounded-circle">
            </div>
            <div class="text-start sidebar-profile-info ms-2">
                <h6 class="fs-12 fw-normal mb-1">{{ $user?->name }}</h6>
                <p class="fs-10 mb-0">{{ $userRoleLabel }}</p>
            </div>
        </div>
        <div class="input-group input-group-flat d-inline-flex mb-4">
            <span class="input-icon-addon">
                <i class="ti ti-search"></i>
            </span>
            <input type="text" class="form-control" placeholder="{{ __('Search...') }}">
            <span class="input-group-text">
                <kbd>CTRL + /</kbd>
            </span>
        </div>
        <div class="d-flex align-items-center justify-content-between menu-item mb-3">
            <div class="me-3">
                <a href="{{ route('backend.home') }}" class="btn btn-menubar">
                    <i class="ti ti-layout-grid-remove"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="sidebar-inner slimscroll">
        <div id="sidebar-menu" class="sidebar-menu">
            <ul>

                {{--
                    Dynamic menu — rendered from App\Support\SidebarMenu.
                    Every item shown here has already passed two system checks:
                      • "Does this user have access?"  → Spatie permission gate
                      • "Does this page actually exist?" → Route::has()
                    so the markup below only deals with presentation.

                    Each group is a "menu-title" heading followed by a bare <li>
                    wrapping its own <ul>. That wrapper is what SmartHR's script.js
                    expects: on load it walks an active link's ancestors up to the
                    outermost <li> and clicks its first <a>, which would toggle an
                    open submenu shut if the group's items sat at the top level.
                --}}
                @foreach ($sections as $section)

                    <li class="menu-title"><span>{{ __($section['title']) }}</span></li>

                    <li>
                        <ul>
                            @foreach ($section['items'] as $item)
                                @include('backend.includes.sidebar_menu_item', ['item' => $item, 'depth' => 0])
                            @endforeach
                        </ul>
                    </li>

                @endforeach

            </ul>
        </div>
    </div>
    <!-- /Navigation -->

</div>
<!-- /Sidebar -->
