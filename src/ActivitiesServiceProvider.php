<?php

namespace Whilesmart\Activities;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ActivitiesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/activities.php', 'activities');
    }

    public function boot(): void
    {
        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/activities.php' => config_path('activities.php'),
        ], 'activities-config');

        // Register routes if enabled
        if (config('activities.register_routes', true)) {
            $this->registerRoutes();
        }
    }

    protected function registerRoutes(): void
    {
        Route::group([
            'prefix' => config('activities.route_prefix', 'api'),
            'middleware' => config('activities.route_middleware', ['auth:sanctum']),
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/activities.php');
        });
    }
}
