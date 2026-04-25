<?php

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

class ApilayerCurrencyData extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        return "https://api.apilayer.com/currency_data/live?source={$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function http(): PendingRequest
    {
        return parent::http()->withHeaders([
            'apikey' => (string) config('rates.apilayer_currency_data.key'),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        // Apilayer returns HTTP 200 for API errors, signalling failure
        // via a "success" flag. Return the unhydrated rate so fallback
        // drivers run, and log so auth/quota issues surface.
        if ($data->success === false) {
            $info = $data->error['info'] ?? $data->error['message'] ?? 'unknown error';
            Log::warning("[apilayer_currency_data] API request failed: {$info}");

            return $rate;
        }

        $rate->provider = 'apilayer_currency_data';
        $rate->source = 'Apilayer Currency Data';
        $rate->timestamp = $data->timestamp;

        if ($data->timestamp) {
            $rate->date = gmdate('Y-m-d', $data->timestamp);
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
