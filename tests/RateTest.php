<?php

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Arr;

it('can be created with attributes array', function (array $attributes, array $expected) {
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

it('returns empty', function () {
    $rate = new Rate;

    $rate->base = 'USD';
    $rate->driver = 'foo';

    expect($rate->isEmpty())->toBeTrue();
});

it('does not return empty', function () {
    $rate = new Rate;

    $rate->rates = ['EUR' => 0.92];

    expect($rate->isEmpty())->toBeFalse();
});
