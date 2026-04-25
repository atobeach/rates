<?php

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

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
        // exchangerate.host returns HTTP 200 for API errors, signalling
        // failure via a "success" flag. Return the unhydrated rate so
        // fallback drivers run, and log so auth/quota issues surface.
        if ($data->success === false) {
            $info = $data->error['info'] ?? $data->error['type'] ?? 'unknown error';
            Log::warning("[exchangerate.host] API request failed: {$info}");

            return $rate;
        }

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
