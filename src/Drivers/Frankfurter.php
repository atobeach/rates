<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;

class Frankfurter extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        return "https://api.frankfurter.dev/v1/latest?from=$base";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'frankfurter';
        $rate->source = 'European Central Bank';
        $rate->date = $data->date;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
