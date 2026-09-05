<?php

namespace App\Http\Controllers\Concerns;

use App\Support\DeviceSessions;
use App\Support\PanelRedirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Shared "Logged In Devices" actions for any guard, backed by the Redis device
 * index (App\Support\DeviceSessions).
 *
 * A consuming controller supplies its guard and the route names used by the
 * view via the abstract hooks below: list active devices, and confirmed remote
 * sign-out of other devices / all devices.
 *
 * Confirmation depends on the guard. Only `web` (admin) stores a password;
 * students, trainers and centers have no password column, so they confirm with
 * an emailed one-time code instead (ConfirmsWithEmailOtp). The branch is on the
 * account actually having a password, not on a hardcoded guard list.
 */
trait ManagesDeviceSessions
{
    use ConfirmsWithEmailOtp;

    abstract protected function deviceGuard(): string;

    /** Route name for the devices index (GET). */
    abstract protected function devicesIndexRoute(): string;

    /** Route name for "log out other devices" (POST). */
    abstract protected function devicesLogoutOthersRoute(): string;

    /** Route name for "log out all devices" (POST). */
    abstract protected function devicesLogoutAllRoute(): string;

    /** Blade view used to render the list. */
    abstract protected function devicesView(): string;

    /**
     * Route name for "email me a code" (POST), used by guards that confirm with
     * an OTP. Null for password-confirming guards, which need no such route.
     */
    protected function devicesSendOtpRoute(): ?string
    {
        return null;
    }

    public function index(Request $request, DeviceSessions $devices): View
    {
        return view($this->devicesView(), [
            'sessions'                => $devices->forCurrentUser($request, $this->deviceGuard()),
            'sessionDriver'           => config('session.driver'),
            'logoutOthersRouteName'   => $this->devicesLogoutOthersRoute(),
            'logoutAllRouteName'      => $this->devicesLogoutAllRoute(),
            'sendOtpRouteName'        => $this->devicesSendOtpRoute(),
            // Drives which confirmation UI the view renders.
            'confirmsWithPassword'    => (bool) Auth::guard($this->deviceGuard())->user()?->getAuthPassword(),
        ]);
    }

    public function logoutOthers(Request $request, DeviceSessions $devices): RedirectResponse
    {
        $guard = $this->deviceGuard();
        $user = Auth::guard($guard)->user();

        if (! $user) {
            return back();
        }

        if ($user->getAuthPassword()) {
            $request->validate(['password' => ['required', 'string']]);

            if (! Hash::check($request->password, $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'password' => __('This password does not match our records.'),
                ]);
            }

            // Rotates the stored hash so anything mid-request is killed too.
            Auth::guard($guard)->logoutOtherDevices($request->password);
        } else {
            $this->verifyOtp($request, $user); // throws on invalid/expired
        }

        $devices->forgetOthers($guard, $user->getAuthIdentifier(), $request);

        return back()->with('flash_success', __('You have been logged out of your other devices.'));
    }

    public function logoutAll(Request $request, DeviceSessions $devices, PanelRedirector $redirector): RedirectResponse
    {
        $guard = $this->deviceGuard();
        $user = Auth::guard($guard)->user();

        if ($user && $user->getAuthPassword()) {
            $request->validateWithBag('logoutAll', ['password' => ['required', 'string']]);

            if (! Hash::check($request->password, $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'password' => __('This password does not match our records.'),
                ])->errorBag('logoutAll');
            }
        } elseif ($user) {
            $this->verifyOtp($request, $user, 'logoutAll'); // throws on invalid/expired
        }

        if ($user) {
            $devices->forgetAll($guard, $user->getAuthIdentifier());
        }

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($redirector->loginUrlForGuard($guard))
            ->with('flash_success', __('You have been logged out of all devices.'));
    }
}
