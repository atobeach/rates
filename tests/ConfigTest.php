<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Contracts\Driver;
use AtoBeach\Rates\Drivers\Config;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('can use config-backed rates', function (): void {
    config(['rates.base' => 'USD']);
    config(['rates.driver' => 'config']);
    config(['rates.fallbacks' => []]);
    config(['rates.config.source' => 'Static Configuration']);
    config(['rates.config.date' => '2024-01-02']);
    config(['rates.config.bases' => [
        'USD' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]]);

    $rate = Rates::get('USD');

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => Config::class,
        'provider' => 'config',
        'source' => 'Static Configuration',
        'date' => '2024-01-02',
        'timestamp' => null,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});

it('will gracefully fall back if no rates are configured for the base', function (): void {
    config(['rates.base' => 'USD']);
    config(['rates.driver' => 'config']);
    config(['rates.fallbacks' => ['fallback-spy']]);
    config(['rates.config.bases' => []]);

    $rate = new Rate;
    $rate->driver = 'fallback-spy';

    $fallback = $this->mock(Driver::class);
    $fallback->shouldReceive('get')->andReturn($rate);

    Rates::extend('fallback-spy', fn () => $fallback);

    $rate = Rates::get('USD');

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->driver)->toEqual('fallback-spy');
});
