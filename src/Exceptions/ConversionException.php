<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Exceptions;

class ConversionException extends RatesException
{
    public static function missingRate(string $target, string $base): static
    {
        return new self("No exchange rate available for [{$target}] from base [{$base}].");
    }

    public static function missingSource(): static
    {
        return new static('No source currency specified. Call from() before to().');
    }

    public static function fetchFailed(string $base): static
    {
        return new static("Failed to fetch exchange rates for base [{$base}].");
    }

    public static function invalidAmount(string $amount): static
    {
        return new static("Invalid conversion amount [{$amount}].");
    }
}
