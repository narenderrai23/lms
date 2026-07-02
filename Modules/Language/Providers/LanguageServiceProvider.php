<?php

namespace Modules\Language\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Language\Models\Language;
use Symfony\Component\Finder\Finder;

class LanguageServiceProvider extends ServiceProvider
{
    /**
     * @var string
     */
    protected $moduleName = 'Language';

    /**
     * @var string
     */
    protected $moduleNameLower = 'language';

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
        $this->loadRoutesFrom(base_path('Modules/Language/routes/web.php'));
        $this->loadMigrationsFrom(base_path('Modules/Language/database/migrations'));

        // register commands
        $this->registerCommands('\Modules\Language\Console\Commands');

        $this->applyTranslationLocales();
    }

    /**
     * Make the `languages` table the single source of truth for the assessment
     * translation source + target locales by overriding the config at runtime,
     * so every existing `config('assessment.translation.*')` reader picks up the
     * DB values without touching the call sites. Guarded so a migrate/console run
     * before the table exists keeps the config-file defaults.
     */
    protected function applyTranslationLocales(): void
    {
        try {
            if (! Schema::hasTable('languages')) {
                return;
            }

            if ($source = Language::sourceCode()) {
                config(['assessment.translation.source' => $source]);
            }

            config(['assessment.translation.locales' => Language::targetCodes()]);
        } catch (\Throwable) {
            // DB not ready / connection error — keep the config-file defaults.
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
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            base_path('Modules/Language/Config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');
        $this->mergeConfigFrom(
            base_path('Modules/Language/Config/config.php'), $this->moduleNameLower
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

        $sourcePath = base_path('Modules/Language/Resources/views');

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
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'language');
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
