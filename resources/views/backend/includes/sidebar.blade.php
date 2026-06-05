<?php
use App\Support\SidebarMenu;

// Resolve the active user across panels: admin (web) first, then student.
$user        = auth()->user() ?? auth('student')->user();
$unreadCount = optional($user?->unreadNotifications)->count() ?? 0;

// Role label — only admin/web users have the HasRoles trait; students do not.
$userRoleLabel = ($user && method_exists($user, 'getRoleNames'))
    ? ($user->getRoleNames()->first() ?? __('User'))
    : __('Student');

// Centralized, permission- and route-filtered menu tree for the active panel.
$menu = SidebarMenu::for();
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <a href="{{ route('backend.home') }}" class="logo logo-normal">
            <img src="{{ asset('img/logo-with-text-dark.png') }}" alt="{{ app_name() }}" width="100">
        </a>
        <a href="{{ route('backend.home') }}" class="logo-small">
            <img src="{{ asset('img/logo-square.jpg') }}" alt="{{ app_name() }}" >
        </a>
        <a href="{{ route('backend.home') }}" class="dark-logo">
            <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ app_name() }}"  width="100">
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
            <div class="me-3 notification-item">
                <a href="{{ route('backend.notifications.index') }}"
                   class="btn btn-menubar position-relative me-1">
                    <i class="ti ti-bell"></i>
                    @if ($unreadCount > 0)
                        <span class="notification-status-dot"></span>
                    @endif
                </a>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="sidebar-inner slimscroll">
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
                                // Wildcard pattern for active-state matching (e.g. backend.courses.*).
                                $pattern = isset($item['route'])
                                    ? \Illuminate\Support\Str::beforeLast($item['route'], '.') . '.*'
                                    : null;
                            @endphp

                            @if ($hasChildren)
                                @php
                                    $childPatterns = collect($item['submenu'])
                                        ->pluck('route')
                                        ->filter()
                                        ->map(fn ($r) => \Illuminate\Support\Str::beforeLast($r, '.') . '.*')
                                        ->all();
                                    $open = SidebarMenu::isActive(...$childPatterns);
                                @endphp
                                <li class="submenu {{ $open ? 'active' : '' }}">
                                    <a href="javascript:void(0);">
                                        <i class="{{ SidebarMenu::icon($item['icon'] ?? null) }}"></i>
                                        <span>{{ __($item['title']) }}</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        @foreach ($item['submenu'] as $child)
                                            @php
                                                $childPattern = \Illuminate\Support\Str::beforeLast($child['route'], '.') . '.*';
                                                $childHref = route($child['route']);
                                                if (! empty($child['fragment'])) {
                                                    $childHref .= '#' . $child['fragment'];
                                                }
                                            @endphp
                                            <li class="{{ SidebarMenu::isActive($childPattern) ? 'active' : '' }}">
                                                <a href="{{ $childHref }}">
                                                    <i class="{{ SidebarMenu::icon($child['icon'] ?? null) }}"></i>{{ __($child['title']) }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li class="{{ SidebarMenu::isActive($pattern) ? 'active' : '' }}">
                                    <a href="{{ route($item['route']) }}">
                                        <i class="{{ SidebarMenu::icon($item['icon'] ?? null) }}"></i>
                                        <span>{{ __($item['title']) }}</span>
                                        @if (($item['route'] ?? null) === 'backend.notifications.index' && $unreadCount > 0)
                                            <span class="badge badge-danger fs-10 fw-medium text-white p-1">
                                                {{ $unreadCount }}
                                            </span>
                                        @endif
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
