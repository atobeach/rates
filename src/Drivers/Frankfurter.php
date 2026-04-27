<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;

final class Frankfurter extends HttpDriver
{
    protected const PROVIDER = 'frankfurter';

    /**
     * {@inheritdoc}
     */
    public function url(string $base): string
    {
        return "https://api.frankfurter.dev/v1/latest?from={$base}";
    }

    /**
     * {@inheritdoc}
     */
    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->source = 'European Central Bank';
        $rate->date = $data->date;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }
}
