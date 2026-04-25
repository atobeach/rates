<?php

namespace AtoBeach\Rates\Facades;

use AtoBeach\Rates\Conversion;
use AtoBeach\Rates\Currency;
use AtoBeach\Rates\RatesFake;
use AtoBeach\Rates\RatesManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \AtoBeach\Rates\Drivers\Driver[] drivers()
 * @method static \AtoBeach\Rates\Rate|bool get(Currency|string|null $base = null)
 * @method static Conversion|string convert(float|int|string $amount, Currency|string|null $from = null, Currency|string|null $to = null)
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
