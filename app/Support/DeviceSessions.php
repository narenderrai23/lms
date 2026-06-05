<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;

/**
 * Redis-backed "Logged In Devices" registry for every auth guard.
 *
 * Why this exists: the app runs SESSION_DRIVER=redis, where each session is an
 * opaque key/value blob with no index by user — you cannot ask Redis "which
 * sessions belong to student #59?". This class keeps that index explicitly.
 *
 * For each successful login we add the session to a per-user Redis HASH:
 *
 *     devices:{guard}:{userId}   (HASH)
 *       field = session id
 *       value = JSON { ip, user_agent, login_at, last_active }
 *
 * The index lives on the SAME redis connection as the sessions themselves
 * (the dedicated `sessions` DB), and listing always cross-checks that the
 * underlying session key still exists — so a logged-out or expired session is
 * pruned from the list automatically and can never be shown as "active".
 *
 * Security notes:
 *  - The index only ever stores a session id + IP + user agent — never the
 *    session payload or any credential.
 *  - "Log out other devices" deletes the real session keys in Redis, which
 *    actually terminates those sessions on their next request; it does not just
 *    hide them from the list.
 */
class DeviceSessions
{
    /**
     * Redis connection that backs the session store. Reusing it guarantees the
     * device index shares the sessions' lifecycle and prefix.
     */
    protected function store()
    {
        return Redis::connection(config('session.connection') ?: 'default');
    }

    protected function indexKey(string $guard, int|string $userId): string
    {
        return sprintf('devices:%s:%s', $guard, $userId);
    }

    /**
     * Record (or refresh) the current device for a freshly authenticated user.
     * Called from the framework Login listener, so it covers every guard and
     * both password and OTP sign-in.
     */
    public function record(string $guard, int|string $userId, Request $request): void
    {
        if (config('session.driver') !== 'redis') {
            return;
        }

        $sessionId = $request->session()->getId();

        if ($sessionId === '') {
            return;
        }

        $payload = json_encode([
            'ip'          => $request->ip(),
            'user_agent'  => (string) $request->userAgent(),
            'login_at'    => Carbon::now()->getTimestamp(),
            'last_active' => Carbon::now()->getTimestamp(),
        ]);

        $key = $this->indexKey($guard, $userId);
        $store = $this->store();

        $store->hset($key, $sessionId, $payload);

        // Sliding expiry: the index never outlives the longest possible session.
        // (+1 day headroom so a still-active session is never orphaned early.)
        $store->expire($key, (config('session.lifetime', 120) * 60) + 86400);
    }

    /**
     * Touch the current device's last_active stamp. Optional; safe to call on
     * each request if you wire it into middleware.
     */
    public function touch(string $guard, int|string $userId, Request $request): void
    {
        if (config('session.driver') !== 'redis') {
            return;
        }

        $key = $this->indexKey($guard, $userId);
        $sessionId = $request->session()->getId();
        $store = $this->store();

        $raw = $store->hget($key, $sessionId);

        if (! $raw) {
            return;
        }

        $data = json_decode($raw, true) ?: [];
        $data['last_active'] = Carbon::now()->getTimestamp();

        $store->hset($key, $sessionId, json_encode($data));
    }

    /**
     * Ensure the current request's session is in the device index, recording it
     * if absent and refreshing last_active if present.
     *
     * This is the safe per-request entry point used by middleware: it always
     * keys off the CURRENT (final) session id, so it survives the
     * session()->regenerate() that login flows perform right after the Login
     * event fires — the case where recording at login time would otherwise
     * store a stale, already-rotated session id.
     */
    public function ensure(string $guard, int|string $userId, Request $request): void
    {
        if (config('session.driver') !== 'redis') {
            return;
        }

        $sessionId = $request->session()->getId();

        if ($sessionId === '') {
            return;
        }

        $key = $this->indexKey($guard, $userId);
        $store = $this->store();

        if ($store->hexists($key, $sessionId)) {
            $this->touch($guard, $userId, $request);

            return;
        }

        $this->record($guard, $userId, $request);
    }

