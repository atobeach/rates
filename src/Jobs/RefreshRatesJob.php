<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Jobs;

use AtoBeach\Rates\Facades\Rates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class RefreshRatesJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public string $base) {}

    public function handle(): void
    {
        Rates::refresh($this->base);
    }

    public function uniqueId(): string
    {
        return $this->base;
    }
}
