<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Commands\Status;
use AtoBeach\Rates\Drivers\Frankfurter;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

function runStatus(array $args = []): string
{
    Artisan::call(Status::class, $args);

    return Artisan::output();
}

it('shows fresh state for a populated base', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.bases' => ['USD'],
    ]);

    Cache::store('array')->put('rates:USD', Rate::make([
        'base' => 'USD',
        'driver' => Frankfurter::class,
        'source' => 'Frankfurter',
        'rates' => ['EUR' => 0.92],
        'cachedAt' => time() - 60,
        'freshUntil' => time() + 3600,
    ]), 3600);

    $output = runStatus();

    expect($output)->toContain('USD');
    expect($output)->toContain('fresh');
    expect($output)->toContain('Frankfurter');
});

it('shows missing state when a configured base has no cache entry', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.bases' => ['USD'],
    ]);

    $output = runStatus();

    expect($output)->toContain('USD');
    expect($output)->toContain('missing');
});

it('shows stale state when a cached rate has expired its freshness window', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
        'rates.bases' => ['USD'],
    ]);

    Cache::store('array')->put('rates:USD', Rate::make([
        'base' => 'USD',
        'driver' => Frankfurter::class,
        'rates' => ['EUR' => 0.92],
        'cachedAt' => time() - 7200,
        'freshUntil' => time() - 60,
    ]), 3600);

    $output = runStatus();

    expect($output)->toContain('stale');
});

it('warns when caching is disabled', function (): void {
    config([
        'rates.cache.enabled' => false,
        'rates.bases' => ['USD'],
    ]);

    $output = runStatus();

    expect($output)->toContain('Caching is disabled');
});

it('warns when no bases are configured', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.bases' => [],
    ]);

    $output = runStatus();

    expect($output)->toContain('No bases configured');
});

it('accepts bases passed as arguments', function (): void {
    config([
        'rates.cache.enabled' => true,
        'rates.cache.store' => 'array',
    ]);

    Cache::store('array')->put('rates:EUR', Rate::make([
        'base' => 'EUR',
        'driver' => Frankfurter::class,
        'rates' => ['USD' => 1.09],
        'cachedAt' => time() - 60,
        'freshUntil' => time() + 3600,
    ]), 3600);

    $output = runStatus(['bases' => ['eur']]);

    expect($output)->toContain('EUR');
    expect($output)->toContain('fresh');
});
