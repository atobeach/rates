<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;

class OpenExchangeRates extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $appId = config('rates.openexchangerates.app_id');

        return "https://openexchangerates.org/api/latest.json?app_id={$appId}&base={$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'openexchangerates';
        $rate->source = 'Open Exchange Rates';
        $rate->timestamp = $data->timestamp;
        $rate->rates = (array) ($data->rates ?? []);

        if ($data->timestamp) {
            $rate->date = date('Y-m-d', $data->timestamp);
        }

        return $rate;
    }
}
