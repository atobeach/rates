<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Contracts\Updatable;
use AtoBeach\Rates\Conversion;
use AtoBeach\Rates\Rate;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;

class EuropeanCentralBank extends Driver implements Updatable
{
    protected const PROVIDER = 'ecb';

    /**
     * Get the unix timestamp until which ECB rates are considered fresh.
     *
     * The ECB publishes new reference rates around 16:00 CET on business
     * days. We add a 15-minute buffer and skip weekends. Public holidays
     * (Christmas, Easter, etc.) are not accounted for — in those cases
     * the cache will attempt a refresh that returns unchanged data, which
     * is harmless but unnecessary.
     */
    public function freshUntil(): ?int
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('CET'));
        $nextUpdate = $now->setTime(16, 15);

        if ($now >= $nextUpdate) {
            $nextUpdate = $nextUpdate->modify('+1 day');
        }

        // ECB does not publish on weekends.
        while ((int) $nextUpdate->format('N') >= 6) {
            $nextUpdate = $nextUpdate->modify('+1 day');
        }

        return $nextUpdate->getTimestamp();
    }

    /**
     * Update the European Central Bank reference file.
     */
    public function update(Command $command): void
    {
        $root = (string) Str::of($this->getDatabasePath())->dirname();

        @mkdir($root, recursive: true);

        $storage = Storage::build([
            'driver' => 'local',
            'root' => $root,
        ]);

        $path = $storage->path(
            (string) Str::of($this->getDatabasePath())->basename()
        );

        $temporaryPath = tempnam($root, 'rates-ecb-');

        throw_if(
            $temporaryPath === false,
            new RuntimeException('Failed to create a temporary European Central Bank reference file.')
        );

        $response = Http::withOptions(['sink' => $temporaryPath])->get(
            $this->getDatabaseUrl()
        );

        if ($response->failed()) {
            @unlink($temporaryPath);

            throw new RuntimeException('Failed to download European Central Bank reference file. Response: '.$response->body());
        }

        if (! @rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            throw new RuntimeException('Failed to replace European Central Bank reference file.');
        }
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

    /**
     * {@inheritdoc}
     */
    protected function process(string $base): ?Fluent
    {
        return rescue(function () use ($base) {
            $rates = $this->fetchRates();

            // ECB reference rates are always quoted against EUR. When a
            // different base is requested, convert the entire table
            // so rates remain consistent with the requested base.
            if ($base !== 'EUR') {
                if (! isset($rates['rates'][$base])) {
                    return null;
                }

                $rates['rates'] = $this->rebase($rates['rates'], $base);
            }

            return new Fluent($rates);
        });
    }

    /**
     * Fetch and parse the European Central Bank reference file.
     *
     * @throws Exception
     */
    protected function fetchRates(): array
    {
        $path = $this->getDatabasePath();

        if (! is_file($path)) {
            throw new Exception('European Central Bank reference file could not be found.');
        }

        $xml = $this->newReader($path);

        $cube = $xml->Cube->Cube;

        $date = (string) $cube['time'];

        $rates = ['EUR' => 1.0];

        foreach ($cube->Cube as $entry) {
            $rates[(string) $entry['currency']] = (float) $entry['rate'];
        }

        return [
            'date' => $date,
            'rates' => $rates,
        ];
    }

    /**
     * Rebase the rates against the given currency.
     *
     * Uses bcmath for the division to avoid floating-point precision
     * loss when converting the EUR-based reference table.
     */
    protected function rebase(array $rates, string $base): array
    {
        $rebased = [];

        $divisor = (string) $rates[$base];

        foreach ($rates as $code => $value) {
            $rebased[$code] = (float) bcdiv((string) $value, $divisor, Conversion::SCALE);
        }

        return $rebased;
    }

    /**
     * Get a new XML reader for the European Central Bank file.
     */
    protected function newReader(string $path): SimpleXMLElement
    {
        return simplexml_load_string(file_get_contents($path));
    }

    /**
     * Get the European Central Bank reference file path.
     */
    protected function getDatabasePath(): string
    {
        return config('rates.ecb.local.path', database_path('ecb/eurofxref-daily.xml'));
    }

    /**
     * Get the database URL to download.
     */
    protected function getDatabaseUrl(): string
    {
        return config(
            'rates.ecb.local.url',
            'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml',
        );
    }
}
