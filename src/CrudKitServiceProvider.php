<?php

namespace CrudKit;

use CrudKit\Commands\MakeCrudCommand;
use Illuminate\Support\ServiceProvider;

class CrudKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/crud-kit.php', 'crud-kit');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'crud-kit');

        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeCrudCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/crud-kit.php' => config_path('crud-kit.php'),
            ], 'crud-kit-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/crud-kit'),
            ], 'crud-kit-views');
        }
    }
}
