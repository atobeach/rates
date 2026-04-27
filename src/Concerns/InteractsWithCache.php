<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Concerns;

use AtoBeach\Rates\Contracts\Driver;
use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Events\RateResolved;
use AtoBeach\Rates\Jobs\RefreshRatesJob;
use AtoBeach\Rates\Rate;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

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

        if ($rate instanceof Rate) {
            Event::dispatch(new RateResolved($rate));

            if ($this->cacheEnabled()) {
                $this->cacheRate($this->cacheStore(), $this->cacheKey($base), $rate);
            }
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
            $store->forget($this->cacheKey($this->resolveBase($base)));

            return;
        }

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
     * The "terminating" strategy registers a callback that fires after
     * the response is sent to the client, so the user never waits for
     * the refresh. In long-running processes (Octane, queue workers,
     * Reverb) those callbacks may only fire at process shutdown, so
     * the "queue" strategy dispatches a job instead.
     */
    protected function deferRefresh(CacheRepository $store, string $key, string $base): void
    {
        if ((string) config('rates.cache.refresh_via', 'terminating') === 'queue') {
            RefreshRatesJob::dispatch($base)
                ->onQueue(config('rates.cache.refresh_queue'));

            return;
        }

        app()->terminating(function () use ($store, $key, $base) {
            $rate = $this->resolve($base);

            if ($rate instanceof Rate) {
                Event::dispatch(new RateResolved($rate));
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
     * Get the stale TTL in seconds (total time before eviction from cache).
     */
    protected function staleTtl(): int
    {
        return (int) config('rates.cache.stale_ttl', 21600);
    }
}
