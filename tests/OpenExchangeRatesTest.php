<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\OpenExchangeRates;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;
use Mockery as m;

it('it can process fluent response', function (): void {
    $driver = m::mock(OpenExchangeRates::class);

    $attributes = [
        'disclaimer' => 'Usage subject to terms.',
        'license' => 'https://openexchangerates.org/license',
        'timestamp' => 1_704_153_601,
        'base' => 'USD',
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ];

    $driver
        ->makePartial()
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn(new Fluent($attributes));

    Rates::setDriver($driver);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => $driver::class,
        'provider' => 'openexchangerates',
        'source' => 'Open Exchange Rates',
        'date' => gmdate('Y-m-d', 1_704_153_601),
        'timestamp' => 1_704_153_601,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});
