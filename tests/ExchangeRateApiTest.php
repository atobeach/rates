<?php

namespace AtoBeach\Rates\Tests;

use Illuminate\Support\Fluent;
use Mockery as m;
use AtoBeach\Rates\Drivers\ExchangeRateApi;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('it can process fluent response', function () {
    $driver = m::mock(ExchangeRateApi::class)->makePartial();

    $response = new Fluent([
        'result' => 'success',
        'base_code' => 'USD',
        'time_last_update_unix' => 1_704_153_601,
        'time_last_update_utc' => 'Tue, 02 Jan 2024 00:00:01 +0000',
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);

    $driver
        ->shouldAllowMockingProtectedMethods()
        ->shouldReceive('process')->once()->andReturn($response);

    Rates::setDriver($driver);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => get_class($driver),
        'provider' => 'exchangerate-api',
        'source' => 'ExchangeRate-API',
        'date' => date('Y-m-d', 1_704_153_601),
        'timestamp' => 1_704_153_601,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});

it('it can make requests with a key', function () {
    config(['rates.exchange_rate_api.key' => 'ABC1234']);

    $driver = m::mock(ExchangeRateApi::class);
    $driver->makePartial();

    expect($driver->url('USD'))->toEqual('https://v6.exchangerate-api.com/v6/ABC1234/latest/USD');
});

it('it can make requests without a key', function () {
    $driver = m::mock(ExchangeRateApi::class);
    $driver->makePartial();

    expect($driver->url('USD'))->toEqual('https://open.er-api.com/v6/latest/USD');
});
