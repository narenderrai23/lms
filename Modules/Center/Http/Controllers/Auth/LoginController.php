<?php

namespace Modules\Center\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesOtpLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Center\Models\Center;

class LoginController extends Controller
{
    use HandlesOtpLogin;

    protected string $guard = 'center';

    /**
     * Centers sign in with a one-time code only — this guard has no password
     * login. The `center.login` route name is kept because PanelRedirector and
     * the public site link to it; it simply forwards to the OTP screen.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route($this->getOtpRequestRouteName());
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
        return 'center::auth.';
    }
}
