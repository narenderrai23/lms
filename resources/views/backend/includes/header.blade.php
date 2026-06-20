@php
    // Resolve the authenticated user from whichever guard is active.
    // Portal guards (student, trainer, center) don't have web-guard Users,
    // so we check each guard in priority order.
    $activeGuard = collect(['web', 'student', 'trainer', 'center'])
        ->first(fn ($g) => Auth::guard($g)->check());

    $authUser   = $activeGuard ? Auth::guard($activeGuard)->user() : null;
    $isWebUser  = $activeGuard === 'web';   // only web users have backend profile/notifications
    $avatar     = $authUser && !empty($authUser->avatar)
                    ? asset($authUser->avatar)
                    : asset('img/default-avatar.jpg');

    // Logout route per guard
    $logoutRoute = match($activeGuard) {
        'student' => 'student.logout',
        'trainer' => 'trainer.logout',
        'center'  => 'center.logout',
        default   => 'admin.logout',
    };
@endphp

<!-- Header -->
<div class="header">
    <div class="main-header">

        <div class="header-left">
            <a href="{{ route('backend.home') }}" class="logo">
                <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ app_name() }}" height="40">
            </a>
            <a href="{{ route('backend.home') }}" class="dark-logo">
                <img src="{{ asset('img/default_logo.jpg') }}" alt="{{ app_name() }}" height="40">
            </a>
        </div>

        <a id="mobile_btn" class="mobile_btn" href="#sidebar">
            <span class="bar-icon">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </a>

        <div class="header-user">
            <div class="nav user-menu nav-list">

                <div class="me-auto d-flex align-items-center" id="header-search">
                    <a id="toggle_btn" href="javascript:void(0);" class="btn btn-menubar me-2">
                        <i class="ti ti-arrow-bar-to-left"></i>
                    </a>
                    <!-- Search -->
                    <div class="input-group input-group-flat d-inline-flex me-2">
                        <input type="text" class="form-control" placeholder="{{ __('Search...') }}">
                        <span class="input-group-text">
                            <kbd>CTRL + /</kbd>
                        </span>
                    </div>
                    <!-- /Search -->
                </div>

                <div class="d-flex align-items-center">

                    <!-- Fullscreen -->
                    <div class="me-2">
                        <a href="#" class="btn btn-menubar btnFullscreen">
                            <i class="ti ti-maximize"></i>
                        </a>
                    </div>

                    <!-- Profile Dropdown -->
                    <div class="dropdown profile-dropdown">
                        <a href="javascript:void(0);"
                           class="dropdown-toggle d-flex align-items-center"
                           data-bs-toggle="dropdown">
                            <span class="avatar avatar-md online">
                                <img src="{{ $avatar }}" alt="{{ $authUser?->name }}"
                                     class="img-fluid rounded-circle">
                            </span>
                        </a>
                        <div class="dropdown-menu shadow-none">
                            <div class="card mb-0">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-lg me-2 avatar-rounded">
                                            <img src="{{ $avatar }}" alt="{{ $authUser?->name }}">
                                        </span>
                                        <div>
                                            <h5 class="mb-0">{{ $authUser?->name }}</h5>
                                            <p class="fs-12 fw-medium mb-0">{{ $authUser?->email }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    @if ($isWebUser)
                                    <a class="dropdown-item d-inline-flex align-items-center p-0 py-2"
                                       href="{{ route('backend.users.show', $authUser?->id) }}">
                                        <i class="ti ti-user-circle me-1"></i>{{ __('My Profile') }}
                                    </a>
                                    <a class="dropdown-item d-inline-flex align-items-center p-0 py-2"
                                       href="{{ route('backend.settings.index') }}">
                                        <i class="ti ti-settings me-1"></i>{{ __('Settings') }}
                                    </a>
                                    @else
                                    <p class="mb-0 text-muted small">
                                        <i class="ti ti-shield me-1"></i>
                                        {{ ucfirst($activeGuard) }} Portal
                                    </p>
                                    @endif
                                </div>
                                <div class="card-footer">
                                    <a class="dropdown-item d-inline-flex align-items-center p-0 py-2"
                                       href="{{ route($logoutRoute) }}"
                                       onclick="event.preventDefault(); document.getElementById('logout-form-h1').submit();">
                                        <i class="ti ti-login me-2"></i>{{ __('Logout') }}
                                    </a>
                                    <form id="logout-form-h1" action="{{ route($logoutRoute) }}"
                                          method="POST" style="display:none;">@csrf</form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="dropdown mobile-user-menu">
            <a href="javascript:void(0);" class="nav-link dropdown-toggle"
               data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ti ti-dots-vertical"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-end">
                @if ($isWebUser)
                <a class="dropdown-item" href="{{ route('backend.users.show', $authUser?->id) }}">
                    {{ __('My Profile') }}
                </a>
                <a class="dropdown-item" href="{{ route('backend.settings.index') }}">
                    {{ __('Settings') }}
                </a>
                @endif
                <a class="dropdown-item" href="{{ route($logoutRoute) }}"
                   onclick="event.preventDefault(); document.getElementById('logout-form-h1').submit();">
                    {{ __('Logout') }}
                </a>
            </div>
        </div>
        <!-- /Mobile Menu -->

    </div>
</div>
<!-- /Header -->
