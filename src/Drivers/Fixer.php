<?php

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

class Fixer extends HttpDriver
{
    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $key = config('rates.fixer.key');

        return "https://data.fixer.io/api/latest?access_key={$key}&base={$base}";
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
            $info = $data->error['info'] ?? $data->error['type'] ?? 'unknown error';
            Log::warning("[fixer] API request failed: {$info}");

            return $rate;
        }

        $rate->provider = 'fixer';
        $rate->source = 'Fixer';
        $rate->date = $data->date;
        $rate->timestamp = $data->timestamp;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
