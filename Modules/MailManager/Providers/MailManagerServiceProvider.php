<?php

namespace Modules\MailManager\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class MailManagerServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'MailManager';

    protected string $moduleNameLower = 'mailmanager';

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(base_path('Modules/MailManager/database/migrations'));
        $this->loadRoutesFrom(base_path('Modules/MailManager/routes/web.php'));

        // Apply any admin-configured SMTP settings on top of the env defaults.
        $this->applyMailConfigFromSettings();
    }

    public function register(): void
    {
        //
    }

    /**
     * Override Laravel's mail config with values saved in the admin Mail Settings
     * screen (stored as `mail.*` rows in the settings table). Only non-empty
     * values override env, so an unconfigured install keeps its .env behaviour.
     */
    protected function applyMailConfigFromSettings(): void
    {
        try {
            // During early console commands (e.g. before migrate) the table may
            // not exist yet — skip silently so artisan never breaks.
            if (! Schema::hasTable('settings')) {
                return;
            }

            $map = [
                'mail.mailer'       => 'mail.default',
                'mail.host'         => 'mail.mailers.smtp.host',
                'mail.port'         => 'mail.mailers.smtp.port',
                'mail.username'     => 'mail.mailers.smtp.username',
                'mail.password'     => 'mail.mailers.smtp.password',
                'mail.encryption'   => 'mail.mailers.smtp.encryption',
                'mail.from_address' => 'mail.from.address',
                'mail.from_name'    => 'mail.from.name',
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
            base_path('Modules/MailManager/Config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');

        $this->mergeConfigFrom(
            base_path('Modules/MailManager/Config/config.php'),
            $this->moduleNameLower
        );
    }

    public function registerViews(): void
    {
        $sourcePath = base_path('Modules/MailManager/Resources/views');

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
