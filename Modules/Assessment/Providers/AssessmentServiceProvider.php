<?php

namespace Modules\Assessment\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Assessment\Models\AssessmentQuestion;
use Modules\Assessment\Observers\AssessmentQuestionObserver;
use Modules\Assessment\Services\Translation\Translator;
use Modules\Assessment\Services\Translation\TranslatorFactory;
use Modules\Settings\Models\Setting;
use Symfony\Component\Finder\Finder;

class AssessmentServiceProvider extends ServiceProvider
{
    /**
     * @var string
     */
    protected $moduleName = 'Assessment';

    /**
     * @var string
     */
    protected $moduleNameLower = 'assessment';

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadRoutesFrom(base_path('Modules/Assessment/routes/web.php'));
        $this->loadMigrationsFrom(base_path('Modules/Assessment/database/migrations'));

        // Auto-translate questions whenever their English content is written.
        AssessmentQuestion::observe(AssessmentQuestionObserver::class);

        // register commands
        $this->registerCommands('\Modules\Assessment\Console\Commands');

        $this->applyTranslationSettings();
    }

    /**
     * Let the admin Translation settings page override the whole AI config at
     * runtime — enable/disable, provider, model, per-provider API keys and the
     * Ollama URL — without editing .env. Only settings the admin has actually
     * saved override the .env/config defaults. API keys are stored encrypted;
     * they're decrypted here and fed into the Laravel AI SDK's config/ai.php.
     * Guarded so a migrate/console run before the settings table exists keeps
     * the file defaults.
     */
    protected function applyTranslationSettings(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            if (Setting::has('assessment_translation_enabled')) {
                config(['assessment.translation.enabled' => (bool) Setting::get('assessment_translation_enabled')]);
            }

            // setting key => config key (skipped unless the admin saved a value).
            $map = [
                'assessment_translation_driver'     => 'assessment.translation.driver',
                'assessment_translation_model'      => 'assessment.translation.model',
                'assessment_translation_ollama_url' => 'ai.providers.ollama.url',
            ];

            foreach ($map as $settingKey => $configKey) {
                if (! Setting::has($settingKey)) {
                    continue;
                }

                $val = Setting::get($settingKey);

                if ($val === null || $val === '') {
                    continue; // don't blank a real .env value with an empty field
                }

                config([$configKey => $val]);
            }

            // Per-provider API keys (stored encrypted) → the SDK's config/ai.php.
            foreach (array_keys((array) config('ai.providers', [])) as $provider) {
                $settingKey = "assessment_translation_key_{$provider}";

                if (! Setting::has($settingKey)) {
                    continue;
                }

                $encrypted = (string) Setting::get($settingKey);

                if ($encrypted === '') {
                    continue;
                }

                try {
                    config(["ai.providers.{$provider}.key" => Crypt::decryptString($encrypted)]);
                } catch (\Throwable) {
                    // Undecryptable (e.g. APP_KEY changed) — keep the .env key.
                }
            }
        } catch (\Throwable) {
            // Settings unavailable (DB down, etc.) — keep the config-file defaults.
        }
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register(): void
    {
        // Event Service Provider
        $this->app->register(EventServiceProvider::class);

        // Provider-agnostic machine translator; driver chosen by config.
        $this->app->bind(Translator::class, fn () => TranslatorFactory::make());
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            base_path('Modules/Assessment/Config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');
        $this->mergeConfigFrom(
            base_path('Modules/Assessment/Config/config.php'), $this->moduleNameLower
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/'.$this->moduleNameLower);

        $sourcePath = base_path('Modules/Assessment/Resources/views');

        $this->publishes([
            $sourcePath => $viewPath,
        ], ['views', $this->moduleNameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'assessment');
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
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

    /**
     * Register commands.
     *
     * @param  string  $namespace
     */
    protected function registerCommands($namespace = '')
    {
        $consolePath = __DIR__.'/../Console';
        if (! is_dir($consolePath)) {
            return;
        }

        $finder = new Finder(); // from Symfony\Component\Finder;
        $finder->files()->name('*.php')->in($consolePath);

        $classes = [];
        foreach ($finder as $file) {
            $class = $namespace.'\\'.$file->getBasename('.php');
            array_push($classes, $class);
        }

        $this->commands($classes);
    }
}
