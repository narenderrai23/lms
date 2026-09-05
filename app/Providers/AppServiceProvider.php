<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /**
         * Force HTTPS for all generated URLs when APP_URL is https (e.g. behind an
         * ngrok/Cloudflare tunnel or a TLS-terminating proxy). The app itself may be
         * served over plain HTTP locally, so links/assets/redirects would otherwise
         * be built as http:// and get blocked as mixed content.
         */
        // if (str_starts_with((string) config('app.url'), 'https://')) {
        //     URL::forceScheme('https');
        // }

        /**
         * Prevent lazy loading, silently discarding attributes, and accessing missing attributes.
         */
        Model::shouldBeStrict(! app()->isProduction());

        /**
         * Render paginators as Bootstrap 5.
         *
         * Laravel defaults to the Tailwind paginator, and nothing in this app
         * loads Tailwind — the admin runs on Bootstrap + the SmartHR theme. The
         * default therefore broke every paginated backend page: `hidden sm:flex`
         * did nothing so the mobile and desktop blocks both rendered, and the
         * chevron <svg> carries its size only in a `w-5 h-5` class with no
         * width/height attributes, so it fell back to the 300x150 default size
         * for a replaced element and drew a giant arrow under the table.
         *
         * The one frontend caller already asks for `pagination::bootstrap-5`
         * explicitly, so nothing depended on the Tailwind default.
         */
        Paginator::useBootstrapFive();

        /**
         * Change default string length.
         *
         * MariaDB 10.5 allows index keys to be 3072 chars.
         * MySQL 8.0 appears to be allowing only 1000 chars.
         */
        Schema::defaultStringLength(191);

        /**
         * Register Model Observers.
         * This is where you can register observers for your models.
         */
        // User model observer
        User::observe(UserObserver::class);

        /**
         * Implicitly grant "Super Admin" role all permissions
         * This works in the app by using gate-related functions like auth()->user->can() and @can().
         *
         * Falls back to a direct DB query if the permission cache is stale,
         * ensuring super admin is never locked out after a fresh seed or cache flush.
         */
        Gate::before(function ($user, $ability) {
            // Super admin is an Admin-panel concept, and everything below is
            // User-specific (the $useCachedPermissions toggle, clearPermissionCache).
            // Center and Trainer logins authorise on their own guard, so they fall
            // straight through to the normal permission check.
            if (! $user instanceof \App\Models\User) {
                return null;
            }

            if ($user->hasRole('super admin')) {
                return true;
            }

            // Fallback: bypass cache and query DB directly (guards against stale cache)
            \App\Models\User::$useCachedPermissions = false;
            $isSuperAdmin = $user->hasRole('super admin');
            \App\Models\User::$useCachedPermissions = true;

            if ($isSuperAdmin) {
                // Cache was stale — bust it so subsequent requests use fresh data
                $user->clearPermissionCache();

                return true;
            }

            return null;
        });

        // Environment settings (the debug-mode switch) are super-admin only, a step
        // above the `edit_settings` permission the rest of Settings uses: debug mode
        // puts stack traces, env vars and DB credentials on the error page.
        Gate::define('manageEnvSettings', fn ($user = null) => $user instanceof \App\Models\User
            && $user->hasRole('super admin'));

        // Named rate limiter backing the "api" middleware group (routes/api.php).
        // Individual routes layer their own tighter throttle on top of this.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by(
            $request->user()?->id ?: $request->ip()
        ));
    }
}
