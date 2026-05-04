<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

it('can be created with attributes array', function (array $attributes, array $expected): void {
    $rate = Rate::make($attributes);

    expect(Arr::only($rate->toArray(), array_keys($expected)))->toBe($expected);
})->with([
    // Camel casing attributes:
    [
        [
            'base' => 'USD',
            'driver' => 'local',
            'provider' => 'foo',
            'source' => 'bar',
        ],
        [
            'base' => 'USD',
            'driver' => 'local',
            'provider' => 'foo',
            'source' => 'bar',
        ],
    ],
    // Snake casing attributes:
    [
        [
            'base' => 'USD',
            'driver' => 'local',
            'provider_name' => 'foo',
        ],
        [
            'base' => 'USD',
            'driver' => 'local',
        ],
    ],
]);

it('returns empty', function (): void {
    $rate = new Rate;

    $rate->base = 'USD';
    $rate->driver = 'foo';

    expect($rate->isEmpty())->toBeTrue();
});

it('returns empty when only metadata is present', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'source' => 'metadata only',
        'date' => '2024-01-02',
        'timestamp' => 1_704_153_601,
    ]);

    expect($rate->isEmpty())->toBeTrue();
});

it('does not return empty', function (): void {
    $rate = new Rate;

    $rate->rates = ['EUR' => 0.92];

    expect($rate->isEmpty())->toBeFalse();
});

it('returns the exchange rate for a target currency', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
    ]);

    expect($rate->rate('EUR'))->toBe(0.92);
    expect($rate->rate(Currency::GBP))->toBe(0.78);
});

it('upper-cases string codes when looking up rates', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    expect($rate->rate('eur'))->toBe(0.92);
});

it('returns null for a missing rate', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    expect($rate->rate('XYZ'))->toBeNull();
});

it('serialises to JSON without cache metadata', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    $rate->cachedAt = time();
    $rate->freshUntil = time() + 3600;
    $rate->fromCache = true;

    $json = json_encode($rate);
    $decoded = json_decode($json, true);

    expect($decoded)->toHaveKey('base');
    expect($decoded)->toHaveKey('rates');
    expect($decoded)->not->toHaveKey('cachedAt');
    expect($decoded)->not->toHaveKey('freshUntil');
    expect($decoded)->not->toHaveKey('fromCache');
});

it('serialises through json_encode via JsonSerializable', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    $encoded = json_encode($rate);

    expect($encoded)->toBeString();
    expect(json_decode($encoded, true))->toMatchArray(['base' => 'USD']);
});

it('returns a Carbon instance from updatedAt() when timestamp is set', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'timestamp' => 1_704_153_601,
    ]);

    expect($rate->updatedAt())->toBeInstanceOf(Carbon::class);
    expect($rate->updatedAt()->getTimestamp())->toBe(1_704_153_601);
});

it('falls back to date when no timestamp is set', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'date' => '2024-01-02',
    ]);

    expect($rate->updatedAt())->toBeInstanceOf(Carbon::class);
    expect($rate->updatedAt()->toDateString())->toBe('2024-01-02');
});

it('returns null from updatedAt() when neither timestamp nor date is set', function (): void {
    $rate = Rate::make(['base' => 'USD', 'driver' => 'test']);

    expect($rate->updatedAt())->toBeNull();
});

it('is macroable', function (): void {
    Rate::macro('inMillions', fn () => array_map(fn (float $v): float => $v * 1_000_000, $this->rates));

    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    expect($rate->inMillions())->toBe(['EUR' => 920000.0]);
});
