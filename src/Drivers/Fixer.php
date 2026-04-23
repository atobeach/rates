<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;

class Fixer extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $key = config('rates.fixer.key');

        return "https://data.fixer.io/api/latest?access_key={$key}&base={$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'fixer';
        $rate->source = 'Fixer';
        $rate->date = $data->date;
        $rate->timestamp = $data->timestamp;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
