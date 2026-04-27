<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Listeners;

use AtoBeach\Rates\Drivers\Snapshot;
use AtoBeach\Rates\Events\RateResolved;

final class WriteSnapshot
{
    public function handle(RateResolved $event): void
    {
        if (! config('rates.snapshot.enabled', false)) {
            return;
        }

        // Don't snapshot the rate the snapshot driver itself just produced.
        if ($event->rate->driver === Snapshot::class) {
            return;
        }

        app(Snapshot::class)->write($event->rate);
    }
}
