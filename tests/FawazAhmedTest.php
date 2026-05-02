<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\FawazAhmed;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;

it('it can process fluent response', function (): void {
    Http::fake([
        'cdn.jsdelivr.net/*' => Http::response([
            'date' => '2024-01-02',
            'usd' => [
                'eur' => 0.9123,
                'gbp' => 0.7845,
            ],
        ]),
    ]);

    Rates::setDriver(new FawazAhmed);
    Rates::setFallbacks([]);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => FawazAhmed::class,
        'provider' => 'fawazahmed',
        'source' => 'Fawaz Ahmed Currency API',
        'date' => '2024-01-02',
        'timestamp' => null,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});

it('it builds urls with lowercase base', function (): void {
    expect((new FawazAhmed)->url('USD'))
        ->toEqual('https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json');
});
