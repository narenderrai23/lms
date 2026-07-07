<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Support\PanelRedirector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Admin-issued passwordless "magic link" login for the student, trainer and
 * center panels.
 *
 * generate() — an authenticated admin (gated by the generate_magic_link
 * permission) mints a time-limited *signed* URL pointing at login(). The admin's
 * own (web-guard) session is never touched; the URL is handed to / shared with
 * the target user.
 *
 * login() — whoever opens the signed URL while it is still valid is logged into
 * the matching guard. Laravel's `signed` middleware guarantees the link was
 * issued here and has not expired or been tampered with.
 */
class MagicLinkController extends Controller
{
    /** Minutes a freshly-minted link stays valid. */
    private const TTL_MINUTES = 15;

    /**
     * Panels an admin may issue magic links for. The admin (web) guard is
     * deliberately excluded — this is for impersonation-free passwordless access
     * to the front-facing panels only.
     */
    private const PANELS = [
        'student' => ['guard' => 'student', 'label' => 'Student'],
        'trainer' => ['guard' => 'trainer', 'label' => 'Trainer'],
        'center'  => ['guard' => 'center',  'label' => 'Center'],
    ];

    public function show(Request $request, string $type, int $id)
    {
        $panel = $this->panel($type);

        $token = (string) $request->query('token');

        $cached = Cache::get(self::tokenKey($token));

        if (! $cached ||
            ($cached['type'] ?? null) !== $type ||
            (int)($cached['id'] ?? 0) !== $id) {
            abort(403, 'This login link has already been used or has expired.');
        }

        $user = $this->resolveUser($panel['guard'], $id);

        if (! $user || (int)($user->status ?? 1) !== 1) {
            abort(403, 'This login link is no longer valid.');
        }

        return view('student::auth.magic-link', [
            'user'  => $user,
            'type'  => $type,
            'id'    => $id,
            'token' => $token,
        ]);
    }

    /**
     * Mint a signed magic-link URL for the given user and return it as JSON so
     * the admin UI can present a copyable link.
     */
    public function generate(string $type, int $id): JsonResponse
    {
        $panel = $this->panel($type);

        $user = $this->resolveUser($panel['guard'], $id);

        abort_if($user === null, 404);

        $expiresAt = now()->addMinutes(self::TTL_MINUTES);

        // One-time token: stored in the cache and consumed on first use, so the
        // link works exactly once (the signed URL's own expiry still caps its
        // lifetime at TTL_MINUTES).
        $token = Str::random(48);

        Cache::put(self::tokenKey($token), [
            'type' => $type,
            'id'   => $id,
        ], $expiresAt);

        $url = URL::temporarySignedRoute('magic-link.login', $expiresAt, [
            'type'  => $type,
            'id'    => $id,
            'token' => $token,
        ]);

        return response()->json([
            'url'        => $url,
            'name'       => $user->name ?? $user->email ?? (string) $id,
            'label'      => $panel['label'],
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in' => __(':minutes minutes', ['minutes' => self::TTL_MINUTES]),
        ]);
    }

    /**
     * Consume a signed magic link and log the visitor into the target guard.
     *
     * Reached only through the `signed` middleware, so the signature and expiry
     * are already validated by the time we get here.
     */
    // public function login(Request $request, string $type, int $id): RedirectResponse
    // {
    //     $panel = $this->panel($type);

    //     // Single-use check: the token must still exist in the cache and match
    //     // this link's target. A second click (or an expired token) fails here.
    //     $token   = (string) $request->query('token');
    //     $cached  = $token !== '' ? Cache::get(self::tokenKey($token)) : null;

    //     if (! $cached || ($cached['type'] ?? null) !== $type || (int) ($cached['id'] ?? 0) !== $id) {
    //         abort(403, __('This login link has already been used or has expired.'));
    //     }

    //     $user = $this->resolveUser($panel['guard'], $id);

    //     // Block links for users that were removed or deactivated after the link
    //     // was issued (mirrors the OTP login's active-only rule).
    //     if ($user === null || (int) ($user->status ?? 1) !== 1) {
    //         abort(403, __('This login link is no longer valid.'));
    //     }

    //     // Consume the token so the link cannot be replayed.
    //     Cache::forget(self::tokenKey($token));

    //     Auth::guard($panel['guard'])->login($user);

    //     $request->session()->regenerate();

    //     return redirect(app(PanelRedirector::class)->dashboardUrlForGuard($panel['guard']));
    // }

    public function login(Request $request, string $type, int $id): RedirectResponse
    {
        $panel = $this->panel($type);

        // If this guard already has an active session, skip token consumption
        // entirely and send the user straight to their dashboard.
        if (Auth::guard($panel['guard'])->check()) {
            return redirect(
                app(PanelRedirector::class)
                    ->dashboardUrlForGuard($panel['guard'])
            );
        }

        $token = $request->input('token');

        $cached = Cache::get(self::tokenKey($token));

        if (! $cached ||
            ($cached['type'] ?? null) !== $type ||
            (int)($cached['id'] ?? 0) !== $id) {
            abort(403, 'This login link has already been used or has expired.');
        }

        $user = $this->resolveUser($panel['guard'], $id);

        if (! $user || (int)($user->status ?? 1) !== 1) {
            abort(403, 'This login link is no longer valid.');
        }

        // Consume token only now
        Cache::forget(self::tokenKey($token));

        Auth::guard($panel['guard'])->login($user);

        $request->session()->regenerate();

        return redirect(
            app(PanelRedirector::class)
                ->dashboardUrlForGuard($panel['guard'])
        );
    }

    /**
     * Cache key for a one-time login token.
     */
    private static function tokenKey(string $token): string
    {
        return 'magic_link:'.$token;
    }

    /**
     * Resolve a known panel definition or 404 on an unknown type.
     *
     * @return array{guard: string, label: string}
     */
    private function panel(string $type): array
    {
        abort_unless(array_key_exists($type, self::PANELS), 404);

        return self::PANELS[$type];
    }

    /**
     * Fetch the model behind a guard by id using the guard's own provider, so we
     * never hard-code per-module model classes here. Returns null when missing
     * (or soft-deleted, which the Eloquent provider already excludes).
     */
    private function resolveUser(string $guard, int $id): ?object
    {
        return Auth::guard($guard)->getProvider()->retrieveById($id);
    }
}
