<?php

namespace Modules\SmsManager\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class SmsManagerServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'SmsManager';

    protected string $moduleNameLower = 'smsmanager';

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadRoutesFrom(base_path('Modules/SmsManager/routes/web.php'));

        // Apply any admin-configured SMS/WhatsApp settings on top of the env defaults.
        $this->applyConfigFromSettings();
    }

    public function register(): void
    {
        //
    }

    /**
     * Override the SMS gateway / Interakt config with values saved in the admin
     * SMS API Manager screen (stored as `sms.*` and `interakt.*` rows in the
     * settings table). Only non-empty values override env, so an unconfigured
     * install keeps its .env behaviour.
     */
    protected function applyConfigFromSettings(): void
    {
        try {
            // During early console commands (e.g. before migrate) the table may
            // not exist yet — skip silently so artisan never breaks.
            if (! Schema::hasTable('settings')) {
                return;
            }

            $map = [
                'sms.url'      => 'services.sms.url',
                'sms.username' => 'services.sms.username',
                'sms.password' => 'services.sms.password',
                'sms.sender'   => 'services.sms.sender',
                'sms.accusage' => 'services.sms.accusage',

                'interakt.api_key'              => 'services.interakt.api_key',
                'interakt.login_otp_template'   => 'services.interakt.login_otp_template',
                'interakt.default_country_code' => 'services.interakt.default_country_code',
            ];

            foreach ($map as $settingKey => $configKey) {
                $value = setting($settingKey);

                if (filled($value)) {
                    Config::set($configKey, $value);
                }
            }
        } catch (\Throwable $e) {
            // No DB / settings unavailable — fall back to env config.
        }
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            base_path('Modules/SmsManager/Config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');

        $this->mergeConfigFrom(
            base_path('Modules/SmsManager/Config/config.php'),
            $this->moduleNameLower
        );
    }

    public function registerViews(): void
    {
        $sourcePath = base_path('Modules/SmsManager/Resources/views');

        $this->publishes([
            $sourcePath => resource_path('views/modules/'.$this->moduleNameLower),
        ], ['views', $this->moduleNameLower.'-module-views']);

        $this->loadViewsFrom(
            array_merge($this->getPublishableViewPaths(), [$sourcePath]),
            $this->moduleNameLower
        );
    }

    protected function registerTranslations(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', $this->moduleNameLower);
    }

    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (Config::get('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->moduleNameLower)) {
                $paths[] = $path.'/modules/'.$this->moduleNameLower;
            }
        }

        return $paths;
    }
}
