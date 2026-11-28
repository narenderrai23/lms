<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\EndsPanelSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    use EndsPanelSession;

    public function __invoke(Request $request): RedirectResponse
    {
        $this->endPanelSession($request, 'web');

        return redirect('/');
    }
}
