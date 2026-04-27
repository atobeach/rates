<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

use AtoBeach\Rates\Concerns\InteractsWithCache;
use AtoBeach\Rates\Concerns\ResolvesDrivers;
use AtoBeach\Rates\Contracts\Driver;
use AtoBeach\Rates\Events\RateResolved;
use AtoBeach\Rates\Exceptions\DriverDoesNotExistException;
use AtoBeach\Rates\Exceptions\RatesUnavailableException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Traits\Macroable;

class RatesManager
{
    use InteractsWithCache;
    use Macroable;
    use ResolvesDrivers;

    /**
     * Explicitly-set primary driver instance, overriding config.
     */
    protected ?Driver $primary = null;

    /**
     * Explicitly-set fallback driver instances, overriding config.
     *
     * @var Driver[]|null
     */
    protected ?array $fallbacksOverride = null;

    /**
     * Map of base currency to the FQCN of the driver that last produced it.
     *
     * Populated by resolve() on each successful walk through the chain,
     * so callers can introspect whether the primary or a fallback won.
     *
     * @var array<string, class-string<Driver>>
     */
    protected array $lastDriverByBase = [];

    /**
     * Override the primary driver with an explicit instance.
     *
     * Useful in tests and runtime composition. Pass null (or call
     * setDefaultDriver()) to revert to the configured default.
     */
    public function setDriver(Driver $driver): static
    {
        $this->primary = $driver;

        return $this;
    }

    /**
     * Override the fallback drivers with explicit instances.
     */
    public function setFallbacks(array $fallbacks): static
    {
        $this->fallbacksOverride = array_values($fallbacks);

        return $this;
    }

    /**
     * Revert primary and fallback overrides so the next access
     * re-reads from config.
     */
    public function setDefaultDriver(): static
    {
        $this->primary = null;
        $this->fallbacksOverride = null;

        return $this;
    }

    /**
     * Get the FQCN of the driver that last produced a rate for the given base.
     *
     * Returns null when no rate has been resolved for that base in the
     * current process. The Rate::$driver field carries the same value
     * but is per-rate state; this map persists across calls so tests
     * can assert which driver the chain landed on.
     *
     * @return class-string<Driver>|null
     */
    public function lastDriverFor(Currency|string $base): ?string
    {
        $base = $base instanceof Currency ? $base->value : $base;

        return $this->lastDriverByBase[$base] ?? null;
    }

    /**
     * Get every loaded driver, primary first.
     *
     * @return Driver[]
     */
    public function drivers(): array
    {
        $primary = $this->primary ?? $this->driver(config('rates.driver'));

        $fallbacks = $this->fallbacksOverride ?? array_map(
            $this->driver(...),
            (array) config('rates.fallbacks', []),
        );

        return [$primary, ...$fallbacks];
    }

    /**
     * Attempt to retrieve the rates for the given base currency.
     *
     * When caching is enabled, results are stored and served from
     * cache. Stale cache entries are returned immediately while a
     * background refresh is deferred to after the response is sent.
     */
    public function get(Currency|string|null $base = null): ?Rate
    {
        $base = $this->resolveBase($base);

        if (! $this->cacheEnabled()) {
            $rate = $this->resolve($base);

            if ($rate instanceof Rate) {
                Event::dispatch(new RateResolved($rate));
            }

            return $rate;
        }

        $key = $this->cacheKey($base);
        $store = $this->cacheStore();

        $cached = $store->get($key);

        if ($cached instanceof Rate) {
            $cached->fromCache = true;

            if ($cached->isFresh()) {
                return $cached;
            }

            // Stale — return immediately. In live mode we also defer a
            // background refresh; in cache-only mode the scheduler is
            // expected to keep the cache warm via "rates:refresh".
            if (! $this->cacheOnly()) {
                $this->deferRefresh($store, $key, $base);
            }

            return $cached;
        }

        // Cache miss. In cache-only mode there's no live fallback —
        // the caller gets null until the next scheduled refresh.
        if ($this->cacheOnly()) {
            return null;
        }

        $rate = $this->resolve($base);

        if ($rate instanceof Rate) {
            Event::dispatch(new RateResolved($rate));
            $this->cacheRate($store, $key, $rate);
        }

        return $rate;
    }

    /**
     * Retrieve the rates for the given base currency, or throw.
     *
     * Mirrors Eloquent's findOrFail pattern: fail loudly when no driver
     * in the chain produces a rate. Use get() if a null return is acceptable.
     *
     * @throws RatesUnavailableException
     * @throws DriverDoesNotExistException
     */
    public function getOrFail(Currency|string|null $base = null): Rate
    {
        $rate = $this->get($base);

        if ($rate instanceof Rate) {
            return $rate;
        }

        throw RatesUnavailableException::forBase($this->resolveBase($base));
    }

    /**
     * Start a currency conversion.
     *
     * When all three arguments are provided, the converted amount is
     * returned directly. Otherwise a Conversion builder is returned
     * so the caller can chain ->from() and ->to().
     */
    public function convert(
        float|int|string $amount,
        Currency|string|null $from = null,
        Currency|string|null $to = null,
    ): Conversion|string {
        $conversion = new Conversion($amount, $from);

        if ($to !== null) {
            return $conversion->to($to);
        }

        return $conversion;
    }
}
