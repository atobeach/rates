<?php

namespace AtoBeach\Rates;

use Illuminate\Support\Str;
use Illuminate\Support\Traits\ForwardsCalls;

class RatesFake
{
    use ForwardsCalls;

    /**
     * Constructor.
     */
    public function __construct(
        protected RatesManager $manager,
        protected array $requests = [],
    ) {}

    /**
     * Forward missing method calls to the rates manager.
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->forwardCallTo($this->manager, $method, $parameters);
    }

    /**
     * Get a fake rate instance.
     */
    public function get(?string $base = null): Rate|bool
    {
        $base ??= 'USD';

        foreach ($this->requests as $baseRequest => $rate) {
            if (Str::is($baseRequest, $base)) {
                $rate->base = $base;

                return $rate;
            }
        }

        return false;
    }
}
