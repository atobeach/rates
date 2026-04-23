<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use AtoBeach\Rates\Rate;

class FawazAhmed extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $code = strtolower($base);

        return "https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/{$code}.json";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'fawazahmed';
        $rate->source = 'Fawaz Ahmed Currency API';
        $rate->date = $data->date;

        $attributes = $data->getAttributes();

        $key = array_key_first(array_diff_key($attributes, ['date' => true]));

        $rates = [];

        foreach ((array) ($attributes[$key] ?? []) as $code => $value) {
            $rates[Str::upper($code)] = $value;
        }

        $rate->rates = $rates;

        return $rate;
    }
}
