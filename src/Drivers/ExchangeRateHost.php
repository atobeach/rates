<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;

class ExchangeRateHost extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $key = config('rates.exchangerate_host.key');

        return "https://api.exchangerate.host/live?access_key={$key}&source={$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'exchangerate.host';
        $rate->source = 'exchangerate.host';
        $rate->timestamp = $data->timestamp;

        if ($data->timestamp) {
            $rate->date = date('Y-m-d', $data->timestamp);
        }

        $source = (string) $data->source;

        $rates = [];

        foreach ((array) ($data->quotes ?? []) as $pair => $value) {
            $rates[substr($pair, strlen($source))] = $value;
        }

        $rate->rates = $rates;

        return $rate;
    }
}
