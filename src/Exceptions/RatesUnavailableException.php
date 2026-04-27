<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Exceptions;

final class RatesUnavailableException extends RatesException
{
    /**
     * Create a new exception for the given base currency.
     */
    public static function forBase(string $base): static
    {
        return new self("No driver in the chain produced rates for base [{$base}].");
    }
}
