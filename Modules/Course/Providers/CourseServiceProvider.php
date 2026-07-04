<?php

namespace Modules\Course\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Course\Livewire\AdminRetakesManager;
use Modules\Course\Livewire\CourseContentPage;
use Modules\Course\Livewire\CourseContentViewer;
use Modules\Course\Livewire\CourseFaqCard;
use Modules\Course\Livewire\AssessmentsManager;
use Modules\Course\Livewire\CourseReelsStrip;
use Modules\Course\Livewire\CourseShow;
use Modules\Course\Livewire\EnrollmentForm;
use Modules\Course\Livewire\EnrollmentsManager;
use Modules\Course\Livewire\FaqManager;
use Modules\Course\Livewire\ModulesManager;
use Modules\Course\Livewire\QuestionsManager;
use Modules\Course\Livewire\ReelsManager;
use Modules\Course\Livewire\RetakesManager;
use Symfony\Component\Finder\Finder;

class CourseServiceProvider extends ServiceProvider
{
    /**
     * @var string
     */
    protected $moduleName = 'Course';

    /**
     * @var string
     */
    protected $moduleNameLower = 'course';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadRoutesFrom(base_path('Modules/Course/routes/web.php'));
        $this->loadMigrationsFrom(base_path('Modules/Course/database/migrations'));

        // Module-scoped Livewire components live under Modules\Course\Livewire and
        // aren't auto-discovered (discovery only scans App\Livewire), so register
        // them explicitly.
        Livewire::component('course.enrollment-form', EnrollmentForm::class);
        Livewire::component('course.content-page', CourseContentPage::class);
        // Child components composed inside the content page.
        Livewire::component('course.content-viewer', CourseContentViewer::class);
        Livewire::component('course.faq-card', CourseFaqCard::class);
        Livewire::component('course.reels-strip', CourseReelsStrip::class);

        // Admin course-show tab managers (no-reload create/save).
        Livewire::component('course.modules-manager', ModulesManager::class);
        Livewire::component('course.reels-manager', ReelsManager::class);
        Livewire::component('course.assessments-manager', AssessmentsManager::class);
        Livewire::component('course.retakes-manager', RetakesManager::class);
        Livewire::component('course.enrollments-manager', EnrollmentsManager::class);
        // Version 1: full-page Livewire course editor.
        Livewire::component('course.course-show', CourseShow::class);
        // Full-page Livewire question-bank manager (per Assessment Test).
        Livewire::component('course.questions-manager', QuestionsManager::class);
        // Full-page Livewire FAQ manager (per module).
        Livewire::component('course.faq-manager', FaqManager::class);
        // Full-page admin manager for Assessment Test retakes (all courses).
        Livewire::component('course.admin-retakes-manager', AdminRetakesManager::class);

        // register commands
        $this->registerCommands('\Modules\Course\Console\Commands');
    }

    /**
     * Register the service provider.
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
            base_path('Modules/Course/Config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');
        $this->mergeConfigFrom(
            base_path('Modules/Course/Config/config.php'), $this->moduleNameLower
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

        $sourcePath = base_path('Modules/Course/Resources/views');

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
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'course');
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

        $finder = new Finder; // from Symfony\Component\Finder;
        $finder->files()->name('*.php')->in($consolePath);

        $classes = [];
        foreach ($finder as $file) {
            $class = $namespace.'\\'.$file->getBasename('.php');
            array_push($classes, $class);
        }

        $this->commands($classes);
    }
}
