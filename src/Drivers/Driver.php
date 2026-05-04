<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Drivers;

use AtoBeach\Rates\Contracts\Driver as DriverContract;
use AtoBeach\Rates\Rate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

abstract class Driver implements DriverContract
{
    /**
     * Short identifier for the upstream provider (e.g. 'frankfurter').
     *
     * Override on each concrete driver. Used to populate Rate::$provider.
     */
    protected const PROVIDER = null;

    /**
     * Fetch and process the rate data for the given base currency.
     */
    abstract protected function process(string $base): ?Fluent;

    /**
     * Hydrate the Rate object with the given rate data.
     */
    abstract protected function hydrate(Rate $rate, Fluent $data): Rate;

    /**
     * Get the unix timestamp until which this driver's rates are considered fresh.
     *
     * Returns null when the freshness window is unknown — the config
     * default TTL will be used instead.
     */
    public function freshUntil(): ?int
    {
        return null;
    }

    /**
     * Resolve the rate for the given base currency.
     *
     * This template method orchestrates {@see process()} and
     * {@see hydrate()}. Customise via those hooks, or implement
     * {@see DriverContract} directly for full control. Returns null
     * when this driver cannot produce a rate (so the manager can
     * fall through to the next driver in the chain).
     */
    public function get(string $base): ?Rate
    {
        $rate = $this->makeRate();
        $rate->base = $base;
        $rate->driver = static::class;

        $data = $this->process($base);

        // Some providers return empty JSON; treat that as a miss so the
        // manager can fall through to the next driver in the chain.
        if ($data instanceof Fluent && ! $this->isEmpty($data)) {
            $rate = $this->hydrate($rate, $data);
        }

        if ($rate->isEmpty()) {
            return null;
        }

        $rate->provider = static::PROVIDER;

        return $rate;
    }

    /**
     * Create a new rate instance.
     */
    protected function makeRate(): Rate
    {
        return app(config('rates.rate', Rate::class));
    }

    /**
     * Determine if the given fluent data is empty.
     */
    protected function isEmpty(Fluent $data): bool
    {
        return empty(array_filter($data->getAttributes()));
    }

    /**
     * Extract a human-readable failure message from an upstream error payload.
     *
     * Several providers (Fixer, CurrencyLayer, exchangerate.host, Apilayer)
     * return HTTP 200 with `{ "success": false, "error": {...} }` instead
     * of a real HTTP error.
     */
    protected function extractErrorInfo(mixed $error, string $infoKey = 'info', string $fallbackKey = 'type'): string
    {
        if (! is_array($error)) {
            return 'unknown error';
        }

        return (string) ($error[$infoKey] ?? $error[$fallbackKey] ?? 'unknown error');
    }

    /**
     * Convert a "{source}{target}" pair map (e.g. "USDEUR") into a
     * {target} → rate map.
     */
    protected function unpackPairQuotes(array $quotes, string $source): array
    {
        $rates = [];

        foreach ($quotes as $pair => $value) {
            $rates[mb_substr((string) $pair, mb_strlen($source))] = $value;
        }

        return $rates;
    }

    /**
     * Ensure the upstream response is quoted against the requested base.
     */
    protected function matchesRequestedBase(Rate $rate, mixed $actual, string $field = 'base'): bool
    {
        if (! is_string($actual)) {
            return true;
        }

        $actual = (string) Str::of($actual)->trim()->upper();

        if ($actual === '') {
            return true;
        }

        if ($actual === $rate->base) {
            return true;
        }

        $provider = static::PROVIDER ?? static::class;

        Log::warning("[{$provider}] Response {$field} ({$actual}) differs from requested base ({$rate->base}); ignoring response.");

        return false;
    }
}
