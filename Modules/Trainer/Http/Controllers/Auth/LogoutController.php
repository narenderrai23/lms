<?php

namespace Modules\Trainer\Http\Controllers\Auth;

use App\Support\PanelRedirector;
use App\Http\Controllers\Concerns\EndsPanelSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LogoutController extends Controller
{
    use EndsPanelSession;

    public function __invoke(Request $request, PanelRedirector $redirector): RedirectResponse
    {
        $this->endPanelSession($request, 'trainer');

        return redirect($redirector->loginUrlForGuard('trainer'));
    }
}
