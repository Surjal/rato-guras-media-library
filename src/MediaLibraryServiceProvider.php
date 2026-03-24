<?php

namespace RatoGuras\MediaLibrary;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use RatoGuras\MediaLibrary\Console\InstallCommand;
use RatoGuras\MediaLibrary\Services\MediaService;
use RatoGuras\MediaLibrary\View\Components\MediaPicker;

class MediaLibraryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/media-library.php', 'media-library');

        $this->app->singleton(MediaService::class, function ($app) {
            return new MediaService(
                $app['filesystem'],
                $app['config'],
                $app->make(Services\ImageProcessor::class),
                $app->make(Services\PathGenerator::class)
            );
        });

        $this->app->singleton(Services\ImageProcessor::class, function ($app) {
            return new Services\ImageProcessor($app['config']);
        });

        $this->app->singleton(Services\PathGenerator::class, function ($app) {
            return new Services\PathGenerator($app['config']);
        });

        $this->app->alias(MediaService::class, 'media-library');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'media-library');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');

        Blade::component(config('media-library.component_alias', 'media-picker'), MediaPicker::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);

            $this->publishes([
                __DIR__ . '/../config/media-library.php' => config_path('media-library.php'),
            ], 'media-library-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/media-library'),
            ], 'media-library-views');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'media-library-migrations');
        }
    }
}
