<?php

namespace Modules\Attendance\Providers;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Symfony\Component\Finder\Finder;

class AttendanceServiceProvider extends ServiceProvider
{
    /**
     * @var string
     */
    protected $moduleName = 'Attendance';

    /**
     * @var string
     */
    protected $moduleNameLower = 'attendance';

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
        $this->loadRoutesFrom(base_path('Modules/Attendance/routes/web.php'));
        $this->loadMigrationsFrom(base_path('Modules/Attendance/database/migrations'));

        // register commands
        $this->registerCommands('\Modules\Attendance\Console\Commands');

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            // runInBackground() keeps the per-minute scheduler free while the vendor
            // API burns its timeout. The trade-off is that it redirects the command's
            // output to /dev/null, so logFailure() below asks Laravel to capture it —
            // otherwise a failed run leaves nothing but the warning to debug from.
            $sync = $schedule->command('attendance:sync')
                ->hourlyAt(10)
                ->withoutOverlapping()
                ->onOneServer()
                ->runInBackground();

            $this->logFailure($sync, 'attendance:sync failed — biometric punches were not imported this hour.');

            $closeDay = $schedule->command('attendance:close-day')
                ->dailyAt('23:55')
                ->withoutOverlapping()
                ->onOneServer()
                ->runInBackground();

            $this->logFailure($closeDay, 'attendance:close-day failed — daily Present/Absent rows were not computed.');
        });
    }

    /**
     * Warn when a scheduled attendance command exits non-zero, recording why.
     *
     * Naming the closure argument $output and typing it as a Stringable is what
     * makes Laravel capture the command's stdout/stderr to a file instead of
     * discarding it, so the warning can carry the actual error alongside it.
     */
    protected function logFailure(Event $event, string $message): void
    {
        $event->onFailure(function (Stringable $output) use ($event, $message) {
            Log::warning($message, [
                'exit_code' => $event->exitCode,
                'output'    => Str::limit(trim((string) $output), 2000) ?: '(no output captured)',
            ]);
        });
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
            base_path('Modules/Attendance/Config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');
        $this->mergeConfigFrom(
            base_path('Modules/Attendance/Config/config.php'), $this->moduleNameLower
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

        $sourcePath = base_path('Modules/Attendance/Resources/views');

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
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'attendance');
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
