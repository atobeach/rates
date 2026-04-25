<?php

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Currency;

it('has the correct minor units for standard currencies', function () {
    expect(Currency::USD->minorUnits())->toBe(2);
    expect(Currency::EUR->minorUnits())->toBe(2);
    expect(Currency::GBP->minorUnits())->toBe(2);
});

it('has zero minor units for zero-decimal currencies', function () {
    expect(Currency::JPY->minorUnits())->toBe(0);
    expect(Currency::KRW->minorUnits())->toBe(0);
    expect(Currency::VND->minorUnits())->toBe(0);
});

it('has three minor units for three-decimal currencies', function () {
    expect(Currency::BHD->minorUnits())->toBe(3);
    expect(Currency::KWD->minorUnits())->toBe(3);
    expect(Currency::OMR->minorUnits())->toBe(3);
});

it('provides human-readable labels', function () {
    expect(Currency::EUR->label())->toBe('Euro');
    expect(Currency::USD->label())->toBe('US Dollar');
    expect(Currency::GBP->label())->toBe('British Pound');
    expect(Currency::JPY->label())->toBe('Japanese Yen');
});

it('can be created from string values', function () {
    expect(Currency::from('EUR'))->toBe(Currency::EUR);
    expect(Currency::from('USD'))->toBe(Currency::USD);
    expect(Currency::tryFrom('INVALID'))->toBeNull();
});
