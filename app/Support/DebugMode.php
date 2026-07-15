<?php

namespace App\Support;

use Illuminate\Support\Facades\Config;
use Modules\Settings\Models\Setting;
use Throwable;

/**
 * Central source of truth for the runtime debug-mode override.
 *
 * Super admins toggle this from Settings -> Environment. The choice is stored in
 * the `settings` table under `app_debug` and applied over config('app.debug') at
 * boot, so the .env file is never rewritten by a web request — .env stays
 * read-only in production and `php artisan config:cache` keeps working.
 *
 * The stored value only ever *overrides* APP_DEBUG. When nothing has been saved
 * the .env value stands, which is what a fresh install and every CI run get.
 */
class DebugMode
{
    /** Settings-table key holding the override. */
    public const KEY = 'app_debug';

    /**
     * The effective debug state — the override when set, else config/.env.
     */
    public static function enabled(): bool
    {
        return self::override() ?? (bool) Config::get('app.debug');
    }

    /**
     * The saved override, or null when an admin has never touched it.
     */
    public static function override(): ?bool
    {
        try {
            $value = Setting::get(self::KEY);
        } catch (Throwable) {
            // Settings table missing or DB unreachable (fresh install, migrate,
            // CI). A debug flag must never be the reason the app fails to boot.
            return null;
        }

        return $value === null ? null : (bool) (int) $value;
    }

    /**
     * The APP_DEBUG value the override is layered on top of.
     */
    public static function envDefault(): bool
    {
        return (bool) env('APP_DEBUG', false);
    }

    /**
     * Persist the override and apply it to the current request.
     */
    public static function set(bool $enabled): void
    {
        Setting::add(self::KEY, $enabled ? '1' : '0', 'boolean');

        Config::set('app.debug', $enabled);
    }

    /**
     * Drop the override so APP_DEBUG from .env takes over again.
     */
    public static function clearOverride(): void
    {
        Setting::remove(self::KEY);

        Config::set('app.debug', self::envDefault());
    }

    /**
     * Layer the saved override onto config('app.debug'). Called from
     * SettingsServiceProvider::boot(), before any exception gets rendered.
     */
    public static function apply(): void
    {
        $override = self::override();

        if ($override !== null) {
            Config::set('app.debug', $override);
        }
    }

    /**
     * Is this a production environment, where leaking stack traces and env vars
     * on the error page is a real risk? Drives the warning on the settings screen.
     */
    public static function isProduction(): bool
    {
        return app()->environment('production');
    }
}
