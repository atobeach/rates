<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

class Fixer extends HttpDriver
{
    protected const PROVIDER = 'fixer';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $key = config('rates.fixer.key');

        return 'https://data.fixer.io/api/latest?'.http_build_query([
            'access_key' => (string) $key,
            'base' => $base,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        // Fixer always returns HTTP 200, signalling failure via
        // a "success" flag in the JSON body. When that's false,
        // return the unhydrated rate so fallback drivers run.
        if ($data->success === false) {
            Log::warning('[fixer] API request failed: '.$this->extractErrorInfo($data->error));

            return $rate;
        }

        if (! $this->matchesRequestedBase($rate, $data->base)) {
            return $rate;
        }

        $rate->source = 'Fixer';
        $rate->date = $data->date;
        $rate->timestamp = $data->timestamp;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
