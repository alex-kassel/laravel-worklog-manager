<?php

namespace AlexKassel\LaravelWorklogManager\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use AlexKassel\LaravelWorklogManager\Contracts\WorklogManagerInterface;
use AlexKassel\LaravelWorklogManager\Engines\WorklogTimeEngine;
use AlexKassel\LaravelWorklogManager\Pipelines\WorklogPipeline;
use AlexKassel\LaravelWorklogManager\Services\SignalNormalizer;
use AlexKassel\LaravelWorklogManager\WorklogManager;
use AlexKassel\LaravelWorklogManager\Commands\WorklogStartCommand;
use AlexKassel\LaravelWorklogManager\Commands\WorklogPauseCommand;
use AlexKassel\LaravelWorklogManager\Commands\WorklogResumeCommand;
use AlexKassel\LaravelWorklogManager\Commands\WorklogCloseCommand;

class WorklogManagerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/worklog-manager.php',
            'worklog-manager'
        );

        $this->app->singleton(WorklogTimeEngine::class, function () {
            return new WorklogTimeEngine();
        });

        $this->app->singleton(SignalNormalizer::class, function () {
            return new SignalNormalizer();
        });

        $this->app->singleton(WorklogPipeline::class, function ($app) {
            return new WorklogPipeline($app);
        });

        $this->app->singleton('worklog.manager', function ($app) {
            return new WorklogManager(
                $app,
                $app->make(WorklogTimeEngine::class),
                $app->make(WorklogPipeline::class)
            );
        });

        $this->app->alias('worklog.manager', WorklogManagerInterface::class);
        $this->app->alias('worklog.manager', WorklogManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/worklog-manager.php' => config_path('worklog-manager.php'),
            ], 'worklog-manager-config');

            $this->commands([
                WorklogStartCommand::class,
                WorklogPauseCommand::class,
                WorklogResumeCommand::class,
                WorklogCloseCommand::class,
            ]);
        }

        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        Route::group([
            'prefix' => 'api/v1/worklog',
            'middleware' => ['api'],
        ], function () {
            Route::post('webhook', [\AlexKassel\LaravelWorklogManager\Http\Controllers\WorklogWebhookController::class, 'handle']);
        });
    }
}
