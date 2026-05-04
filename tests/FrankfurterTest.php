<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Drivers\Driver;
use AtoBeach\Rates\Drivers\Frankfurter;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Http;
use Mockery as m;

it('it can process fluent response', function (): void {
    Http::fake([
        'api.frankfurter.dev/*' => Http::response([
            'amount' => 1.0,
            'base' => 'USD',
            'date' => '2024-01-02',
            'rates' => [
                'EUR' => 0.9123,
                'GBP' => 0.7845,
            ],
        ]),
    ]);

    Rates::setDriver(new Frankfurter);
    Rates::setFallbacks([]);

    $rate = Rates::get();

    expect($rate)->toBeInstanceOf(Rate::class);

    expect($rate->toArray())->toEqual([
        'base' => 'USD',
        'driver' => Frankfurter::class,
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

it('falls back when the response base differs from the requested base', function (): void {
    Http::fake([
        'api.frankfurter.dev/*' => Http::response([
            'amount' => 1.0,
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

    Rates::setDriver(new Frankfurter);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get('EUR')->driver)->toBe('fallback');
});

it('falls back when a successful response has no rates', function (): void {
    Http::fake([
        'api.frankfurter.dev/*' => Http::response([
            'amount' => 1.0,
            'base' => 'USD',
            'date' => '2024-01-02',
        ]),
    ]);

    $fallback = m::mock(Driver::class);
    $fallback->shouldReceive('get')->once()->with('USD')->andReturn(Rate::make([
        'base' => 'USD',
        'driver' => 'fallback',
        'rates' => ['EUR' => 0.9123],
    ]));

    Rates::setDriver(new Frankfurter);
    Rates::setFallbacks([$fallback]);

    expect(Rates::get()->driver)->toBe('fallback');
});
