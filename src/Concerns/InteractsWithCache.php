<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Concerns;

use AtoBeach\Rates\Contracts\Driver;
use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Rate;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

trait InteractsWithCache
{
    /**
     * Force a fresh fetch for the given base, bypassing the cache.
     *
     * The newly resolved rate is written through to the cache when
     * caching is enabled, so subsequent calls return the fresh value.
     */
    public function refresh(Currency|string|null $base = null): ?Rate
    {
        $base = $this->resolveBase($base);

        $rate = $this->resolve($base);

        if ($rate instanceof Rate && $this->cacheEnabled()) {
            $this->cacheRate($this->cacheStore(), $this->cacheKey($base), $rate);
        }

        return $rate;
    }

    /**
     * Forget cached rates.
     *
     * Pass a base currency to forget a single entry, or omit the
     * argument to forget every cached base. No-op when caching
     * is disabled.
     */
    public function flush(Currency|string|null $base = null): void
    {
        if (! $this->cacheEnabled()) {
            return;
        }

        $store = $this->cacheStore();

        if ($base !== null) {
            $key = $this->cacheKey($this->resolveBase($base));

            $store->forget($key);
            $this->forgetCacheKey($store, $key);

            return;
        }

        $keys = $store->get($this->cacheIndexKey(), []);

        if (is_array($keys)) {
            foreach ($keys as $key) {
                if (is_string($key)) {
                    $store->forget($key);
                }
            }
        }

        $store->forget($this->cacheIndexKey());

        // Clear legacy entries created before cache keys were indexed.
        foreach (Currency::cases() as $currency) {
            $store->forget($this->cacheKey($currency->value));
        }
    }

    /**
     * Cache a freshly resolved rate.
     */
    protected function cacheRate(CacheRepository $store, string $key, Rate $rate): void
    {
        $rate->cachedAt = time();

        $this->applyFreshUntil($rate);

        $store->put($key, $rate, $this->staleTtl());

        $this->rememberCacheKey($store, $key);
    }

    /**
     * Apply the winning driver's freshUntil hint to the rate.
     */
    protected function applyFreshUntil(Rate $rate): void
    {
        $driver = $this->findDriverByClass($rate->driver);

        if ($driver instanceof Driver && $driver->freshUntil() !== null) {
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
            return (new DateTimeImmutable('tomorrow midnight', new DateTimeZone('UTC')))->getTimestamp();
        }

        if ($ttl === 'hourly') {
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $startOfHour = $now->setTime((int) $now->format('H'), 0);

            return $startOfHour->modify('+1 hour')->getTimestamp();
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
    protected function deferRefresh(CacheRepository $store, string $key, string $base): void
    {
        app()->terminating(function () use ($store, $key, $base) {
            $rate = $this->resolve($base);

            if ($rate instanceof Rate) {
                $this->cacheRate($store, $key, $rate);
            }
        });
    }

    /**
     * Determine if caching is enabled.
     */
    protected function cacheEnabled(): bool
    {
        return (bool) config('rates.cache.enabled', false);
    }

    /**
     * Determine if the manager should only read from the cache.
     *
     * In this mode, get() returns null on cache miss instead of
     * falling back to a live driver fetch. The scheduled
     * "rates:refresh" command is the only path that populates
     * the cache.
     */
    protected function cacheOnly(): bool
    {
        return (bool) config('rates.cache.cache_only', false);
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
     * Track cache keys so flush() can clear custom string bases too.
     */
    protected function rememberCacheKey(CacheRepository $store, string $key): void
    {
        $indexKey = $this->cacheIndexKey();
        $keys = $store->get($indexKey, []);

        if (! is_array($keys)) {
            $keys = [];
        }

        if (! in_array($key, $keys, true)) {
            $keys[] = $key;
        }

        $store->forever($indexKey, array_values($keys));
    }

    /**
     * Remove a key from the tracked cache-key index.
     */
    protected function forgetCacheKey(CacheRepository $store, string $key): void
    {
        $indexKey = $this->cacheIndexKey();
        $keys = $store->get($indexKey, []);

        if (! is_array($keys)) {
            return;
        }

        $keys = array_values(array_filter($keys, fn (mixed $cachedKey): bool => $cachedKey !== $key));

        if ($keys === []) {
            $store->forget($indexKey);

            return;
        }

        $store->forever($indexKey, $keys);
    }

    /**
     * Build the key used to index all cached rate keys.
     */
    protected function cacheIndexKey(): string
    {
        $prefix = config('rates.cache.prefix', 'rates');

        return "{$prefix}:__keys";
    }

    /**
     * Get the stale TTL in seconds (total time before eviction from cache).
     */
    protected function staleTtl(): int
    {
        return (int) config('rates.cache.stale_ttl', 21600);
    }
}
