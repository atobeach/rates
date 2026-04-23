<?php

use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('can fake rate', function () {
    $rate = Rate::make();

    Rates::fake(['USD' => $rate]);

    expect(Rates::get())->toBe($rate);
    expect(Rates::get('USD'))->toBe($rate);
});

it('can handle multiple fake rates', function () {
    Rates::fake([
        'USD' => $rate1 = Rate::make(),
        'EUR' => $rate2 = Rate::make(),
    ]);

    expect(Rates::get('USD'))->toBe($rate1);
    expect(Rates::get('EUR'))->toBe($rate2);
    expect(Rates::get('GBP'))->toBeFalse();
});

it('can fake rate with asterisks', function () {
    $rate = Rate::make();

    Rates::fake(['US*' => $rate]);

    expect(Rates::get('USD'))->toBe($rate);
});

it('returns false when no fake rate is given', function () {
    Rates::fake();

    expect(Rates::get('USD'))->toBeFalse();
});

it('forwards missing method calls onto rates manager', function () {
    Rates::fake();

    expect(Rates::drivers())->not->toBeEmpty();
});
