<?php

namespace Modules\Student\Http\Controllers\Portal;

use App\Support\DeviceSessions;
use App\Support\PanelRedirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Logged In Devices" — lets a student see every active session for their
 * account and remotely sign out the others (password-confirmed).
 *
 * Backed by the Redis device index (App\Support\DeviceSessions), so it works
 * with SESSION_DRIVER=redis.
 */
class LoggedInDevicesController extends Controller
{
    protected string $guard = 'student';

    public function __construct(protected DeviceSessions $devices)
    {
    }

    public function index(Request $request): View
    {
        return view('student::portal.devices.index', [
            'sessions'      => $this->devices->forCurrentUser($request, $this->guard),
            'sessionDriver' => config('session.driver'),
        ]);
    }

    /**
     * Log the student out of every session except the current one. Confirms the
     * password, deletes the other Redis sessions + index entries, and rotates
     * the guard password hash so anything mid-request is killed too.
     */
    public function logoutOthers(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = Auth::guard($this->guard)->user();

        if (! $user || ! Hash::check($request->password, $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('This password does not match our records.'),
            ]);
        }

        Auth::guard($this->guard)->logoutOtherDevices($request->password);

        $this->devices->forgetOthers($this->guard, $user->getAuthIdentifier(), $request);

        return back()->with('flash_success', __('You have been logged out of your other devices.'));
    }

    /**
     * Log the student out of EVERY device, including this one.
     */
    public function logoutAll(Request $request, PanelRedirector $redirector): RedirectResponse
    {
        $request->validateWithBag('logoutAll', [
            'password' => ['required', 'string'],
        ]);

        $user = Auth::guard($this->guard)->user();

        if (! $user || ! Hash::check($request->password, $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => __('This password does not match our records.'),
            ])->errorBag('logoutAll');
        }

        $this->devices->forgetAll($this->guard, $user->getAuthIdentifier());

        Auth::guard($this->guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($redirector->loginUrlForGuard($this->guard))
            ->with('flash_success', __('You have been logged out of all devices.'));
    }
}
