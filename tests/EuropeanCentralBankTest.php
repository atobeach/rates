<?php

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Commands\Update;
use AtoBeach\Rates\Drivers\EuropeanCentralBank;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Fluent;
use Mockery as m;

it('can update reference file', function () {
    config([
        'rates.ecb.local.url' => 'http://example.com',
    ]);

    Http::fake([
        'http://example.com' => Http::response(file_get_contents(__DIR__.'/fixtures/eurofxref-daily.xml')),
    ]);

    $this->artisan(Update::class)->assertSuccessful();

    expect(database_path('ecb/eurofxref-daily.xml'))->toBeFile();
});

it('can process fluent response', function () {
    $driver = m::mock(EuropeanCentralBank::class);

    $attributes = [
        'date' => '2024-01-02',
        'rates' => [
            'EUR' => 1.0,
            'USD' => 1.0961,
            'GBP' => 0.8599,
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
        'provider' => 'ecb',
        'source' => 'European Central Bank',
        'date' => '2024-01-02',
        'timestamp' => null,
        'rates' => [
            'EUR' => 1.0,
            'USD' => 1.0961,
            'GBP' => 0.8599,
        ],
    ]);
});

it('can read from the reference file for the euro base', function () {
    config(['rates.testing.enabled' => false]);
    config(['rates.base' => 'EUR']);
    config(['rates.driver' => EuropeanCentralBank::class]);
    config(['rates.ecb.local.path' => __DIR__.'/fixtures/eurofxref-daily.xml']);

    $rate = Rates::get('EUR');

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'EUR',
        'driver' => EuropeanCentralBank::class,
        'provider' => 'ecb',
        'source' => 'European Central Bank',
        'date' => '2024-01-02',
        'timestamp' => null,
        'rates' => [
            'EUR' => 1.0,
            'USD' => 1.0961,
            'GBP' => 0.8599,
            'JPY' => 155.23,
        ],
    ]);
});

it('can rebase rates for a non-euro base', function () {
    config(['rates.testing.enabled' => false]);
    config(['rates.base' => 'USD']);
    config(['rates.driver' => EuropeanCentralBank::class]);
    config(['rates.ecb.local.path' => __DIR__.'/fixtures/eurofxref-daily.xml']);

    $rate = Rates::get('USD');

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->base)->toEqual('USD');
    expect($rate->rates['USD'])->toEqual(1.0);
    // bcmath rebase is more precise than native float division,
    // so we compare to a known string-precision value.
    expect($rate->rates['EUR'])->toEqualWithDelta(1 / 1.0961, 0.00000000000001);
});
