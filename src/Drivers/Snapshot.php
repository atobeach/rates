<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Rate;
use Illuminate\Support\Fluent;

final class Snapshot extends Driver
{
    protected const PROVIDER = 'snapshot';

    public function write(Rate $rate): void
    {
        $path = $this->path($rate->base);
        $dir = dirname($path);

        if (! is_dir($dir)) {
            mkdir($dir, 0o755, recursive: true);
        }

        file_put_contents($path, json_encode([
            'base' => $rate->base,
            'source' => $rate->source,
            'date' => $rate->date,
            'timestamp' => $rate->timestamp,
            'rates' => $rate->rates,
            'snapshotted_at' => time(),
        ], JSON_PRETTY_PRINT));
    }

    protected function process(string $base): ?Fluent
    {
        $path = $this->path($base);

        if (! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data)) {
            return null;
        }

        return new Fluent($data);
    }

    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->source = (string) ($data->source ?? 'Snapshot');
        $rate->date = is_string($data->date) ? $data->date : null;
        $rate->timestamp = is_int($data->timestamp) ? $data->timestamp : null;
        $rate->rates = (array) ($data->rates ?? []);

        return $rate;
    }

    protected function path(string $base): string
    {
        $dir = (string) config('rates.snapshot.path', storage_path('rates'));

        return mb_rtrim($dir, '/').'/'.$base.'.json';
    }
}
