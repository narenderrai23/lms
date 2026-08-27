<?php

namespace Modules\Trainer\Http\Controllers\Auth;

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
use Modules\Trainer\Models\Trainer;

class LoginController extends Controller
{
    use HandlesOtpLogin;

    protected string $guard = 'trainer';

    public function create(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfPasswordLoginDisabled()) {
            return $redirect;
        }

        return view('trainer::auth.login');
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
        return Str::transliterate('trainer|' . Str::lower($request->string('email')) . '|' . $request->ip());
    }

    protected function findUserByEmail(string $email): ?Trainer
    {
        return Trainer::where('email', $email)->first();
    }

    protected function findUserByMobile(string $mobile): ?Trainer
    {
        return Trainer::where('mobile', $mobile)->first();
    }

    protected function getRouteNamePrefix(): string
    {
        return 'trainer';
    }

    protected function getAuthViewPrefix(): string
    {
        // Trainer-branded OTP pages live in the module; the admin and center
        // guards keep sharing the generic `auth.` views.
        return 'trainer::auth.';
    }
}
