<?php

namespace AtoBeach\Rates\Facades;

use Illuminate\Support\Facades\Facade;
use AtoBeach\Rates\RatesFake;
use AtoBeach\Rates\RatesManager;

/**
 * @method static \AtoBeach\Rates\Drivers\Driver[] drivers()
 * @method static \AtoBeach\Rates\Rate|bool get(string $base = null)
 * @method static void resolveRequestUsing(callable $callback)
 * @method static void setDriver(\AtoBeach\Rates\Drivers\Driver $driver)
 */
class Rates extends Facade
{
    /**
     * Swap the instance with a fake.
     */
    public static function fake(array $responses = []): RatesFake
    {
        $instance = new RatesFake(static::getFacadeRoot(), $responses);

        static::swap($instance);

        return $instance;
    }

    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return RatesManager::class;
    }
}
