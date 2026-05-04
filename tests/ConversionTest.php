<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Conversion;
use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Exceptions\ConversionException;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;

it('converts via the facade with all arguments', function (): void {
    Rates::fake([
        'EUR' => Rate::make(['rates' => ['GBP' => 0.8612]]),
    ]);

    $result = Rates::convert(amount: 5, from: Currency::EUR, to: Currency::GBP);

    expect($result)->toBe('4.31');
});

it('converts via the fluent builder', function (): void {
    Rates::fake([
        'EUR' => Rate::make(['rates' => ['GBP' => 0.8612]]),
    ]);

    $result = Rates::convert(5)
        ->from(Currency::EUR)
        ->to(Currency::GBP);

    expect($result)->toBe('4.31');
});

it('converts from a Rate instance', function (): void {
    $rate = Rate::make([
        'base' => 'EUR',
        'driver' => 'test',
        'rates' => ['GBP' => 0.8612, 'JPY' => 161.52],
    ]);

    expect($rate->convert(100, to: Currency::GBP))->toBe('86.12');
    expect($rate->convert(100, to: Currency::JPY))->toBe('16152');
});

it('converts using the fluent builder from a Rate instance', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
    ]);

    $conversion = $rate->convert(10);

    expect($conversion)->toBeInstanceOf(Conversion::class);
    expect($conversion->to(Currency::EUR))->toBe('9.20');
    expect($conversion->to(Currency::GBP))->toBe('7.80');
});

it('accepts string currency codes', function (): void {
    $rate = Rate::make([
        'base' => 'EUR',
        'driver' => 'test',
        'rates' => ['GBP' => 0.8612],
    ]);

    expect($rate->convert(5, to: 'GBP'))->toBe('4.31');
});

it('respects minor units for zero-decimal currencies', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['JPY' => 155.23],
    ]);

    // JPY has 0 minor units
    expect($rate->convert(10, to: Currency::JPY))->toBe('1552');
});

it('respects minor units for three-decimal currencies', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['BHD' => 0.376],
    ]);

    // BHD has 3 minor units
    expect($rate->convert(10, to: Currency::BHD))->toBe('3.760');
});

it('allows overriding precision', function (): void {
    $rate = Rate::make([
        'base' => 'EUR',
        'driver' => 'test',
        'rates' => ['GBP' => 0.8612],
    ]);

    expect($rate->convert(5)->to(Currency::GBP, precision: 4))->toBe('4.3060');
    expect($rate->convert(5)->to(Currency::GBP, precision: 0))->toBe('4');
});

it('throws when target currency is not in rates', function (): void {
    $rate = Rate::make([
        'base' => 'EUR',
        'driver' => 'test',
        'rates' => ['GBP' => 0.8612],
    ]);

    $rate->convert(5)->to(Currency::JPY);
})->throws(ConversionException::class, 'No exchange rate available for [JPY] from base [EUR].');

it('throws when no source currency is set', function (): void {
    $conversion = new Conversion(5);

    $conversion->to(Currency::GBP);
})->throws(ConversionException::class, 'No source currency specified.');

it('throws a conversion exception for invalid amount strings', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    $rate->convert('1e3', to: Currency::EUR);
})->throws(ConversionException::class, 'Invalid conversion amount [1e3].');

it('normalizes decimal amount strings for bcmath', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92],
    ]);

    expect($rate->convert('.5', to: Currency::EUR))->toBe('0.46');
});

it('uses bcmath for precise multiplication', function (): void {
    // This test verifies that we don't lose precision due to
    // floating-point multiplication. 0.1 + 0.2 != 0.3 in IEEE 754,
    // but bcmul("100", "0.003", 14) is exact.
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['FOO' => 0.003],
    ]);

    // 100 * 0.003 should be exactly 0.30, not 0.30000000000000004
    expect($rate->convert(100, to: 'FOO'))->toBe('0.30');
});

