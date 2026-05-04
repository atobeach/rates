<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

class FawazAhmed extends HttpDriver
{
    protected const PROVIDER = 'fawazahmed';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $code = rawurlencode(Str::lower($base));

        return "https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/{$code}.json";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->source = 'Fawaz Ahmed Currency API';
        $rate->date = $data->date;

        $key = Str::lower($rate->base);

        $rates = [];

        foreach ((array) ($data->{$key} ?? []) as $code => $value) {
            $rates[Str::upper($code)] = $value;
        }

        $rate->rates = $rates;

        return $rate;
    }
}
