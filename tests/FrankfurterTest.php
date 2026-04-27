<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Frankfurter;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;
use Mockery as m;

it('it can process fluent response', function (): void {
    $driver = m::mock(Frankfurter::class)->makePartial();

    $response = new Fluent([
        'amount' => 1.0,
        'base' => 'USD',
        'date' => '2024-01-02',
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
        'driver' => $driver::class,
        'provider' => 'frankfurter',
        'source' => 'European Central Bank',
        'date' => '2024-01-02',
        'timestamp' => null,
        'rates' => [
            'EUR' => 0.9123,
            'GBP' => 0.7845,
        ],
    ]);
});
