<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Jobs\RefreshRatesJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

it('dispatches a queued job to refresh stale rates when refresh_via is queue', function (): void {
    Queue::fake();

    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 1,
        'rates.cache.stale_ttl' => 3600,
        'rates.cache.refresh_via' => 'queue',
    ]);

    $driver = fakeRateDriver();
    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get();

    $cached = Cache::store('array')->get('rates:USD');
    $cached->freshUntil = time() - 10;
    Cache::store('array')->put('rates:USD', $cached, 3600);

    Rates::get();

    Queue::assertPushed(RefreshRatesJob::class, fn ($job) => $job->base === 'USD');
});

it('routes the refresh job onto the configured queue', function (): void {
    Queue::fake();

    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 1,
        'rates.cache.stale_ttl' => 3600,
        'rates.cache.refresh_via' => 'queue',
        'rates.cache.refresh_queue' => 'rates',
    ]);

    $driver = fakeRateDriver();
    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get();

    $cached = Cache::store('array')->get('rates:USD');
    $cached->freshUntil = time() - 10;
    Cache::store('array')->put('rates:USD', $cached, 3600);

    Rates::get();

    Queue::assertPushed(RefreshRatesJob::class, fn ($job) => $job->queue === 'rates');
});

it('falls back to the terminating callback when refresh_via is the default', function (): void {
    Queue::fake();

    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 1,
        'rates.cache.stale_ttl' => 3600,
    ]);

    $driver = fakeRateDriver();
    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get();

    $cached = Cache::store('array')->get('rates:USD');
    $cached->freshUntil = time() - 10;
    Cache::store('array')->put('rates:USD', $cached, 3600);

    Rates::get();

    Queue::assertNothingPushed();
});
