<?php

namespace AtoBeach\Rates\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;
use Mockery as m;
use AtoBeach\Rates\Drivers\ApilayerCurrencyData;
use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('it can process fluent response', function () {
    $driver = m::mock(ApilayerCurrencyData::class);

    $attributes = [
        'success' => true,
        'terms' => 'https://currencylayer.com/terms',
        'privacy' => 'https://currencylayer.com/privacy',
        'timestamp' => 1_704_153_601,
        'source' => 'USD',
        'quotes' => [
            'USDEUR' => 0.9123,
            'USDGBP' => 0.7845,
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
        'driver' => get_class($driver),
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

it('it falls back and logs when the api returns a failure response', function () {
    Log::shouldReceive('warning')
        ->once()
        ->with(m::on(fn ($message) => str_contains($message, 'apilayer_currency_data') && str_contains($message, 'valid API Access Key')));

    $fallback = m::mock(Driver::class)->shouldAllowMockingProtectedMethods();
    $fallback->shouldReceive('get')->once()->andReturn(new Rate);

    $driver = m::mock(ApilayerCurrencyData::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $driver->shouldReceive('process')->once()->andReturn(new Fluent([
        'success' => false,
        'error' => [
            'code' => 101,
            'type' => 'invalid_access_key',
            'info' => 'You have not supplied a valid API Access Key.',
        ],
    ]));

    $driver->fallback($fallback);

    Rates::setDriver($driver);

    expect(Rates::get())->toBeInstanceOf(Rate::class);
});

it('it sends the apikey header on http calls', function () {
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
