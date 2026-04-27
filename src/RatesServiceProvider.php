<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

use AtoBeach\Rates\Commands\Refresh;
use AtoBeach\Rates\Commands\Status;
use AtoBeach\Rates\Commands\Update;
use AtoBeach\Rates\Events\RateResolved;
use AtoBeach\Rates\Listeners\WriteSnapshot;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class RatesServiceProvider extends ServiceProvider
{
    /**
     * Register bindings in the service container.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rates.php', 'rates');

        $this->app->singleton(RatesManager::class);
    }

    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        Event::listen(RateResolved::class, WriteSnapshot::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/rates.php' => config_path('rates.php'),
            ]);

            $this->commands(Refresh::class, Update::class, Status::class);
        }
    }
}
