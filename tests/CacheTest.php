<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\EuropeanCentralBank;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Fluent;
use Mockery as m;

it('returns a fresh rate from cache on subsequent calls', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]));

    Rates::setDriver($driver);

    // First call — cache miss, resolves from driver.
    $first = Rates::get();
    expect($first)->toBeInstanceOf(Rate::class);
    expect($first->cachedAt)->not->toBeNull();
    expect($first->fromCache)->toBeFalse();

    // Second call — served from cache.
    $second = Rates::get();
    expect($second)->toBeInstanceOf(Rate::class);
    expect($second->fromCache)->toBeTrue();
    expect($second->isFresh())->toBeTrue();
    expect($second->isStale())->toBeFalse();
});

it('uses separate cache keys per base currency', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->twice()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961, 'GBP' => 0.8599],
        ]));

    Rates::setDriver($driver);

    // Two different bases should each trigger a driver call.
    Rates::get('EUR');
    Rates::get('USD');
});

it('returns stale rate when cache entry is past fresh window', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 1, // 1 second fresh window
        'rates.cache.stale_ttl' => 3600,
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]));

    Rates::setDriver($driver);

    // Populate cache.
    $first = Rates::get();
    expect($first)->toBeInstanceOf(Rate::class);

    // Manually expire the freshUntil to simulate staleness.
    $cached = Cache::store('array')->get('rates:USD');
    $cached->freshUntil = time() - 10;
    Cache::store('array')->put('rates:USD', $cached, 3600);

    // Should return the stale cached value.
    $second = Rates::get();
    expect($second)->toBeInstanceOf(Rate::class);
    expect($second->fromCache)->toBeTrue();
    expect($second->isStale())->toBeTrue();
});

it('does not cache when caching is disabled', function (): void {
    config(['rates.cache.enabled' => false]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->twice()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]));

    Rates::setDriver($driver);

    // Each call hits the driver.
    Rates::get();
    Rates::get();
});

it('daily strategy aligns freshUntil to midnight UTC', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 'daily',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]))
        ->shouldReceive('freshUntil')->andReturn(null);

    Rates::setDriver($driver);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    // freshUntil should be midnight UTC tomorrow.
    $expectedMidnight = (new DateTimeImmutable('tomorrow midnight', new DateTimeZone('UTC')))->getTimestamp();
    expect($rate->freshUntil)->toBe($expectedMidnight);
});

it('hourly strategy aligns freshUntil to the next hour boundary', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 'hourly',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]))
        ->shouldReceive('freshUntil')->andReturn(null);

    Rates::setDriver($driver);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    // freshUntil should be on the next exact hour.
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $expectedNextHour = $now->setTime((int) $now->format('H'), 0)->modify('+1 hour')->getTimestamp();
    expect($rate->freshUntil)->toBe($expectedNextHour);
});

it('integer ttl uses a rolling window', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 1800,
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]))
        ->shouldReceive('freshUntil')->andReturn(null);

    Rates::setDriver($driver);

    $before = time();
    $rate = Rates::get();
    $after = time();

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->freshUntil)->toBeGreaterThanOrEqual($before + 1800);
    expect($rate->freshUntil)->toBeLessThanOrEqual($after + 1800);
});

it('ecb driver provides a fresh-until timestamp', function (): void {
    $driver = new EuropeanCentralBank;

    $freshUntil = $driver->freshUntil();

    expect($freshUntil)->toBeInt();
    expect($freshUntil)->toBeGreaterThan(time());

    // Should be on a weekday (1-5)
    $day = (int) date('N', $freshUntil);
    expect($day)->toBeLessThanOrEqual(5);
});

it('excludes cache metadata from toArray', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    $rate->cachedAt = time();
    $rate->freshUntil = time() + 3600;
    $rate->fromCache = true;

    $array = $rate->toArray();

    expect($array)->not->toHaveKey('cachedAt');
    expect($array)->not->toHaveKey('freshUntil');
    expect($array)->not->toHaveKey('fromCache');
    expect($array)->toHaveKey('rates');
});

it('rate reports fresh when freshUntil is null', function (): void {
    $rate = new Rate;
    $rate->freshUntil = null;

    expect($rate->isFresh())->toBeTrue();
    expect($rate->isStale())->toBeFalse();
});

it('rate reports fresh when within window', function (): void {
    $rate = new Rate;
    $rate->freshUntil = time() + 3600;
    $rate->fromCache = true;

    expect($rate->isFresh())->toBeTrue();
    expect($rate->isStale())->toBeFalse();
});

it('rate reports stale when past window and from cache', function (): void {
    $rate = new Rate;
    $rate->freshUntil = time() - 10;
    $rate->fromCache = true;

    expect($rate->isFresh())->toBeFalse();
    expect($rate->isStale())->toBeTrue();
});

it('flushes a single cached base', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->twice()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get('USD');         // populates cache (call 1)
    Rates::flush('USD');       // forgets it
    Rates::get('USD');         // re-resolves (call 2)
});

it('flushes every cached base', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->times(4)->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961, 'GBP' => 0.8599],
        ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get('USD');  // cache miss → resolve
    Rates::get('EUR');  // cache miss → resolve

    Rates::flush();

    Rates::get('USD');  // cache miss → resolve (was flushed)
    Rates::get('EUR');  // cache miss → resolve (was flushed)
});

it('flush is a no-op when caching is disabled', function (): void {
    config(['rates.cache.enabled' => false]);

    // Should not throw or do anything destructive.
    Rates::flush();
    Rates::flush('USD');

    expect(true)->toBeTrue();
});

it('returns null on cache miss when cache_only is enabled', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.cache_only' => true,
    ]);

    $driver = m::mock(EuropeanCentralBank::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    // Driver should never be called — cache_only blocks live fetches.
    $driver->shouldReceive('process')->never();

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    expect(Rates::get('USD'))->toBeNull();
});

it('serves stale cached values without scheduling a refresh in cache_only mode', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.ttl' => 1,
        'rates.cache.stale_ttl' => 3600,
    ]);

    $driver = m::mock(EuropeanCentralBank::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $driver->shouldReceive('process')->once()->andReturn(new Fluent([
        'date' => '2024-01-02',
        'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
    ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    // Populate cache while in live mode.
    Rates::get();

    // Switch to cache_only and force the entry stale.
    config(['rates.cache.cache_only' => true]);

    $cached = Cache::store('array')->get('rates:USD');
    $cached->freshUntil = time() - 10;
    Cache::store('array')->put('rates:USD', $cached, 3600);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->isStale())->toBeTrue();
});

it('refresh still fetches live in cache_only mode', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.cache.cache_only' => true,
    ]);

    $driver = m::mock(EuropeanCentralBank::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $driver->shouldReceive('process')->once()->andReturn(new Fluent([
        'date' => '2024-01-02',
        'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
    ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    expect(Rates::refresh('USD'))->toBeInstanceOf(Rate::class);

    // Now the cache has it — get() works without a live fetch.
    $rate = Rates::get('USD');
    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->fromCache)->toBeTrue();
});

it('refresh forces a fresh fetch and updates the cache', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
    ]);

    $driver = m::mock(EuropeanCentralBank::class);
    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->twice()->andReturn(new Fluent([
            'date' => '2024-01-02',
            'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
        ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::get('USD');       // cache miss → resolve (call 1)
    Rates::refresh('USD');   // bypasses cache → resolve again (call 2)

    // Subsequent get() should hit the freshly cached entry, not the driver.
    $rate = Rates::get('USD');
    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->fromCache)->toBeTrue();
});
