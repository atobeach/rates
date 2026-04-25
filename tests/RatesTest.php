<?php

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Exceptions\DriverDoesNotExistException;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Mockery as m;

it('can fallback to other drivers', function () {
    $fallback = m::mock(Driver::class)
        ->shouldAllowMockingProtectedMethods();

    $fallback->shouldReceive('get')
        ->once()
        ->andReturn(new Rate);

    $driver = m::mock(Driver::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $driver->shouldReceive('process')
        ->once()
        ->andReturn(false);

    $driver->fallback($fallback);

    Rates::setDriver($driver);

    $this->assertInstanceOf(Rate::class, Rates::get());
});

it('throws an exception when the driver does not exist', function () {
    config(['rates.driver' => 'Test']);

    Rates::get();
})->throws(DriverDoesNotExistException::class);