it('rounds correctly with half-up rounding', function (): void {
    // 5 * 0.8615 = 4.3075 → rounds to 4.31 (half-up)
    expect(Conversion::bcround('4.3075', 2))->toBe('4.31');

    // 5 * 0.8614 = 4.3070 → rounds to 4.31
    expect(Conversion::bcround('4.3070', 2))->toBe('4.31');

    // 4.3050 → rounds to 4.31 (half-up: 5 rounds up)
    expect(Conversion::bcround('4.3050', 2))->toBe('4.31');

    // 4.3049 → rounds to 4.30
    expect(Conversion::bcround('4.3049', 2))->toBe('4.30');

    // Negative values
    expect(Conversion::bcround('-4.3075', 2))->toBe('-4.31');
});

it('handles the fake convert shortcut', function (): void {
    Rates::fake([
        'USD' => Rate::make(['rates' => ['EUR' => 0.92]]),
    ]);

    $result = Rates::convert(amount: 100, from: 'USD', to: 'EUR');

    expect($result)->toBe('92.00');
});

it('handles the fake convert shortcut with a configured conversion base', function (): void {
    config(['rates.conversion.base' => 'GBP']);

    $fake = Rates::fake([
        'GBP' => Rate::make(['rates' => ['USD' => 1.25, 'EUR' => 1.15]]),
    ]);

    $result = Rates::convert(amount: 25, from: 'USD', to: 'EUR');

    expect($result)->toBe('23.00');
    $fake->assertGot('GBP');
    $fake->assertNotGot('USD');
});

it('caches the resolved rate across multiple to() calls', function (): void {
    Rates::fake([
        'EUR' => Rate::make(['rates' => ['GBP' => 0.8612, 'USD' => 1.0961, 'JPY' => 161.52]]),
    ]);

    $conversion = Rates::convert(10)->from(Currency::EUR);

    // Multiple to() calls should reuse the same rate without extra lookups.
    expect($conversion->to(Currency::GBP))->toBe('8.61');
    expect($conversion->to(Currency::USD))->toBe('10.96');
    expect($conversion->to(Currency::JPY))->toBe('1615');
});

it('converts between non-base currencies through the configured conversion base', function (): void {
    config(['rates.conversion.base' => 'GBP']);

    Rates::setDriver(fakeRateDriver(['USD' => 1.25, 'EUR' => 1.15]));
    Rates::setFallbacks([]);

    expect(Rates::convert(25, 'USD', 'EUR'))->toBe('23.00');
});

it('converts from the configured conversion base to a target currency', function (): void {
    config(['rates.conversion.base' => 'GBP']);

    Rates::setDriver(fakeRateDriver(['USD' => 1.25, 'EUR' => 1.15]));
    Rates::setFallbacks([]);

    expect(Rates::convert(10, 'GBP', 'USD'))->toBe('12.50');
});

it('converts from a source currency back to the configured conversion base', function (): void {
    config(['rates.conversion.base' => 'GBP']);

    Rates::setDriver(fakeRateDriver(['USD' => 1.25, 'EUR' => 1.15]));
    Rates::setFallbacks([]);

    expect(Rates::convert(25, 'USD', 'GBP'))->toBe('20.00');
});

it('accepts Currency enum on Rates::get()', function (): void {
    Rates::fake([
        'EUR' => Rate::make(['rates' => ['GBP' => 0.8612]]),
    ]);

    $rate = Rates::get(Currency::EUR);

    expect($rate)->toBeInstanceOf(Rate::class);
    expect($rate->base)->toBe('EUR');
});

it('converts to many target currencies in one call', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78, 'JPY' => 155.23],
    ]);

    $result = $rate->convert(100)->toMany([Currency::EUR, 'GBP', Currency::JPY]);

    expect($result)->toBe([
        'EUR' => '92.00',
        'GBP' => '78.00',
        'JPY' => '15523',
    ]);
});

it('exposes convertMany() shortcut on Rate', function (): void {
    $rate = Rate::make([
        'base' => 'USD',
        'driver' => 'test',
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
    ]);

    expect($rate->convertMany(100, ['EUR', 'GBP']))->toBe([
        'EUR' => '92.00',
        'GBP' => '78.00',
    ]);
});
