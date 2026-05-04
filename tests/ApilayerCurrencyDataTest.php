<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\ApilayerCurrencyData;
use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery as m;

it('it can process fluent response', function (): void {
    Http::fake([
        'api.apilayer.com/*' => Http::response([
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

    Rates::setDriver(new ApilayerCurrencyData);
    Rates::setFallbacks([]);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => ApilayerCurrencyData::class,
        'provider' => 'apilayer_currency_data',
        'source' => 'Apilayer Currency Data',
        'date' => gmdate('Y-m-d', 1_704_153_601),
        'timestamp' => 1_704_153_601,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});

it('it falls back and logs when the api returns a failure response', function (): void {
    Log::shouldReceive('warning')
        ->once()
        ->with(m::on(fn ($message): bool => str_contains((string) $message, 'apilayer_currency_data') && str_contains((string) $message, 'valid API Access Key')));

    Http::fake([
        'api.apilayer.com/*' => Http::response([
            'success' => false,
            'error' => [
                'code' => 101,
                'type' => 'invalid_access_key',
                'info' => 'You have not supplied a valid API Access Key.',
            ],
        ]),
    ]);

    $fallback = m::mock(Driver::class);
    $fallback->shouldReceive('get')->once()->andReturn(new Rate);

    Rates::setDriver(new ApilayerCurrencyData);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get())->toBeInstanceOf(Rate::class);
});

it('it sends the apikey header on http calls', function (): void {
    config()->set('rates.apilayer_currency_data.key', 'test-key-123');

    Http::fake([
        'api.apilayer.com/*' => Http::response([
            'success' => true,
            'timestamp' => 1_704_153_601,
            'source' => 'USD',
            'quotes' => ['USDEUR' => 0.9],
        ], 200),
    ]);

    Rates::setDriver(new ApilayerCurrencyData);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    Http::assertSent(fn ($request) => $request->hasHeader('apikey', 'test-key-123'));
});

it('falls back when the response source differs from the requested base', function (): void {
    Http::fake([
        'api.apilayer.com/*' => Http::response([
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

    Rates::setDriver(new ApilayerCurrencyData);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get('EUR')->driver)->toBe('fallback');
});
