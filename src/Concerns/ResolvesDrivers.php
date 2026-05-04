<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Concerns;

use AtoBeach\Rates\Contracts\Driver;
use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Drivers\ApilayerCurrencyData;
use AtoBeach\Rates\Drivers\Config;
use AtoBeach\Rates\Drivers\CurrencyLayer;
use AtoBeach\Rates\Drivers\EuropeanCentralBank;
use AtoBeach\Rates\Drivers\ExchangeRateApi;
use AtoBeach\Rates\Drivers\ExchangeRateHost;
use AtoBeach\Rates\Drivers\FawazAhmed;
use AtoBeach\Rates\Drivers\Fixer;
use AtoBeach\Rates\Drivers\Frankfurter;
use AtoBeach\Rates\Drivers\OpenExchangeRates;
use AtoBeach\Rates\Exceptions\DriverDoesNotExistException;
use AtoBeach\Rates\Rate;
use Closure;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Driver-resolution machinery, modelled on Illuminate\Support\Manager.
 *
 * Drivers are referenced by short string names (e.g. 'frankfurter',
 * 'fixer'). The trait dispatches each name to a `create{Studly}Driver`
 * factory method on the manager, falling back to user-extended
 * creators registered via {@see extend()}. Resolved instances are
 * cached so the chain reuses the same instance across calls.
 */
trait ResolvesDrivers
{
    /**
     * The cache of resolved driver instances, keyed by name.
     *
     * @var array<string, Driver>
     */
    protected array $resolvedDrivers = [];

    /**
     * Custom driver creators registered via extend().
     *
     * @var array<string, Closure>
     */
    protected array $customCreators = [];

    /**
     * Register a custom driver creator.
     *
     * The closure receives the manager and returns a Driver instance.
     * Custom creators take priority over built-in factory methods of
     * the same name.
     */
    public function extend(string $name, Closure $callback): static
    {
        $this->customCreators[$name] = $callback;

        unset($this->resolvedDrivers[$name]);

        return $this;
    }

    /**
     * Resolve a driver by name (or fetch the configured default).
     *
     * @throws DriverDoesNotExistException
     */
    public function driver(?string $name = null): Driver
    {
        $name ??= config('rates.driver');

        return $this->resolvedDrivers[$name] ??= $this->createDriver($name);
    }

    /**
     * Walk the driver chain and return the first rate produced.
     */
    protected function resolve(string $base): ?Rate
    {
        foreach ($this->drivers() as $driver) {
            if ($rate = $driver->get($base)) {
                return $rate;
            }
        }

        return null;
    }

    /**
     * Find a loaded driver instance by its class name.
     */
    protected function findDriverByClass(string $class): ?Driver
    {
        foreach ($this->drivers() as $driver) {
            if ($driver::class === $class) {
                return $driver;
            }
        }

        return null;
    }

    /**
     * Resolve the effective base currency.
     *
     * Falls back to the default base from config when not provided.
     */
    protected function resolveBase(Currency|string|null $base): string
    {
        if ($base instanceof Currency) {
            return $base->value;
        }

        $base ??= config('rates.base', 'USD');

        if (! is_string($base)) {
            throw new InvalidArgumentException('Base currency must be a string or Currency enum.');
        }

        $base = (string) Str::of($base)->trim()->upper();

        if (! preg_match('/^[A-Z]{3}$/', $base)) {
            throw new InvalidArgumentException("Invalid base currency [{$base}]. Expected a three-letter ISO 4217 code.");
        }

        return $base;
    }

    /**
     * Instantiate a driver by name.
     *
     * Custom creators registered via extend() take priority. After
     * that, a `create{Studly}Driver` method on the manager is used
     * if present. Otherwise an exception is thrown.
     *
     * @throws DriverDoesNotExistException
     */
    protected function createDriver(string $name): Driver
    {
        if (isset($this->customCreators[$name])) {
            return $this->customCreators[$name]($this);
        }

        $method = 'create'.Str::studly($name).'Driver';

        if (method_exists($this, $method)) {
            return $this->{$method}();
        }

        throw DriverDoesNotExistException::forDriver($name);
    }

    protected function createFrankfurterDriver(): Driver
    {
        return new Frankfurter;
    }

    protected function createFixerDriver(): Driver
    {
        return new Fixer;
    }

    protected function createCurrencylayerDriver(): Driver
    {
        return new CurrencyLayer;
    }

    protected function createExchangeRateApiDriver(): Driver
    {
        return new ExchangeRateApi;
    }

    protected function createExchangerateHostDriver(): Driver
    {
        return new ExchangeRateHost;
    }

    protected function createOpenexchangeratesDriver(): Driver
    {
        return new OpenExchangeRates;
    }

    protected function createFawazahmedDriver(): Driver
    {
        return new FawazAhmed;
    }

    protected function createApilayerCurrencyDataDriver(): Driver
    {
        return new ApilayerCurrencyData;
    }

    protected function createEcbDriver(): Driver
    {
        return new EuropeanCentralBank;
    }

    protected function createConfigDriver(): Driver
    {
        return new Config;
    }
}
