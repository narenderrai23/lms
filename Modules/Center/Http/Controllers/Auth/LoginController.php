<?php

namespace Modules\Center\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesOtpLogin;
use App\Support\PanelRedirector;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Center\Models\Center;

class LoginController extends Controller
{
    use HandlesOtpLogin;

    protected string $guard = 'center';

    public function create(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfPasswordLoginDisabled()) {
            return $redirect;
        }

        return view('center::auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensurePasswordLoginEnabled();

        $this->ensureIsNotRateLimited($request);

        if (! Auth::guard($this->guard)->attempt(
            ['email' => $request->email, 'password' => $request->password, 'status' => 1],
            $request->boolean('remember')
        )) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));
        $request->session()->regenerate();

        return redirect(app(PanelRedirector::class)->intendedUrlForGuard($this->guard));
    }

    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate('center|' . Str::lower($request->string('email')) . '|' . $request->ip());
    }

    protected function findUserByEmail(string $email): ?Center
    {
        return Center::where('email', $email)->first();
    }

    protected function findUserByMobile(string $mobile): ?Center
    {
        // Primary mobile only: the OTP is sent to $user->mobile, so matching
        // mobile_alt would text the code to a different number than entered.
        return Center::where('mobile', $mobile)->first();
    }

    protected function getRouteNamePrefix(): string
    {
        return 'center';
    }

    protected function getAuthViewPrefix(): string
    {
        // Clinic-branded OTP pages live in the module; the admin guard keeps
        // using the generic `auth.` views.
        return 'center::auth.';
    }
}
