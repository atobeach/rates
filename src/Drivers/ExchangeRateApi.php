<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;

class ExchangeRateApi extends HttpDriver
{
    protected const PROVIDER = 'exchangerate-api';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        if ($key = config('rates.exchange_rate_api.key')) {
            return 'https://v6.exchangerate-api.com/v6/'.rawurlencode((string) $key).'/latest/'.rawurlencode($base);
        }

        return 'https://open.er-api.com/v6/latest/'.rawurlencode($base);
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        if (! $this->matchesRequestedBase($rate, $data->base_code ?? $data->base)) {
            return $rate;
        }

        $rate->source = 'ExchangeRate-API';
        $rate->rates = (array) ($data->conversion_rates ?? $data->rates ?? []);
        $rate->timestamp = $data->time_last_update_unix;

        if ($data->time_last_update_unix) {
            $rate->date = date('Y-m-d', $data->time_last_update_unix);
        }

        return $rate;
    }
}
