<?php

namespace AtoBeach\Rates;

use Illuminate\Http\Request as IlluminateRequest;

class RatesRequest extends IlluminateRequest implements Request
{
    /**
     * The base currency to resolve.
     */
    protected ?string $base;

    /**
     * Get the base currency code.
     */
    public function getBase(): string
    {
        if ($this->base) {
            return $this->base;
        }

        if ($this->isTesting()) {
            return $this->getTestingBase();
        }

        return $this->getDefaultBase();
    }

    /**
     * Set the base currency code to resolve.
     */
    public function setBase(?string $base = null): static
    {
        $this->base = $base;

        return $this;
    }

    /**
     * Get a header from the request.
     */
    public function getHeader(?string $key = null, string|array|null $default = null): string|array|null
    {
        return parent::header($key, $default);
    }

    /**
     * Determine if rates testing is enabled.
     */
    protected function isTesting(): bool
    {
        return config('rates.testing.enabled', true);
    }

    /**
     * Get the testing base currency code.
     */
    protected function getTestingBase(): string
    {
        return config('rates.testing.base', 'USD');
    }

    /**
     * Get the configured default base currency code.
     */
    protected function getDefaultBase(): string
    {
        return config('rates.base', 'USD');
    }
}
