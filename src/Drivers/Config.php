<?php

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use AtoBeach\Rates\Request;
use Illuminate\Support\Fluent;

class Config extends Driver
{
    /**
     * {@inheritDoc}
     */
    protected function process(Request $request): Fluent|false
    {
        $base = $request->getBase();

        $rates = config("rates.config.bases.{$base}");

        if (! is_array($rates) || empty($rates)) {
            return false;
        }

        return new Fluent([
            'date' => config('rates.config.date'),
            'rates' => $rates,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'config';
        $rate->source = config('rates.config.source');
        $rate->date = $data->date;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
