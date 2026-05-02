<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\ExchangeRateHost;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;

it('it can process fluent response', function (): void {
    Http::fake([
        'api.exchangerate.host/*' => Http::response([
            'success' => true,
            'timestamp' => 1_704_153_601,
            'source' => 'USD',
            'quotes' => [
                'USDEUR' => 0.9123,
                'USDGBP' => 0.7845,
            ],
        ]),
    ]);

    Rates::setDriver(new ExchangeRateHost);
    Rates::setFallbacks([]);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => ExchangeRateHost::class,
        'provider' => 'exchangerate.host',
        'source' => 'exchangerate.host',
        'date' => date('Y-m-d', 1_704_153_601),
        'timestamp' => 1_704_153_601,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});
