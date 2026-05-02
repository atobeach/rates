<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\OpenExchangeRates;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;

it('it can process fluent response', function (): void {
    Http::fake([
        'openexchangerates.org/*' => Http::response([
            'disclaimer' => 'Usage subject to terms.',
            'license' => 'https://openexchangerates.org/license',
            'timestamp' => 1_704_153_601,
            'base' => 'USD',
            'rates' => [
                'EUR' => 0.9123,
                'GBP' => 0.7845,
            ],
        ]),
    ]);

    Rates::setDriver(new OpenExchangeRates);
    Rates::setFallbacks([]);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => OpenExchangeRates::class,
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
