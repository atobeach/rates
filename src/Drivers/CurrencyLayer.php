<?php

namespace AtoBeach\Rates\Drivers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;

class CurrencyLayer extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $key = config('rates.currencylayer.key');

        return "https://api.currencylayer.com/live?access_key={$key}&source={$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        // CurrencyLayer returns HTTP 200 for API errors, signalling failure
        // via a "success" flag. Return the unhydrated rate so fallback
        // drivers run, and log so auth/quota issues surface.
        if ($data->success === false) {
            $info = $data->error['info'] ?? $data->error['type'] ?? 'unknown error';
            Log::warning("[currencylayer] API request failed: {$info}");

            return $rate;
        }

        $rate->provider = 'currencylayer';
        $rate->source = 'CurrencyLayer';
        $rate->timestamp = $data->timestamp;

        if ($data->timestamp) {
            $rate->date = date('Y-m-d', $data->timestamp);
        }

        // CurrencyLayer returns quotes as "{source}{target}" keys (e.g. "USDEUR").
        $source = (string) $data->source;

        $rates = [];

        foreach ((array) ($data->quotes ?? []) as $pair => $value) {
            $rates[substr($pair, strlen($source))] = $value;
        }

        $rate->rates = $rates;

        return $rate;
    }
}
