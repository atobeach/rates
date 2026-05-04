<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

class ApilayerCurrencyData extends HttpDriver
{
    protected const PROVIDER = 'apilayer_currency_data';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        return 'https://api.apilayer.com/currency_data/live?'.http_build_query([
            'source' => $base,
        ], '', '&', PHP_QUERY_RFC3986);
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
            Log::warning('[apilayer_currency_data] API request failed: '.$this->extractErrorInfo($data->error, fallbackKey: 'message'));

            return $rate;
        }

        if (! $this->matchesRequestedBase($rate, $data->source, 'source')) {
            return $rate;
        }

        $rate->source = 'Apilayer Currency Data';
        $rate->timestamp = $data->timestamp;

        if ($data->timestamp) {
            $rate->date = gmdate('Y-m-d', $data->timestamp);
        }

        $rate->rates = $this->unpackPairQuotes((array) ($data->quotes ?? []), (string) $data->source);

        return $rate;
    }
}
