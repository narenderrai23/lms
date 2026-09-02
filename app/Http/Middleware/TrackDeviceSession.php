<?php

namespace App\Http\Middleware;

use App\Support\DeviceSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the Redis device index ("Logged In Devices") in sync with the
 * CURRENT session id for whichever panel guard is authenticated.
 *
 * Why middleware instead of only the Login event: login flows call
 * $request->session()->regenerate() right after authentication, which rotates
 * the session id. Recording at Login-event time stores the pre-rotation id,
 * which then points at a session that no longer exists and gets pruned — so the
 * device never appears. Running here, after the request's session id is final,
 * records the right id and self-heals on the post-login redirect.
 *
 * Cheap: one Redis HEXISTS plus an occasional HSET per authenticated request.
 */
class TrackDeviceSession
{
    /** Guards checked. A session may be authenticated on more than one. */
    protected array $guards = ['web', 'student', 'trainer', 'center'];

    public function __construct(protected DeviceSessions $devices)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (config('session.driver') === 'redis' && $request->hasSession()) {
            foreach ($this->guards as $guard) {
                $user = Auth::guard($guard)->user();

                if ($user !== null) {
                    // No break: one session can hold several panel logins (a
                    // trainer who opened a student's account from their roster
                    // is signed in on both). Stopping at the first would leave
                    // the other guard's device entry to go stale and be pruned,
                    // dropping it off that panel's "Logged In Devices" list.
                    $this->devices->ensure($guard, $user->getAuthIdentifier(), $request);
                }
            }
        }

        return $next($request);
    }
}
