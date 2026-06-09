<?php

namespace Modules\Student\Http\Controllers\Portal;

use App\Support\DeviceSessions;
use App\Support\PanelRedirector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
        $user = Auth::guard($this->guard)->user();

        if (! $user) {
            return back();
        }

        // Confirmation differs by account type:
        //  • has a password  → confirm with the password
        //  • no password set → confirm with an emailed OTP (passwords are optional)
        if ($user->getAuthPassword()) {
            $request->validate([
                'password' => ['required', 'string'],
            ]);

            if (! Hash::check($request->password, $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'password' => __('This password does not match our records.'),
                ]);
            }

            Auth::guard($this->guard)->logoutOtherDevices($request->password);
        } else {
            $this->verifyOtp($request, $user); // throws on invalid/expired
        }

        $this->devices->forgetOthers($this->guard, $user->getAuthIdentifier(), $request);

        return back()->with('flash_success', __('You have been logged out of your other devices.'));
    }

    /**
     * Log the student out of EVERY device, including this one.
     */
    public function logoutAll(Request $request, PanelRedirector $redirector): RedirectResponse
    {
        $user = Auth::guard($this->guard)->user();

        // Confirm with password when set, otherwise with an emailed OTP.
        if ($user && $user->getAuthPassword()) {
            $request->validateWithBag('logoutAll', [
                'password' => ['required', 'string'],
            ]);

            if (! Hash::check($request->password, $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'password' => __('This password does not match our records.'),
                ])->errorBag('logoutAll');
            }
        } elseif ($user) {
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

    /**
     * Generate a one-time code and email it to the student. Used to confirm a
     * remote-logout action when the account has no password to confirm with.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $user = Auth::guard($this->guard)->user();

        if (! $user) {
            return response()->json(['message' => __('Unauthenticated.')], 401);
        }

        if (empty($user->email)) {
            return response()->json(['message' => __('No email is on file for your account.')], 422);
        }

        $code = (string) random_int(100000, 999999);

        // Store hashed, short-lived, server-side — never trust a client copy.
        Cache::put($this->otpCacheKey($user), Hash::make($code), now()->addMinutes(10));

        try {
            Mail::raw(
                __('Your verification code is :code. It expires in 10 minutes. If you did not request this, you can ignore this email.', ['code' => $code]),
                fn ($message) => $message->to($user->email)->subject(__('Your verification code'))
            );
        } catch (\Throwable $e) {
            Log::warning("Logout OTP email failed for student {$user->getAuthIdentifier()}: ".$e->getMessage());

            return response()->json(['message' => __('Could not send the code right now. Please try again later.')], 500);
        }

        return response()->json([
            'message' => __('A verification code has been sent to :email.', ['email' => $this->maskEmail($user->email)]),
        ]);
    }

    /**
     * Validate the submitted OTP for the given user, throwing a ValidationException
     * (in the given error bag) when it is missing, wrong, or expired. Consumes the
     * code on success so it can't be replayed.
     */
    protected function verifyOtp(Request $request, $user, string $bag = 'default'): void
    {
        $request->validateWithBag($bag, [
            'otp' => ['required', 'string'],
        ]);

        $hashed = Cache::get($this->otpCacheKey($user));

        if (! $hashed || ! Hash::check((string) $request->input('otp'), $hashed)) {
            throw ValidationException::withMessages([
                'otp' => __('Invalid or expired verification code.'),
            ])->errorBag($bag);
        }

        Cache::forget($this->otpCacheKey($user));
    }

    /**
     * Cache key holding the hashed logout OTP for a user.
     */
    protected function otpCacheKey($user): string
    {
        return "student_logout_otp:{$user->getAuthIdentifier()}";
    }

    /**
     * Mask an email for display, e.g. "jo***@example.com".
     */
    protected function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible.str_repeat('*', max(1, mb_strlen($name) - mb_strlen($visible))).'@'.$domain;
    }
}
