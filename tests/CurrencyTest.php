<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Tests;

use AtoBeach\Rates\Currency;

it('has the correct minor units for standard currencies', function (): void {
    expect(Currency::USD->minorUnits())->toBe(2);
    expect(Currency::EUR->minorUnits())->toBe(2);
    expect(Currency::GBP->minorUnits())->toBe(2);
});

it('has zero minor units for zero-decimal currencies', function (): void {
    expect(Currency::JPY->minorUnits())->toBe(0);
    expect(Currency::KRW->minorUnits())->toBe(0);
    expect(Currency::VND->minorUnits())->toBe(0);
});

it('has three minor units for three-decimal currencies', function (): void {
    expect(Currency::BHD->minorUnits())->toBe(3);
    expect(Currency::KWD->minorUnits())->toBe(3);
    expect(Currency::OMR->minorUnits())->toBe(3);
});

it('provides human-readable labels', function (): void {
    expect(Currency::EUR->label())->toBe('Euro');
    expect(Currency::USD->label())->toBe('US Dollar');
    expect(Currency::GBP->label())->toBe('British Pound');
    expect(Currency::JPY->label())->toBe('Japanese Yen');
});

it('can be created from string values', function (): void {
    expect(Currency::from('EUR'))->toBe(Currency::EUR);
    expect(Currency::from('USD'))->toBe(Currency::USD);
    expect(Currency::tryFrom('INVALID'))->toBeNull();
});

it('returns currency symbols', function (): void {
    expect(Currency::USD->symbol())->toBe('$');
    expect(Currency::EUR->symbol())->toBe('€');
    expect(Currency::GBP->symbol())->toBe('£');
    expect(Currency::JPY->symbol())->toBe('¥');
    expect(Currency::INR->symbol())->toBe('₹');
    expect(Currency::BRL->symbol())->toBe('R$');
});

it('falls back to the ISO code when no symbol is defined', function (): void {
    expect(Currency::AED->symbol())->toBe('AED');
});

it('formats amounts with the currency symbol', function (): void {
    expect(Currency::USD->format(1234.5))->toBe('$1,234.50');
    expect(Currency::EUR->format(99))->toBe('€99.00');
    expect(Currency::JPY->format(1234.5))->toBe('¥1,235');
    expect(Currency::SAR->format(1.2))->toBe('﷼1.20');
});

it('formats with a separator when symbol falls back to the ISO code', function (): void {
    expect(Currency::AED->format(1234.5))->toBe('AED 1,234.50');
});

it('resolves currency from an ISO 3166-1 alpha-2 country code', function (): void {
    expect(Currency::fromCountryCode('US'))->toBe(Currency::USD);
    expect(Currency::fromCountryCode('CA'))->toBe(Currency::CAD);
    expect(Currency::fromCountryCode('JP'))->toBe(Currency::JPY);
    expect(Currency::fromCountryCode('BR'))->toBe(Currency::BRL);
});

it('resolves country codes case-insensitively', function (): void {
    expect(Currency::fromCountryCode('us'))->toBe(Currency::USD);
    expect(Currency::fromCountryCode('Us'))->toBe(Currency::USD);
});

it('returns null for unknown country codes', function (): void {
    expect(Currency::fromCountryCode('XX'))->toBeNull();
    expect(Currency::fromCountryCode(''))->toBeNull();
});

it('maps every Eurozone country to EUR', function (): void {
    foreach (['AT', 'BE', 'DE', 'ES', 'FR', 'GR', 'IT', 'NL', 'PT', 'IE'] as $cc) {
        expect(Currency::fromCountryCode($cc))->toBe(Currency::EUR);
    }
});

it('maps the United Kingdom and crown dependencies to GBP', function (): void {
    expect(Currency::fromCountryCode('GB'))->toBe(Currency::GBP);
    expect(Currency::fromCountryCode('JE'))->toBe(Currency::GBP);
    expect(Currency::fromCountryCode('IM'))->toBe(Currency::GBP);
    expect(Currency::fromCountryCode('GG'))->toBe(Currency::GBP);
});

it('maps West African CFA franc countries to XOF', function (): void {
    foreach (['CI', 'BF', 'BJ', 'ML', 'NE', 'SN', 'TG', 'GW'] as $cc) {
        expect(Currency::fromCountryCode($cc))->toBe(Currency::XOF);
    }
});
