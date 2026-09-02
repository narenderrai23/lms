<?php

namespace App\Http\Controllers\Concerns;

use App\Support\PanelRedirector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs one panel guard out of a session that other panels may share.
 *
 * A browser session can hold more than one panel login at a time — a trainer
 * who opens a student's account from their roster is signed in on both the
 * `trainer` and `student` guards. Calling session()->invalidate() on logout
 * flushes the whole session, so logging out of the student account would drop
 * the trainer out of their own panel in the other tab, and vice versa.
 *
 * So: always drop the guard's own auth state, and only tear the session down
 * once nothing else is signed into it. Either way the session id is rotated, so
 * session fixation is still handled.
 */
trait EndsPanelSession
{
    protected function endPanelSession(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();

        foreach (app(PanelRedirector::class)->guards() as $other) {
            if ($other !== $guard && Auth::guard($other)->check()) {
                $request->session()->regenerate();
                $request->session()->regenerateToken();

                return;
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
