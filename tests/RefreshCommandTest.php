<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Commands\Refresh;
use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Cache;
use Mockery as m;

it('refreshes the configured bases when none are passed', function (): void {
    config(['rates.bases' => ['USD', 'EUR']]);

    $driver = m::mock(Driver::class);
    $driver->shouldReceive('freshUntil')->andReturn(null);
    $driver->shouldReceive('get')->twice()->andReturnUsing(fn (string $base): Rate => Rate::make([
        'base' => $base,
        'driver' => $driver::class,
        'rates' => ['EUR' => 1.0, 'USD' => 1.0961, 'GBP' => 0.8599],
    ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    $this->artisan(Refresh::class)->assertSuccessful();
});

it('refreshes only the bases passed as arguments', function (): void {
    config(['rates.bases' => ['USD', 'EUR']]);

    $driver = m::mock(Driver::class);
    $driver->shouldReceive('freshUntil')->andReturn(null);
    $driver->shouldReceive('get')->once()->andReturnUsing(fn (string $base): Rate => Rate::make([
        'base' => $base,
        'driver' => $driver::class,
        'rates' => ['EUR' => 1.0, 'GBP' => 0.8599],
    ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    $this->artisan(Refresh::class, ['bases' => ['EUR']])->assertSuccessful();
});

it('reports a failure exit code when a base cannot be resolved', function (): void {
    $driver = m::mock(Driver::class);
    $driver->shouldReceive('freshUntil')->andReturn(null);
    $driver->shouldReceive('get')->once()->andReturn(null);

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    $this->artisan(Refresh::class, ['bases' => ['XYZ']])->assertFailed();
});

it('skips cached bases when --if-empty is passed', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.bases' => ['USD', 'EUR'],
    ]);

    Cache::store('array')->put('rates:USD', Rate::make(['base' => 'USD', 'rates' => ['EUR' => 0.92]]), 3600);

    $driver = m::mock(Driver::class);
    $driver->shouldReceive('freshUntil')->andReturn(null);
    $driver->shouldReceive('get')->once()->with('EUR')->andReturnUsing(fn (string $base): Rate => Rate::make([
        'base' => $base,
        'driver' => $driver::class,
        'rates' => ['USD' => 1.09],
    ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    $this->artisan(Refresh::class, ['--if-empty' => true])->assertSuccessful();
});

it('exits early with --if-empty when every base is already cached', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.bases' => ['USD'],
    ]);

    Cache::store('array')->put('rates:USD', Rate::make(['base' => 'USD']), 3600);

    $driver = m::mock(Driver::class);
    $driver->shouldReceive('freshUntil')->andReturn(null);
    $driver->shouldReceive('get')->never();

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    $this->artisan(Refresh::class, ['--if-empty' => true])->assertSuccessful();
});

it('falls back to config("rates.base") when neither bases nor args are set', function (): void {
    config(['rates.bases' => null, 'rates.base' => 'USD']);

    $driver = m::mock(Driver::class);
    $driver->shouldReceive('freshUntil')->andReturn(null);
    $driver->shouldReceive('get')->once()->andReturnUsing(fn (string $base): Rate => Rate::make([
        'base' => $base,
        'driver' => $driver::class,
        'rates' => ['EUR' => 1.0, 'USD' => 1.0961],
    ]));

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    $this->artisan(Refresh::class)->assertSuccessful();
});
