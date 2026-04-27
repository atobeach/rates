<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;

final class OpenExchangeRates extends HttpDriver
{
    protected const PROVIDER = 'openexchangerates';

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
        $rate->source = 'Open Exchange Rates';
        $rate->timestamp = $data->timestamp;
        $rate->rates = (array) ($data->rates ?? []);

        if ($data->timestamp) {
            $rate->date = gmdate('Y-m-d', $data->timestamp);
        }

        // Free-tier Open Exchange Rates keys always return USD regardless of
        // the requested base. Align the Rate with the response's actual base
        // and log so the caller knows their requested base was ignored.
        if ($data->base && $data->base !== $rate->base) {
            Log::warning("[openexchangerates] Response base ({$data->base}) differs from requested base ({$rate->base}); upgrade plan to change base.");

            $rate->base = $data->base;
        }

        return $rate;
    }
}
