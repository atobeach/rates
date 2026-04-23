<?php

namespace AtoBeach\Rates;

interface Request
{
    /**
     * Get the base currency code.
     */
    public function getBase(): string;

    /**
     * Set the base currency code to resolve.
     */
    public function setBase(?string $base = null): static;

    /**
     * Get a header from the request.
     */
    public function getHeader(?string $key = null, string|array|null $default = null): string|array|null;
}
