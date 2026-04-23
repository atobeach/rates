<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;

class ExchangeRateApi extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        if ($key = config('rates.exchange_rate_api.key')) {
            return "https://v6.exchangerate-api.com/v6/{$key}/latest/{$base}";
        }

        return "https://open.er-api.com/v6/latest/{$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->provider = 'exchangerate-api';
        $rate->source = 'ExchangeRate-API';
        $rate->rates = (array) ($data->conversion_rates ?? $data->rates ?? []);
        $rate->timestamp = $data->time_last_update_unix;

        if ($data->time_last_update_unix) {
            $rate->date = date('Y-m-d', $data->time_last_update_unix);
        }

        return $rate;
    }
}
