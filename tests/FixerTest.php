<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Drivers\Fixer;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery as m;

it('it can process fluent response', function (): void {
    Http::fake([
        'data.fixer.io/*' => Http::response([
            'success' => true,
            'timestamp' => 1_704_153_601,
            'base' => 'EUR',
            'date' => '2024-01-02',
            'rates' => [
                'USD' => 1.0961,
                'GBP' => 0.8599,
            ],
        ]),
    ]);

    Rates::setDriver(new Fixer);
    Rates::setFallbacks([]);

    $rate = Rates::get('EUR');

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'EUR',
        'driver' => Fixer::class,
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

    Http::fake([
        'data.fixer.io/*' => Http::response([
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

    Rates::setDriver(new Fixer);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get())->toBeInstanceOf(Rate::class);
});

it('falls back when the response base differs from the requested base', function (): void {
    Http::fake([
        'data.fixer.io/*' => Http::response([
            'success' => true,
            'timestamp' => 1_704_153_601,
            'base' => 'USD',
            'date' => '2024-01-02',
            'rates' => ['EUR' => 0.9123],
        ]),
    ]);

    $fallback = m::mock(Driver::class);
    $fallback->shouldReceive('get')->once()->with('EUR')->andReturn(Rate::make([
        'base' => 'EUR',
        'driver' => 'fallback',
        'rates' => ['USD' => 1.0961],
    ]));

    Rates::setDriver(new Fixer);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get('EUR')->driver)->toBe('fallback');
});
