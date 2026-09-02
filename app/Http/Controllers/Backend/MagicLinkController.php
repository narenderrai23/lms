<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Support\MagicLinkIssuer;
use App\Support\PanelRedirector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Passwordless "magic link" login for the student, trainer and center panels.
 *
 * generate() — an authenticated admin (gated by the generate_magic_link
 * permission) mints a time-limited *signed* URL pointing at login(). The admin's
 * own (web-guard) session is never touched; the URL is handed to / shared with
 * the target user.
 *
 * login() — whoever opens the signed URL while it is still valid is logged into
 * the matching guard. Laravel's `signed` middleware guarantees the link was
 * issued here and has not expired or been tampered with. This endpoint is not
 * guard-restricted by design: it accepts any token minted by MagicLinkIssuer,
 * so a second issuer — the trainer portal's StudentLoginController — completes
 * through here too.
 */
class MagicLinkController extends Controller
{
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

        $cached = Cache::get(MagicLinkIssuer::tokenKey($token));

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
    public function generate(string $type, int $id, MagicLinkIssuer $issuer): JsonResponse
    {
        $panel = $this->panel($type);

        $user = $this->resolveUser($panel['guard'], $id);

        abort_if($user === null, 404);

        return response()->json($issuer->issue(
            $type,
            $id,
            $panel['label'],
            $user->name ?? $user->email ?? (string) $id,
        ));
    }

    /**
     * Consume a one-time magic link (POST) and sign the visitor into the target
     * guard, overriding any account already signed in on that guard.
     *
     * Validated by the single-use token generate() stashed in the cache (plus
     * the route's web CSRF check) — not the `signed` middleware, which only
     * guards the GET confirmation page.
     */
    public function login(Request $request, string $type, int $id): RedirectResponse
    {
        $panel = $this->panel($type);

        $token = $request->input('token');

        $cached = Cache::get(MagicLinkIssuer::tokenKey($token));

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
        Cache::forget(MagicLinkIssuer::tokenKey($token));

        // Override any account already signed in on this guard: log the previous
        // user out, then log the new one in — so an admin can switch straight
        // from one "Login as this user" to another without logging out first.
        Auth::guard($panel['guard'])->logout();
        Auth::guard($panel['guard'])->login($user);

        $request->session()->regenerate();

        return redirect(
            app(PanelRedirector::class)
                ->dashboardUrlForGuard($panel['guard'])
        );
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
