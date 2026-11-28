<?php

namespace Modules\Student\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\EndsPanelSession;
use App\Support\PanelRedirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LogoutController extends Controller
{
    use EndsPanelSession;

    public function __invoke(Request $request, PanelRedirector $redirector): RedirectResponse
    {
        $this->endPanelSession($request, 'student');

        return redirect($redirector->loginUrlForGuard('student'));
    }
}
