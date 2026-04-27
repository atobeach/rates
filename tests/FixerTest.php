<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Drivers\Fixer;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;
use Mockery as m;

it('it can process fluent response', function (): void {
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
        'driver' => $driver::class,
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

it('it falls back and logs when the api returns a failure response', function (): void {
    Log::shouldReceive('warning')
        ->once()
        ->with(m::on(fn ($message): bool => str_contains((string) $message, 'fixer') && str_contains((string) $message, 'valid API Access Key')));

    $fallback = m::mock(Driver::class)->shouldAllowMockingProtectedMethods();
    $fallback->shouldReceive('get')->once()->andReturn(new Rate);

    $driver = m::mock(Fixer::class)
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

    Rates::setDriver($driver);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get())->toBeInstanceOf(Rate::class);
});
