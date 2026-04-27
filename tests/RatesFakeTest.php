<?php

declare(strict_types=1);

use AtoBeach\Rates\Currency;
use AtoBeach\Rates\Facades\Rates;
use AtoBeach\Rates\Rate;
use PHPUnit\Framework\AssertionFailedError;

it('can fake rate', function (): void {
    $rate = Rate::make();

    Rates::fake(['USD' => $rate]);

    expect(Rates::get())->toBe($rate);
    expect(Rates::get('USD'))->toBe($rate);
});

it('can handle multiple fake rates', function (): void {
    Rates::fake([
        'USD' => $rate1 = Rate::make(),
        'EUR' => $rate2 = Rate::make(),
    ]);

    expect(Rates::get('USD'))->toBe($rate1);
    expect(Rates::get('EUR'))->toBe($rate2);
    expect(Rates::get('GBP'))->toBeNull();
});

it('can fake rate with asterisks', function (): void {
    $rate = Rate::make();

    Rates::fake(['US*' => $rate]);

    expect(Rates::get('USD'))->toBe($rate);
});

it('returns null when no fake rate is given', function (): void {
    Rates::fake();

    expect(Rates::get('USD'))->toBeNull();
});

it('forwards missing method calls onto rates manager', function (): void {
    Rates::fake();

    expect(Rates::drivers())->not->toBeEmpty();
});

it('asserts that a base was fetched', function (): void {
    $fake = Rates::fake(['USD' => Rate::make()]);

    Rates::get('USD');

    $fake->assertGot('USD');
    $fake->assertGot(Currency::USD);
});

it('fails assertGot when the base was not fetched', function (): void {
    $fake = Rates::fake();

    $fake->assertGot('GBP');
})->throws(AssertionFailedError::class, 'Rates were not fetched for base [GBP].');

it('asserts that a base was not fetched', function (): void {
    $fake = Rates::fake(['USD' => Rate::make()]);

    Rates::get('USD');

    $fake->assertNotGot('GBP');
});

it('asserts that a fetched base matches a closure truth test', function (): void {
    $fake = Rates::fake(['USD' => Rate::make()]);

    Rates::get('USD');

    $fake->assertGot(fn (string $base): bool => str_starts_with($base, 'US'));
});

it('fails assertGot when no fetched base matches the closure', function (): void {
    $fake = Rates::fake();

    Rates::get('USD');

    $fake->assertGot(fn (string $base): bool => str_starts_with($base, 'EU'));
})->throws(AssertionFailedError::class, 'No rates were fetched matching the given truth test.');

it('asserts that no fetched base matches a closure truth test', function (): void {
    $fake = Rates::fake();

    Rates::get('USD');

    $fake->assertNotGot(fn (string $base): bool => str_starts_with($base, 'EU'));
});

it('fails assertNotGot when a fetched base matches the closure', function (): void {
    $fake = Rates::fake();

    Rates::get('USD');

    $fake->assertNotGot(fn (string $base): bool => str_starts_with($base, 'US'));
})->throws(AssertionFailedError::class, 'Rates were unexpectedly fetched matching the given truth test.');

it('fails assertNotGot when the base was fetched', function (): void {
    $fake = Rates::fake(['USD' => Rate::make()]);

    Rates::get('USD');

    $fake->assertNotGot('USD');
})->throws(AssertionFailedError::class, 'Rates were unexpectedly fetched for base [USD].');

it('asserts nothing was fetched', function (): void {
    $fake = Rates::fake();

    $fake->assertNothingFetched();
});

it('fails assertNothingFetched when something was fetched', function (): void {
    $fake = Rates::fake();

    Rates::get('USD');

    $fake->assertNothingFetched();
})->throws(AssertionFailedError::class);

it('asserts that a base was produced by a specific driver', function (): void {
    $fake = Rates::fake([
        'USD' => Rate::make(['driver' => 'AtoBeach\\Rates\\Drivers\\Frankfurter']),
    ]);

    Rates::get('USD');

    $fake->assertGotFromDriver('USD', 'AtoBeach\\Rates\\Drivers\\Frankfurter');
    $fake->assertGotFromDriver(Currency::USD, 'AtoBeach\\Rates\\Drivers\\Frankfurter');
});

it('fails assertGotFromDriver when the driver does not match', function (): void {
    $fake = Rates::fake([
        'USD' => Rate::make(['driver' => 'AtoBeach\\Rates\\Drivers\\Frankfurter']),
    ]);

    Rates::get('USD');

    $fake->assertGotFromDriver('USD', 'AtoBeach\\Rates\\Drivers\\Fixer');
})->throws(AssertionFailedError::class, 'Expected base [USD] to be produced by [AtoBeach\\Rates\\Drivers\\Fixer]');

it('asserts that the chain fell back to a specific driver', function (): void {
    $fake = Rates::fake([
        'EUR' => Rate::make(['driver' => 'AtoBeach\\Rates\\Drivers\\EuropeanCentralBank']),
    ]);

    Rates::get('EUR');

    $fake->assertFellBackTo('AtoBeach\\Rates\\Drivers\\EuropeanCentralBank');
});

it('fails assertFellBackTo when no base was produced by the driver', function (): void {
    $fake = Rates::fake([
        'USD' => Rate::make(['driver' => 'AtoBeach\\Rates\\Drivers\\Frankfurter']),
    ]);

    Rates::get('USD');

    $fake->assertFellBackTo('AtoBeach\\Rates\\Drivers\\EuropeanCentralBank');
})->throws(AssertionFailedError::class, 'No base was produced by driver [AtoBeach\\Rates\\Drivers\\EuropeanCentralBank]');
