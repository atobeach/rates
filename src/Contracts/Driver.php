<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Contracts;

use AtoBeach\Rates\Rate;

/**
 * The public driver contract.
 *
 * Custom drivers should typically extend the abstract Drivers\Driver
 * (or Drivers\HttpDriver) so they can plug into the template method
 * pattern around process() and hydrate(). Implement this interface
 * directly only when full control over rate resolution is required.
 */
interface Driver
{
    /**
     * Resolve the rate for the given base currency, or null when this
     * driver cannot produce one (so the manager can fall through to
     * the next driver in the chain).
     */
    public function get(string $base): ?Rate;

    /**
     * The unix timestamp until which this driver's rates are considered
     * fresh, or null when the freshness window is unknown.
     */
    public function freshUntil(): ?int;
}
