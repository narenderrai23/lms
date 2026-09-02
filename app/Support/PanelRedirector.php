<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PanelRedirector
{
    private const PANELS = [
        'admin' => [
            'guard' => 'web',
            'login' => 'admin.login',
            'dashboard' => 'admin.dashboard',
            'paths' => ['admin', 'admin/*'],
        ],
        'center' => [
            'guard' => 'center',
            'login' => 'center.login',
            'dashboard' => 'center.dashboard',
            'paths' => ['center', 'center/*'],
        ],
        'trainer' => [
            'guard' => 'trainer',
            'login' => 'trainer.login',
            'dashboard' => 'trainer.dashboard',
            'paths' => ['trainer', 'trainer/*'],
        ],
        'student' => [
            'guard' => 'student',
            'login' => 'student.login',
            'dashboard' => 'student.dashboard',
            'paths' => ['student', 'student/*'],
        ],
    ];

    public function loginUrlForRequest(Request $request): string
    {
        return route($this->panelForRequest($request)['login']);
    }

    /**
     * Every panel guard, so callers that must consider all of them (device
     * tracking, logout) don't each keep their own copy of the list.
     *
     * @return array<int, string>
     */
    public function guards(): array
    {
        return array_column(self::PANELS, 'guard');
    }

    /**
     * The guard whose panel owns this request's path, or null when the path
     * belongs to no panel (the public site, the magic-link endpoints, …).
     *
     * More than one panel guard can be authenticated in a single browser
     * session — a trainer who opens a student's account from their roster holds
     * both — so "which panel is this request?" has to be answered by the URL,
     * not by whichever guard happens to be checked first.
     */
    public function guardForRequestPath(Request $request): ?string
    {
        foreach (self::PANELS as $panel) {
            if ($request->is(...$panel['paths'])) {
                return $panel['guard'];
            }
        }

        return null;
    }

    public function dashboardUrlForAuthenticatedUser(Request $request): string
    {
        $requestedPanel = $this->panelForRequest($request);

        if (Auth::guard($requestedPanel['guard'])->check()) {
            return route($requestedPanel['dashboard']);
        }

        foreach (self::PANELS as $panel) {
            if (Auth::guard($panel['guard'])->check()) {
                return route($panel['dashboard']);
            }
        }

        return route(self::PANELS['admin']['dashboard']);
    }

    public function loginUrlForGuard(?string $guard): string
    {
        return route($this->panelForGuard($guard)['login']);
    }

    public function dashboardUrlForGuard(?string $guard): string
    {
        return route($this->panelForGuard($guard)['dashboard']);
    }

    /**
     * Resolve the post-login redirect for a freshly authenticated guard.
     *
     * Honours a previously-stored "intended" URL only when it belongs to the
     * guard's own panel; otherwise it falls back to the guard's dashboard. This
     * prevents a student who was bounced off an /admin URL from landing back on
     * /admin after logging in (and vice versa).
     */
    public function intendedUrlForGuard(?string $guard): string
    {
        $panel = $this->panelForGuard($guard);
        $dashboard = route($panel['dashboard']);

        $intended = session()->pull('url.intended');

        if ($intended && $this->urlBelongsToPanel($intended, $panel)) {
            return $intended;
        }

        return $dashboard;
    }

    private function urlBelongsToPanel(string $url, array $panel): bool
    {
        // Compare only the path so query strings / full URLs are handled.
        $path = trim(parse_url($url, PHP_URL_PATH) ?? '', '/');

        foreach ($panel['paths'] as $pattern) {
            if (Str::is($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    private function panelForRequest(Request $request): array
    {
        foreach (self::PANELS as $panel) {
            if ($request->is(...$panel['paths'])) {
                return $panel;
            }
        }

        return self::PANELS['admin'];
    }

    private function panelForGuard(?string $guard): array
    {
        $guard ??= 'web';

        foreach (self::PANELS as $panel) {
            if ($panel['guard'] === $guard) {
                return $panel;
            }
        }

        return self::PANELS['admin'];
    }
}
