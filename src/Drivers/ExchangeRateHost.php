<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

class ExchangeRateHost extends HttpDriver
{
    protected const PROVIDER = 'exchangerate.host';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $key = config('rates.exchangerate_host.key');

        return 'https://api.exchangerate.host/live?'.http_build_query([
            'access_key' => (string) $key,
            'source' => $base,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        // exchangerate.host returns HTTP 200 for API errors, signalling
        // failure via a "success" flag. Return the unhydrated rate so
        // fallback drivers run, and log so auth/quota issues surface.
        if ($data->success === false) {
            Log::warning('[exchangerate.host] API request failed: '.$this->extractErrorInfo($data->error));

            return $rate;
        }

        if (! $this->matchesRequestedBase($rate, $data->source, 'source')) {
            return $rate;
        }

        $rate->source = 'exchangerate.host';
        $rate->timestamp = $data->timestamp;

        if ($data->timestamp) {
            $rate->date = date('Y-m-d', $data->timestamp);
        }

        $rate->rates = $this->unpackPairQuotes((array) ($data->quotes ?? []), (string) $data->source);

        return $rate;
    }
}
