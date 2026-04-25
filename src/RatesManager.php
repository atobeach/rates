<?php

namespace AtoBeach\Rates;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Exceptions\DriverDoesNotExistException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Traits\Macroable;

class RatesManager
{
    use Macroable;

    /**
     * The current driver.
     */
    protected Driver $driver;

    /**
     * The loaded drivers.
     *
     * @var Driver[]
     */
    protected array $loaded = [];

    /**
     * The request resolver callback.
     *
     * @var callable
     */
    protected $requestResolver;

    /**
     * Constructor.
     *
     * @throws DriverDoesNotExistException
     */
    public function __construct()
    {
        $this->setDefaultDriver();

        $this->requestResolver = fn () => RatesRequest::createFrom(request());
    }

    /**
     * Set the current driver to use.
     */
    public function setDriver(Driver $driver): static
    {
        $this->driver = $driver;

        return $this;
    }

    /**
     * Set the default rates driver to use.
     *
     * @throws DriverDoesNotExistException
     */
    public function setDefaultDriver(): static
    {
        $this->loaded[] = $driver = $this->getDriver($this->getDefaultDriver());

        foreach ($this->getDriverFallbacks() as $fallback) {
            $driver->fallback($this->loaded[] = $this->getDriver($fallback));
        }

        return $this->setDriver($driver);
    }

    /**
     * Attempt to retrieve the rates for the given base currency.
     *
     * When caching is enabled, results are stored and served from
     * cache. Stale cache entries are returned immediately while a
     * background refresh is deferred to after the response is sent.
     */
    public function get(Currency|string|null $base = null): Rate|bool
    {
        $base = $base instanceof Currency ? $base->value : $base;

        $request = $this->request()->setBase($base);

        if (! $this->cacheEnabled()) {
            return $this->resolve($request);
        }

        $key = $this->cacheKey($request->getBase());
        $store = $this->cacheStore();

        $cached = $store->get($key);

        if ($cached instanceof Rate) {
            $cached->fromCache = true;

            if ($cached->isFresh()) {
                return $cached;
            }

            // Stale — return immediately and defer refresh to after the response.
            $this->deferRefresh($store, $key, $request);

            return $cached;
        }

        // Cache miss — resolve synchronously.
        $rate = $this->resolve($request);

        if ($rate instanceof Rate) {
            $this->cacheRate($store, $key, $rate);

            return $rate;
        }

        return false;
    }

    /**
     * Resolve a Rate directly from the driver chain (bypassing cache).
     */
    protected function resolve(Request $request): Rate|bool
    {
        if ($rate = $this->driver->get($request)) {
            return $rate;
        }

        return false;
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

    // ---------------------------------------------------------------
    //  Cache helpers
    // ---------------------------------------------------------------

    /**
     * Cache a freshly resolved rate.
     */
    protected function cacheRate(CacheRepository $store, string $key, Rate $rate): void
    {
        $rate->cachedAt = time();

        $this->applyFreshUntil($rate);

        $store->put($key, $rate, $this->staleTtl());
    }

    /**
     * Apply the winning driver's freshUntil hint to the rate.
     */
    protected function applyFreshUntil(Rate $rate): void
    {
        $driver = $this->findDriverByClass($rate->driver);

        if ($driver && $driver->freshUntil() !== null) {
            $rate->freshUntil = $driver->freshUntil();

            return;
        }

        $rate->freshUntil = $this->resolveFreshUntil();
    }

    /**
     * Compute the freshUntil timestamp from the configured TTL strategy.
     *
     * Fixed boundaries ("daily", "hourly") ensure that all base currencies
     * expire at the same moment, avoiding cross-currency inconsistencies.
     */
    protected function resolveFreshUntil(): int
    {
        $ttl = config('rates.cache.ttl', 'daily');

        if ($ttl === 'daily') {
            return (int) (new \DateTimeImmutable('tomorrow midnight', new \DateTimeZone('UTC')))->getTimestamp();
        }

        if ($ttl === 'hourly') {
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $startOfHour = $now->setTime((int) $now->format('H'), 0);

            return (int) $startOfHour->modify('+1 hour')->getTimestamp();
        }

        return time() + (int) $ttl;
    }

    /**
     * Defer a cache refresh to after the HTTP response is sent.
     *
     * The terminating callback fires after the response is sent to
     * the client, so the user never waits for the refresh. In
     * long-running processes (queue workers, daemons) the callback
     * may not fire until the process shuts down. In those contexts
     * the stale value is returned and the refresh happens on the
     * next call after the cache entry fully expires (stale_ttl).
     */
    protected function deferRefresh(CacheRepository $store, string $key, Request $request): void
    {
        if (! method_exists(app(), 'terminating')) {
            return;
        }

        app()->terminating(function () use ($store, $key, $request) {
            $rate = $this->resolve($request);

            if ($rate instanceof Rate) {
                $this->cacheRate($store, $key, $rate);
            }
        });
    }

    /**
     * Find a loaded driver instance by its class name.
     */
    protected function findDriverByClass(string $class): ?Driver
    {
        foreach ($this->loaded as $driver) {
            if (get_class($driver) === $class) {
                return $driver;
            }
        }

        return null;
    }

    /**
     * Determine if caching is enabled.
     */
    protected function cacheEnabled(): bool
    {
        return (bool) config('rates.cache.enabled', false);
    }

    /**
     * Get the cache store to use.
     */
    protected function cacheStore(): CacheRepository
    {
        return Cache::store(config('rates.cache.store'));
    }

    /**
     * Build the cache key for a base currency.
     */
    protected function cacheKey(string $base): string
    {
        $prefix = config('rates.cache.prefix', 'rates');

        return "{$prefix}:{$base}";
    }

    /**
     * Get the stale TTL in seconds (total time before eviction from cache).
     */
    protected function staleTtl(): int
    {
        return (int) config('rates.cache.stale_ttl', 21600);
    }

    // ---------------------------------------------------------------
    //  Request & driver resolution
    // ---------------------------------------------------------------

    /**
     * Get the HTTP request.
     */
    protected function request(): Request
    {
        return call_user_func($this->requestResolver);
    }

    /**
     * Set the request resolver callback.
     */
    public function resolveRequestUsing(callable $callback): void
    {
        $this->requestResolver = $callback;
    }

    /**
     * Get the loaded driver instances.
     *
     * @return Driver[]
     */
    public function drivers(): array
    {
        return $this->loaded;
    }

    /**
     * Get the fallback rates drivers to use.
     */
    protected function getDriverFallbacks(): array
    {
        return config('rates.fallbacks', []);
    }

    /**
     * Get the default rates driver.
     */
    protected function getDefaultDriver(): string
    {
        return config('rates.driver');
    }

    /**
     * Attempt to create the rates driver.
     *
     * @throws DriverDoesNotExistException
     */
    protected function getDriver(string $driver): Driver
    {
        if (! class_exists($driver)) {
            throw DriverDoesNotExistException::forDriver($driver);
        }

        return app($driver);
    }
}
