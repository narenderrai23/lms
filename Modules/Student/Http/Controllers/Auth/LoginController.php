<?php

namespace Modules\Student\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesOtpLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Student\Models\Student;

class LoginController extends Controller
{
    use HandlesOtpLogin;

    protected string $guard = 'student';

    /**
     * Students sign in with a one-time code only — this guard has no password
     * login. The `student.login` route name is kept because PanelRedirector and
     * the public site link to it; it simply forwards to the OTP screen.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route($this->getOtpRequestRouteName());
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate('student|' . Str::lower($request->string('email')) . '|' . $request->ip());
    }

    protected function findUserByEmail(string $email): ?Student
    {
        return Student::where('email', $email)->first();
    }

    protected function findUserByMobile(string $mobile): ?Student
    {
        return Student::where('mobile', $mobile)->first();
    }


    protected function getRouteNamePrefix(): string
    {
        return 'student';
    }

    protected function getAuthViewPrefix(): string
    {
        return 'student::auth.';
    }
}
