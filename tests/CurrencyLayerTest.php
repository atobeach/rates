<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\CurrencyLayer;
use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;
use Mockery as m;

it('it can process fluent response', function (): void {
    Http::fake([
        'api.currencylayer.com/*' => Http::response([
            'success' => true,
            'terms' => 'https://currencylayer.com/terms',
            'privacy' => 'https://currencylayer.com/privacy',
            'timestamp' => 1_704_153_601,
            'source' => 'USD',
            'quotes' => [
                'USDEUR' => 0.9123,
                'USDGBP' => 0.7845,
            ],
        ]),
    ]);

    Rates::setDriver(new CurrencyLayer);
    Rates::setFallbacks([]);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => CurrencyLayer::class,
        'provider' => 'currencylayer',
        'source' => 'CurrencyLayer',
        'date' => date('Y-m-d', 1_704_153_601),
        'timestamp' => 1_704_153_601,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});

it('falls back when the response source differs from the requested base', function (): void {
    Http::fake([
        'api.currencylayer.com/*' => Http::response([
            'success' => true,
            'timestamp' => 1_704_153_601,
            'source' => 'USD',
            'quotes' => ['USDEUR' => 0.9123],
        ]),
    ]);

    $fallback = m::mock(Driver::class);
    $fallback->shouldReceive('get')->once()->with('EUR')->andReturn(Rate::make([
        'base' => 'EUR',
        'driver' => 'fallback',
        'rates' => ['USD' => 1.0961],
    ]));

    Rates::setDriver(new CurrencyLayer);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get('EUR')->driver)->toBe('fallback');
});
