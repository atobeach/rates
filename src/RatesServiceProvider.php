<?php

namespace AtoBeach\Rates;

use Illuminate\Support\ServiceProvider;
use AtoBeach\Rates\Commands\Update;

class RatesServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the service provider.
     */
    public function boot(): void
    {
        $this->mergeConfigFrom(
            $config = __DIR__.'/../config/rates.php', 'rates'
        );

        if ($this->app->runningInConsole()) {
            $this->publishes([$config => config_path('rates.php')]);
        }

        $this->commands(Update::class);
    }

    /**
     * Register bindings in the service container.
     */
    public function register(): void
    {
        $this->app->singleton(RatesManager::class);
    }
}
