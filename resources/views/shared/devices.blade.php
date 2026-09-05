@extends('backend.layouts.app')

@section('title', __('Logged In Devices'))

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="mb-4">
                <h1 class="h3 fw-bold mb-1">{{ __('Logged In Devices') }}</h1>
                <p class="text-muted mb-0">
                    {{ __('Manage and log out your active sessions on other browsers and devices.') }}
                </p>
            </div>

            @if (session('flash_success'))
                <div class="alert alert-success">{{ session('flash_success') }}</div>
            @endif

            @if ($sessionDriver !== 'redis')
                <div class="alert alert-warning d-flex gap-2 align-items-start">
                    <i class="ti ti-alert-triangle"></i>
                    <div>
                        <div class="fw-semibold">{{ __('Device tracking is not enabled') }}</div>
                        <div class="small">{{ __('Set SESSION_DRIVER=redis to see your active devices here.') }}</div>
                    </div>
                </div>
            @endif

            {{-- Sessions list --}}
            <div class="card shadow-sm border-0 mb-4">
                <ul class="list-group list-group-flush">
                    @forelse ($sessions as $session)
                        <li class="list-group-item d-flex align-items-center gap-3 py-3">
                            <span class="d-grid place-items-center rounded-3 flex-shrink-0
                                         {{ $session->is_current_device ? 'bg-primary-subtle text-primary' : 'bg-light text-muted' }}"
                                  style="width:46px;height:46px;display:grid;place-items:center;">
                                <i class="{{ $session->device['icon'] }}"></i>
                            </span>

                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">
                                    {{ $session->device['platform'] }} · {{ $session->device['browser'] }}
                                </div>
                                <div class="small text-muted d-flex flex-wrap gap-3 mt-1">
                                    <span>
                                        <i class="ti ti-map-pin"></i>
                                        <span class="fw-medium">{{ __('IP') }}:</span>
                                        <span class="font-monospace">{{ $session->ip_address ?? __('Unknown IP') }}</span>
                                    </span>
                                    <span>
                                        <i class="ti ti-clock"></i>
                                        @if ($session->is_current_device)
                                            <span class="text-success fw-semibold">{{ __('This device') }}</span>
                                        @else
                                            {{ __('Last active') }} {{ $session->last_active->diffForHumans() }}
                                        @endif
                                    </span>
                                </div>
                            </div>

                            @if ($session->is_current_device)
                                <span class="badge bg-success-subtle text-success flex-shrink-0">{{ __('Current') }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-center py-5">
                            <i class="ti ti-devices display-5 text-muted-light"></i>
                            <h5 class="mt-3 mb-1">{{ __('No active sessions found') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Your active devices will appear here.') }}</p>
                        </li>
                    @endforelse
                </ul>
            </div>

            {{-- Log out actions --}}
            @if ($sessions->count() > 1)
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="fw-bold">{{ __('Log out other devices') }}</h5>
                        <p class="text-muted small">
                            {{ __('If needed, you may log out of all of your other browser sessions across all of your devices. Your current session will remain active.') }}
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#logoutOthersModal">
                                <i class="ti ti-logout"></i> {{ __('Log out other browser sessions') }}
                            </button>
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#logoutAllModal">
                                <i class="ti ti-power"></i> {{ __('Log out from all devices') }}
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Log out OTHER devices modal --}}
                <div class="modal fade" id="logoutOthersModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" action="{{ route($logoutOthersRouteName) }}" method="POST">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">{{ __('Log out other browser sessions') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                @if ($confirmsWithPassword)
                                    <p class="text-muted small">
                                        {{ __('Please enter your password to confirm you would like to log out of your other browser sessions across all of your devices.') }}
                                    </p>
                                    <input type="password" name="password" autocomplete="current-password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           placeholder="{{ __('Password') }}">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @else
                                    {{-- No password on this account (OTP-only guard): confirm with an emailed code. --}}
                                    <p class="text-muted small">
                                        {{ __('Your account signs in with a one-time code, so confirm this with a code sent to your email.') }}
                                    </p>
                                    <button type="button" class="btn btn-outline-secondary btn-sm mb-2 js-send-otp"
                                            data-url="{{ route($sendOtpRouteName) }}">
                                        <i class="ti ti-mail"></i> {{ __('Email me a code') }}
                                    </button>
                                    <div class="js-otp-status small text-muted mb-2"></div>
                                    <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code"
                                           class="form-control @error('otp') is-invalid @enderror"
                                           placeholder="{{ __('6-digit code') }}">
                                    @error('otp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="btn btn-danger">{{ __('Log out other sessions') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Log out ALL devices modal --}}
                <div class="modal fade" id="logoutAllModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" action="{{ route($logoutAllRouteName) }}" method="POST">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">{{ __('Log out from all devices') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                @if ($confirmsWithPassword)
                                    <p class="text-muted small">
                                        {{ __('This will sign you out everywhere, including this device. Enter your password to confirm.') }}
                                    </p>
                                    <input type="password" name="password" autocomplete="current-password"
                                           class="form-control @error('password', 'logoutAll') is-invalid @enderror"
                                           placeholder="{{ __('Password') }}">
                                    @error('password', 'logoutAll')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @else
                                    <p class="text-muted small">
                                        {{ __('This will sign you out everywhere, including this device. Confirm with a code sent to your email.') }}
                                    </p>
                                    <button type="button" class="btn btn-outline-secondary btn-sm mb-2 js-send-otp"
                                            data-url="{{ route($sendOtpRouteName) }}">
                                        <i class="ti ti-mail"></i> {{ __('Email me a code') }}
                                    </button>
                                    <div class="js-otp-status small text-muted mb-2"></div>
                                    <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code"
                                           class="form-control @error('otp', 'logoutAll') is-invalid @enderror"
                                           placeholder="{{ __('6-digit code') }}">
                                    @error('otp', 'logoutAll')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="btn btn-danger">{{ __('Log out everywhere') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($errors->default->has('password') || $errors->default->has('otp'))
                    @push('after-scripts')
                        <script>new bootstrap.Modal(document.getElementById('logoutOthersModal')).show();</script>
                    @endpush
                @endif
                @if ($errors->logoutAll->has('password') || $errors->logoutAll->has('otp'))
                    @push('after-scripts')
                        <script>new bootstrap.Modal(document.getElementById('logoutAllModal')).show();</script>
                    @endpush
                @endif

                @unless ($confirmsWithPassword)
                    @push('after-scripts')
                        <script>
                            // "Email me a code" — posts to the guard's send-otp route and
                            // reports the masked address (or the failure) inline.
                            document.querySelectorAll('.js-send-otp').forEach(function (btn) {
                                btn.addEventListener('click', function () {
                                    var status = btn.parentElement.querySelector('.js-otp-status');
                                    btn.disabled = true;
                                    status.className = 'js-otp-status small text-muted mb-2';
                                    status.textContent = @json(__('Sending…'));

                                    fetch(btn.dataset.url, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                            'Accept': 'application/json'
                                        }
                                    })
                                    .then(function (r) { return r.json().then(function (b) { return {ok: r.ok, body: b}; }); })
                                    .then(function (res) {
                                        status.textContent = res.body.message || '';
                                        status.className = 'js-otp-status small mb-2 ' + (res.ok ? 'text-success' : 'text-danger');
                                    })
                                    .catch(function () {
                                        status.textContent = @json(__('Could not send the code right now. Please try again later.'));
                                        status.className = 'js-otp-status small text-danger mb-2';
                                    })
                                    .finally(function () { btn.disabled = false; });
                                });
                            });
                        </script>
                    @endpush
                @endunless
            @endif

        </div>
    </div>
</div>
@endsection
