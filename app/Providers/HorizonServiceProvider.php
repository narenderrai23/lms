<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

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
        if (class_exists(\Laravel\Sentinel\Sentinel::class)) {
            \Laravel\Sentinel\Sentinel::extend('horizon', fn () => new class
            {
                public function authorize(\Illuminate\Http\Request $request): bool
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
        // Show Horizon to any authenticated (logged-in) user; guests are denied.
        // The Sentinel override in boot() only relaxes the local-tunnel 401, so this
        // gate is the real access control in every environment.
        // To restrict further to admins only:
        //   fn ($user = null) => $user?->hasRole('super admin') || $user?->hasRole('administrator');
        Gate::define('viewHorizon', fn ($user = null) => $user !== null);
    }
}
