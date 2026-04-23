<?php

namespace AtoBeach\Rates\Exceptions;

class DriverDoesNotExistException extends RatesException
{
    /**
     * Create a new exception for the non-existent driver.
     */
    public static function forDriver(string $driver): static
    {
        return new static(
            "The rates driver [$driver] does not exist. Did you publish the configuration file?"
        );
    }
}
