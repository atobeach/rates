<?php

namespace AtoBeach\Rates;

use AtoBeach\Rates\Exceptions\ConversionException;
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
    public function get(Currency|string|null $base = null): Rate|bool
    {
        $base = $base instanceof Currency ? $base->value : ($base ?? 'USD');

        foreach ($this->requests as $baseRequest => $rate) {
            if (Str::is($baseRequest, $base)) {
                $rate->base = $base;

                return $rate;
            }
        }

        return false;
    }

    /**
     * Start a conversion using the faked rates.
     */
    public function convert(
        float|int|string $amount,
        Currency|string|null $from = null,
        Currency|string|null $to = null,
    ): Conversion|string {
        $rate = null;

        if ($from !== null) {
            $base = $from instanceof Currency ? $from->value : $from;
            $resolved = $this->get($base);

            if ($resolved === false) {
                throw ConversionException::fetchFailed($base);
            }

            $rate = $resolved;
        }

        $conversion = new Conversion($amount, $from, rate: $rate);

        return $to !== null ? $conversion->to($to) : $conversion;
    }
}
