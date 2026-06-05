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
 * view via the abstract hooks below. The flows are identical to the student
 * portal feature: list active devices, and password-confirmed remote sign-out
 * of other devices / all devices.
 */
trait ManagesDeviceSessions
{
    abstract protected function deviceGuard(): string;

    /** Route name for the devices index (GET). */
    abstract protected function devicesIndexRoute(): string;

    /** Route name for "log out other devices" (POST). */
    abstract protected function devicesLogoutOthersRoute(): string;

    /** Route name for "log out all devices" (POST). */
    abstract protected function devicesLogoutAllRoute(): string;

    /** Blade view used to render the list. */
    abstract protected function devicesView(): string;

    public function index(Request $request, DeviceSessions $devices): View
    {
        return view($this->devicesView(), [
            'sessions'                => $devices->forCurrentUser($request, $this->deviceGuard()),
            'sessionDriver'           => config('session.driver'),
            'logoutOthersRouteName'   => $this->devicesLogoutOthersRoute(),
            'logoutAllRouteName'      => $this->devicesLogoutAllRoute(),
        ]);
    }

    public function logoutOthers(Request $request, DeviceSessions $devices): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $guard = $this->deviceGuard();
        $user = Auth::guard($guard)->user();

        if (! $user || ! Hash::check($request->password, $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('This password does not match our records.'),
            ]);
        }

        Auth::guard($guard)->logoutOtherDevices($request->password);

        $devices->forgetOthers($guard, $user->getAuthIdentifier(), $request);

        return back()->with('flash_success', __('You have been logged out of your other devices.'));
    }

    public function logoutAll(Request $request, DeviceSessions $devices, PanelRedirector $redirector): RedirectResponse
    {
        $request->validateWithBag('logoutAll', ['password' => ['required', 'string']]);

        $guard = $this->deviceGuard();
        $user = Auth::guard($guard)->user();

        if (! $user || ! Hash::check($request->password, $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('This password does not match our records.'),
            ])->errorBag('logoutAll');
        }

        $devices->forgetAll($guard, $user->getAuthIdentifier());

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($redirector->loginUrlForGuard($guard))
            ->with('flash_success', __('You have been logged out of all devices.'));
    }
}
