<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;

final class Config extends Driver
{
    protected const PROVIDER = 'config';

    /**
     * {@inheritDoc}
     */
    protected function process(string $base): ?Fluent
    {
        $rates = config("rates.config.bases.{$base}");

        if (! is_array($rates) || empty($rates)) {
            return null;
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
        $rate->source = config('rates.config.source');
        $rate->date = $data->date;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
