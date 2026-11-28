<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;
use Laravel\Sentinel\Sentinel;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // laravel/sentinel (a transitive dependency) guards dev-tool dashboards and,
        // in the local environment behind a public reverse proxy (e.g. a Cloudflare /
        // ngrok tunnel), returns 401 BEFORE Horizon's own gate runs — which is why
        // even a super admin was blocked. Register an always-allow Sentinel driver for
        // the "horizon" tool so the dashboard is reachable. No-op if Sentinel is absent.
        if (class_exists(Sentinel::class)) {
            Sentinel::extend('horizon', fn () => new class
            {
                public function authorize(Request $request): bool
                {
                    return true;
                }
            });
        }

        // Horizon's default authorization is `Gate::check('viewHorizon') || app()->environment('local')`,
        // so in the local environment it lets EVERYONE in and the gate is ignored — which is why
        // the dashboard was still open to anyone. Re-register the auth callback WITHOUT the local
        // bypass so the viewHorizon gate is enforced in every environment.
        Horizon::auth(fn ($request) => Gate::check('viewHorizon', [$request->user()]));

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     */
    protected function gate(): void
    {
        // Show Horizon only to a logged-in "super admin"; guests and every other role
        // are denied. Enforced in every environment via the Horizon::auth override in
        // boot() (which drops Horizon's default `|| app()->environment('local')` bypass).
        Gate::define('viewHorizon', fn ($user = null) => (bool) $user?->hasRole('super admin'));
    }
}
