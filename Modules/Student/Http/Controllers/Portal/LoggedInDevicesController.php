<?php

namespace Modules\Student\Http\Controllers\Portal;

use App\Http\Controllers\Concerns\ConfirmsWithEmailOtp;
use App\Support\DeviceSessions;
use App\Support\PanelRedirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * "Logged In Devices" — lets a student see every active session for their
 * account and remotely sign out the others.
 *
 * Students have no password (OTP-only guard), so every remote-logout is
 * confirmed with an emailed one-time code — see ConfirmsWithEmailOtp.
 *
 * Backed by the Redis device index (App\Support\DeviceSessions), so it works
 * with SESSION_DRIVER=redis.
 */
class LoggedInDevicesController extends Controller
{
    use ConfirmsWithEmailOtp;

    protected string $guard = 'student';

    /** Guard name for the shared OTP concern. */
    protected function deviceGuard(): string
    {
        return $this->guard;
    }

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
     * Log the student out of every session except the current one. Confirms
     * with the emailed code, then deletes the other Redis sessions and their
     * index entries.
     */
    public function logoutOthers(Request $request): RedirectResponse
    {
        $user = Auth::guard($this->guard)->user();

        if (! $user) {
            return back();
        }

        $this->verifyOtp($request, $user); // throws on invalid/expired

        $this->devices->forgetOthers($this->guard, $user->getAuthIdentifier(), $request);

        return back()->with('flash_success', __('You have been logged out of your other devices.'));
    }

    /**
     * Log the student out of EVERY device, including this one.
     */
    public function logoutAll(Request $request, PanelRedirector $redirector): RedirectResponse
    {
        $user = Auth::guard($this->guard)->user();

        if ($user) {
            $this->verifyOtp($request, $user, 'logoutAll'); // throws on invalid/expired
        }

        if ($user) {
            $this->devices->forgetAll($this->guard, $user->getAuthIdentifier());
        }

        Auth::guard($this->guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($redirector->loginUrlForGuard($this->guard))
            ->with('flash_success', __('You have been logged out of all devices.'));
    }
}
