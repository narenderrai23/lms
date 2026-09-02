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

// Centralized, permission- and route-filtered menu tree for the active panel.
$menu = SidebarMenu::for();
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <a href="{{ route('backend.home') }}" class="logo logo-normal">
            <img src="{{ asset('img/logo-with-text-dark.png') }}" alt="{{ app_name() }}" width="200">
        </a>
        <a href="{{ route('backend.home') }}" class="logo-small">
            <img src="{{ asset('img/favicon.png') }}" alt="{{ app_name() }}" >
        </a>
        <a href="{{ route('backend.home') }}" class="dark-logo">
            <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ app_name() }}"  width="200">
        </a>
    </div>
    <!-- /Logo -->

    <!-- Modern Profile (shown in modern sidebar mode) -->
    <div class="modern-profile p-3 pb-0">
        <div class="text-center rounded bg-light p-3 mb-4 user-profile">
            <div class="avatar avatar-lg online mb-3">
                <img src="{{ $user ? asset($user->avatar) : asset('img/default-avatar.jpg') }}"
                     alt="{{ $user?->name }}" class="img-fluid rounded-circle">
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

    <!-- Sidebar Header (shown in default sidebar mode) -->
    <div class="sidebar-header p-3 pb-0 pt-2">
        <div class="text-center rounded bg-light p-2 mb-4 sidebar-profile d-flex align-items-center">
            <div class="avatar avatar-md">
                <img src="{{ $user ? asset($user->avatar) : asset('img/default-avatar.jpg') }}"
                     alt="{{ $user?->name }}" class="img-fluid rounded-circle">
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
    <div class="sidebar-inner slimscroll py-4">
        <div id="sidebar-menu" class="sidebar-menu">
            <ul>

                <li class="menu-title"><span>{{ __('MAIN MENU') }}</span></li>

                {{--
                    Dynamic menu — rendered from App\Support\SidebarMenu.
                    Every item shown here has already passed two system checks:
                      • "Does this user have access?"  → Spatie permission gate
                      • "Does this page actually exist?" → Route::has()
                    so the markup below only deals with presentation.
                --}}
                <li>
                    <ul>
                        @foreach ($menu as $item)
                            @php
                                $hasChildren = ! empty($item['submenu']);
                            @endphp

                            @if ($hasChildren)
                                @php
                                    // A parent is open when any one of its children is active.
                                    $childPatterns = collect($item['submenu'])
                                        ->flatMap(fn ($child) => SidebarMenu::activePatterns($child))
                                        ->all();
                                    $open = SidebarMenu::isActive(...$childPatterns);
                                @endphp
                                <li class="submenu {{ $open ? 'active' : '' }}">
                                    <a href="javascript:void(0);" class="{{ $open ? 'subdrop active' : '' }}">
                                        <i class="{{ SidebarMenu::icon($item['icon'] ?? null) }}"></i>
                                        <span>{{ __($item['title']) }}</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <ul @if ($open) style="display: block;" @endif>
                                        @foreach ($item['submenu'] as $child)
                                            @php
                                                $childHref = route($child['route']);
                                                if (! empty($child['fragment'])) {
                                                    $childHref .= '#' . $child['fragment'];
                                                }
                                                $childActive = SidebarMenu::isActive(...SidebarMenu::activePatterns($child));
                                            @endphp
                                            <li class="{{ $childActive ? 'active' : '' }}">
                                                <a href="{{ $childHref }}" class="{{ $childActive ? 'active' : '' }}">
                                                    <i class="{{ SidebarMenu::icon($child['icon'] ?? null) }}"></i>{{ __($child['title']) }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                @php $itemActive = SidebarMenu::isActive(...SidebarMenu::activePatterns($item)); @endphp
                                <li class="{{ $itemActive ? 'active' : '' }}">
                                    <a href="{{ route($item['route']) }}" class="{{ $itemActive ? 'active' : '' }}">
                                        <i class="{{ SidebarMenu::icon($item['icon'] ?? null) }}"></i>
                                        <span>{{ __($item['title']) }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </li>

            </ul>
        </div>
    </div>
    <!-- /Navigation -->

</div>
<!-- /Sidebar -->