    /**
     * Active devices for the given guard's authenticated user.
     *
     * Prunes any index entry whose underlying session key has gone (logged out
     * or expired), so the returned list is always truthful.
     *
     * @return Collection<int, object> id, ip_address, is_current_device,
     *   last_active (Carbon), agent (raw UA), device (parsed UA array)
     */
    public function forUser(string $guard, int|string $userId, Request $request): Collection
    {
        if (config('session.driver') !== 'redis') {
            return collect();
        }

        $currentId = $request->session()->getId();

        // Make sure the device viewing this page is in the index. On a fresh
        // login the current session's Redis key isn't flushed until the END of
        // the request, so without this the current browser could be absent or
        // pruned from its own list (the "shows one fewer" off-by-one).
        $this->ensure($guard, $userId, $request);

        $key = $this->indexKey($guard, $userId);
        $store = $this->store();
        $entries = $store->hgetall($key) ?: [];

        $stale = [];

        $devices = collect($entries)->map(function ($raw, $sessionId) use ($store, $currentId, &$stale) {
            // The current session is live by definition (this very request is
            // authenticated on it), even if Laravel hasn't persisted its key to
            // Redis yet — so never prune or hide it.
            if ($sessionId !== $currentId && ! $store->exists($sessionId)) {
                $stale[] = $sessionId;

                return null;
            }

            $data = json_decode($raw, true) ?: [];
            $agent = $data['user_agent'] ?? '';

            return (object) [
                'id'                => $sessionId,
                'ip_address'        => $data['ip'] ?? null,
                'is_current_device' => $sessionId === $currentId,
                'last_active'       => Carbon::createFromTimestamp($data['last_active'] ?? $data['login_at'] ?? Carbon::now()->getTimestamp()),
                'agent'             => $agent,
                'device'            => $this->parseAgent($agent),
            ];
        })->filter()->values();

        // Drop dead entries from the index so it stays compact.
        if (! empty($stale)) {
            $store->hdel($key, ...$stale);
        }

        // Current device first, then most-recently-active.
        return $devices->sortByDesc(fn ($d) => [$d->is_current_device ? 1 : 0, $d->last_active->getTimestamp()])
            ->values();
    }

    /**
     * Terminate every session for this user EXCEPT the current one: delete the
     * real session keys in Redis and prune the index. Returns the count removed.
     *
     * The caller is still responsible for rotating the guard password hash
     * (Auth::guard()->logoutOtherDevices()) so anything mid-request is killed too.
     */
    public function forgetOthers(string $guard, int|string $userId, Request $request): int
    {
        if (config('session.driver') !== 'redis') {
            return 0;
        }

        $key = $this->indexKey($guard, $userId);
        $store = $this->store();
        $currentId = $request->session()->getId();

        $others = array_values(array_filter(
            array_keys($store->hgetall($key) ?: []),
            fn ($sessionId) => $sessionId !== $currentId
        ));

        if (empty($others)) {
            return 0;
        }

        // Kill the underlying sessions, then their index entries.
        $store->del(...$others);
        $store->hdel($key, ...$others);

        return count($others);
    }

    /**
     * Terminate ALL sessions for this user, including the current one, and drop
     * the whole index. Returns the count removed.
     */
    public function forgetAll(string $guard, int|string $userId): int
    {
        if (config('session.driver') !== 'redis') {
            return 0;
        }

        $key = $this->indexKey($guard, $userId);
        $store = $this->store();

        $ids = array_keys($store->hgetall($key) ?: []);

        if (! empty($ids)) {
            $store->del(...$ids);
        }

        $store->del($key);

        return count($ids);
    }

    /**
     * Convenience: resolve the authenticated user for a guard and list devices.
     */
    public function forCurrentUser(Request $request, string $guard): Collection
    {
        $user = Auth::guard($guard)->user();

        if (! $user) {
            return collect();
        }

        return $this->forUser($guard, $user->getAuthIdentifier(), $request);
    }

    /**
     * Lightweight user-agent parser — avoids pulling in an extra dependency.
     */
    protected function parseAgent(string $ua): array
    {
        $browser = 'Unknown browser';
        foreach ([
            'Edg'     => 'Edge',
            'OPR'     => 'Opera',
            'Opera'   => 'Opera',
            'Chrome'  => 'Chrome',
            'Firefox' => 'Firefox',
            'Safari'  => 'Safari',
            'MSIE'    => 'Internet Explorer',
            'Trident' => 'Internet Explorer',
        ] as $needle => $label) {
            if (stripos($ua, $needle) !== false) {
                $browser = $label;
                break;
            }
        }

        $platform = 'Unknown OS';
        foreach ([
            'Windows NT 10' => 'Windows 10/11',
            'Windows'       => 'Windows',
            'iPhone'        => 'iOS',
            'iPad'          => 'iPadOS',
            'Macintosh'     => 'macOS',
            'Mac OS X'      => 'macOS',
            'Android'       => 'Android',
            'Linux'         => 'Linux',
        ] as $needle => $label) {
            if (stripos($ua, $needle) !== false) {
                $platform = $label;
                break;
            }
        }

        $isMobile = (bool) preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $ua);

        return [
            'browser'   => $browser,
            'platform'  => $platform,
            'is_mobile' => $isMobile,
            'icon'      => $isMobile ? 'ti ti-device-mobile' : 'ti ti-device-desktop',
        ];
    }
}
