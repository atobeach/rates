<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;

class Frankfurter extends HttpDriver
{
    protected const PROVIDER = 'frankfurter';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        return 'https://api.frankfurter.dev/v1/latest?'.http_build_query([
            'from' => $base,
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

        $rate->source = 'European Central Bank';
        $rate->date = $data->date;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
