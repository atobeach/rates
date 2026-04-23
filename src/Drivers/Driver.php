<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;
use AtoBeach\Rates\Request;

abstract class Driver
{
    /**
     * The fallback driver.
     */
    protected ?Driver $fallback = null;

    /**
     * Append a fallback driver to the end of the chain.
     */
    public function fallback(Driver $handler): void
    {
        if (is_null($this->fallback)) {
            $this->fallback = $handler;
        } else {
            $this->fallback->fallback($handler);
        }
    }

    /**
     * Get a rate from the request.
     */
    public function get(Request $request): Rate|false
    {
        $data = $this->process($request);

        $rate = $this->makeRate();

        // Here we will ensure the rate data we received isn't empty.
        // Some rate providers will return empty JSON. We want to
        // avoid this, so we can call the next fallback driver.
        if ($data instanceof Fluent && ! $this->isEmpty($data)) {
            $rate = $this->hydrate($rate, $data);

            $rate->base = $request->getBase();
            $rate->driver = get_class($this);
        }

        if (! $rate->isEmpty()) {
            return $rate;
        }

        return $this->fallback ? $this->fallback->get($request) : false;
    }

    /**
     * Attempt to fetch and process the rate data from the driver.
     */
    abstract protected function process(Request $request): Fluent|false;

    /**
     * Hydrate the Rate object with the given rate data.
     */
    abstract protected function hydrate(Rate $rate, Fluent $data): Rate;

    /**
     * Create a new rate instance.
     */
    protected function makeRate(): Rate
    {
        return app(config('rates.rate', Rate::class));
    }

    /**
     * Determine if the given fluent data is not empty.
     */
    protected function isEmpty(Fluent $data): bool
    {
        return empty(array_filter($data->getAttributes()));
    }
}
