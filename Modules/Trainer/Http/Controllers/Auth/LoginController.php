<?php

namespace Modules\Trainer\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesOtpLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Trainer\Models\Trainer;

class LoginController extends Controller
{
    use HandlesOtpLogin;

    protected string $guard = 'trainer';

    /**
     * Trainers sign in with a one-time code only — this guard has no password
     * login. The `trainer.login` route name is kept because PanelRedirector and
     * the public site link to it; it simply forwards to the OTP screen.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route($this->getOtpRequestRouteName());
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
        return 'trainer::auth.';
    }
}
