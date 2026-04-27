<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Events;

use AtoBeach\Rates\Rate;

final class RateResolved
{
    public function __construct(public Rate $rate) {}
}
