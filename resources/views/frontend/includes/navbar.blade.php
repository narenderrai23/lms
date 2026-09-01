{{-- Sticky site header: logo, the single-page section navigation and the
     portal login links. On "/" the links are bare #fragments (the browser
     only scrolls; frontend.js highlights the section in view), on the legal
     pages they point back at the home page's sections. --}}
@use('App\Support\Frontend')

@php
    $onHome = request()->routeIs('frontend.index');
    $nav = [
        ['id' => 'home',    'label' => __('Home')],
        ['id' => 'courses', 'label' => __('Courses')],
        ['id' => 'about',   'label' => __('About')],
        ['id' => 'centers', 'label' => __('Centers')],
        ['id' => 'contact', 'label' => __('Contact')],
    ];
    $studentLoggedIn = auth('student')->check();
@endphp

<header class="fe-header">
    <nav class="navbar navbar-expand-lg fe-navbar" aria-label="{{ __('Main navigation') }}">
        <div class="container">
            <a class="navbar-brand" href="{{ route('frontend.index') }}">
                <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ config('app.name') }}">
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#feNav"
                    aria-controls="feNav" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                <i class="ti ti-menu-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="feNav">
                <ul class="navbar-nav mx-auto">
                    @foreach ($nav as $item)
                        <li class="nav-item">
                            <a class="nav-link {{ $onHome && $loop->first ? 'active' : '' }}" href="{{ Frontend::link($item['id']) }}">
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="fe-nav-actions d-flex flex-column flex-lg-row gap-2 align-items-lg-center">
                    @if ($studentLoggedIn)
                        <a href="{{ route('student.dashboard') }}" class="btn fe-btn-login">
                            <span class="fe-btn-login-icon"><i class="ti ti-layout-dashboard"></i></span>{{ __('My Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('student.login') }}" class="btn fe-btn-login">
                            <span class="fe-btn-login-icon"><i class="ti ti-login"></i></span>{{ __('Student Login') }}
                        </a>

                        <div class="dropdown">
                            <button class="btn fe-btn-outline dropdown-toggle w-100" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="ti ti-user-shield"></i>{{ __('Other portals') }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end fe-dropdown">
                                <li>
                                    <a class="dropdown-item" href="{{ route('trainer.login') }}">
                                        <i class="ti ti-chalkboard"></i>{{ __('Trainer Login') }}
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('center.login') }}">
                                        <i class="ti ti-building"></i>{{ __('Center Login') }}
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.login') }}">
                                        <i class="ti ti-shield-lock"></i>{{ __('Admin Login') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </nav>
</header>
