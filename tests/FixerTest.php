<?php

namespace AtoBeach\Rates\Tests;

use Illuminate\Support\Fluent;
use Mockery as m;
use AtoBeach\Rates\Drivers\Fixer;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('it can process fluent response', function () {
    $driver = m::mock(Fixer::class);

    $attributes = [
        'success' => true,
        'timestamp' => 1_704_153_601,
        'base' => 'EUR',
        'date' => '2024-01-02',
        'rates' => [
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
        'provider' => 'fixer',
        'source' => 'Fixer',
        'date' => '2024-01-02',
        'timestamp' => 1_704_153_601,
        'rates' => [
            'USD' => 1.0961,
            'GBP' => 0.8599,
        ],
    ]);
});
