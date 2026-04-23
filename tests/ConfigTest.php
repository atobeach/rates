<?php

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Config;
use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('can use config-backed rates', function () {
    config(['rates.testing.enabled' => false]);
    config(['rates.base' => 'USD']);
    config(['rates.driver' => Config::class]);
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

it('will gracefully fall back if no rates are configured for the base', function () {
    config(['rates.testing.enabled' => false]);
    config(['rates.base' => 'USD']);
    config(['rates.driver' => Config::class]);
    config(['rates.fallbacks' => [Driver::class]]);
    config(['rates.config.bases' => []]);

    $rate = new Rate;
    $rate->driver = Driver::class;

    $fallback = $this->mock(Driver::class);
    $fallback->shouldReceive('get')->andReturn($rate);

    $rate = Rates::get('USD');

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->driver)->toEqual(Driver::class);
});
