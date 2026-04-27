<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Exceptions\DriverDoesNotExistException;
use AtoBeach\Rates\Exceptions\RatesUnavailableException;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Mockery as m;

it('falls back to the next driver when the primary returns null', function (): void {
    $primary = m::mock(Driver::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $primary->shouldReceive('process')
        ->once()
        ->andReturn(null);

    $fallback = m::mock(Driver::class);
    $fallback->shouldReceive('get')
        ->once()
        ->andReturn(new Rate);

    Rates::setDriver($primary);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get())->toBeInstanceOf(Rate::class);
});

it('returns null when no driver in the chain produces a rate', function (): void {
    $driver = m::mock(Driver::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $driver->shouldReceive('process')
        ->once()
        ->andReturn(null);

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    expect(Rates::get())->toBeNull();
});

it('throws an exception when the driver does not exist', function (): void {
    config(['rates.driver' => 'Test']);

    Rates::get();
})->throws(DriverDoesNotExistException::class);

it('returns the rate from getOrFail when the chain produces one', function (): void {
    $primary = m::mock(Driver::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $primary->shouldReceive('get')->once()->andReturn(Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]));

    Rates::setDriver($primary);
    Rates::setFallbacks([]);

    expect(Rates::getOrFail())->toBeInstanceOf(Rate::class);
});

it('throws RatesUnavailableException when no driver produces a rate', function (): void {
    config(['rates.base' => 'GBP']);

    $driver = m::mock(Driver::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $driver->shouldReceive('process')->once()->andReturn(null);

    Rates::setDriver($driver);
    Rates::setFallbacks([]);

    Rates::getOrFail();
})->throws(RatesUnavailableException::class, 'No driver in the chain produced rates for base [GBP].');
