<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Facades;

use AtoBeach\Rates\Contracts\Driver;
use AtoBeach\Rates\Conversion;
use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Rate;
use AtoBeach\Rates\RatesFake;
use AtoBeach\Rates\RatesManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Driver driver(string|null $name = null)
 * @method static Driver[] drivers()
 * @method static Rate|null get(Currency|string|null $base = null)
 * @method static Rate getOrFail(Currency|string|null $base = null)
 * @method static Rate|null refresh(Currency|string|null $base = null)
 * @method static void flush(Currency|string|null $base = null)
 * @method static Conversion|string convert(float|int|string $amount, Currency|string|null $from = null, Currency|string|null $to = null)
 * @method static RatesManager setDriver(Driver $driver)
 * @method static RatesManager setFallbacks(array $fallbacks)
 * @method static RatesManager extend(string $name, \Closure $callback)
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
