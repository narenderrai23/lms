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
        // Open to everyone (requested). ⚠ Combined with the Sentinel override above,
        // this makes /admin/horizon reachable WITHOUT a login in every environment —
        // including production, where anyone with the URL can view/retry/delete jobs.
        // To restrict again, replace with one of:
        //   return $user !== null;                                   // any logged-in user
        //   return $user?->hasRole('super admin') || $user?->hasRole('administrator');
        Gate::define('viewHorizon', fn ($user = null) => true);
    }
}
