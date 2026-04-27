<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Exceptions;

final class DriverDoesNotExistException extends RatesException
{
    /**
     * Create a new exception for the non-existent driver.
     */
    public static function forDriver(string $driver): static
    {
        return new self(
            "The rates driver [{$driver}] does not exist. Did you publish the configuration file?"
        );
    }
}
