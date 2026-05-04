<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;

class OpenExchangeRates extends HttpDriver
{
    protected const PROVIDER = 'openexchangerates';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        $appId = config('rates.openexchangerates.app_id');

        return 'https://openexchangerates.org/api/latest.json?'.http_build_query([
            'app_id' => (string) $appId,
            'base' => $base,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        if (! $this->matchesRequestedBase($rate, $data->base)) {
            return $rate;
        }

        $rate->source = 'Open Exchange Rates';
        $rate->timestamp = $data->timestamp;
        $rate->rates = (array) ($data->rates ?? []);

        if ($data->timestamp) {
            $rate->date = gmdate('Y-m-d', $data->timestamp);
        }

        return $rate;
    }
}
