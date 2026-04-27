<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Concerns;

use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Exceptions\DriverDoesNotExistException;
use AtoBeach\Rates\Rate;

trait ResolvesDrivers
{
    /**
     * Configure the manager from the application config.
     *
     * @throws DriverDoesNotExistException
     */
    public function setDefaultDriver(): static
    {
        $this->driver = $this->resolveDriver(config('rates.driver'));

        $this->fallbacks = array_map(
            $this->resolveDriver(...),
            config('rates.fallbacks', []),
        );

        return $this;
    }

    /**
     * Get every loaded driver, primary first.
     *
     * @return Driver[]
     */
    public function drivers(): array
    {
        return [$this->driver, ...$this->fallbacks];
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

        if ($base !== null) {
            return $base;
        }

        return config('rates.base', 'USD');
    }

    /**
     * Resolve a driver class name to an instance.
     *
     * @throws DriverDoesNotExistException
     */
    protected function resolveDriver(string $driver): Driver
    {
        if (! class_exists($driver)) {
            throw DriverDoesNotExistException::forDriver($driver);
        }

        return app($driver);
    }
}
