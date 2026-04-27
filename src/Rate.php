<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use JsonSerializable;

final class Rate implements Arrayable, JsonSerializable
{
    use Macroable;

    /**
     * The base currency used to retrieve the rates.
     */
    public string $base = '';

    /**
     * The driver used for retrieving the rates.
     */
    public string $driver = '';

    /**
     * The provider's name (e.g. the upstream service).
     */
    public ?string $provider = null;

    /**
     * The source of the rates (e.g. "European Central Bank").
     */
    public ?string $source = null;

    /**
     * The date the rates are for (ISO 8601).
     */
    public ?string $date = null;

    /**
     * The unix timestamp the rates were last updated.
     */
    public ?int $timestamp = null;

    /**
     * The map of currency codes to their exchange rate.
     *
     * @var array<string, float>
     */
    public array $rates = [];

    /**
     * The unix timestamp when this rate was stored in cache.
     */
    public ?int $cachedAt = null;

    /**
     * The unix timestamp until which the rate data is considered fresh.
     */
    public ?int $freshUntil = null;

    /**
     * Whether this rate was served from cache.
     */
    public bool $fromCache = false;

    /**
     * Create a new rate instance.
     *
     * Snake-cased keys are normalised to camelCase. Unrecognised keys
     * are silently ignored.
     */
    public static function make(array $attributes = []): static
    {
        $instance = new self;

        foreach ($attributes as $key => $value) {
            $property = Str::camel($key);

            if (property_exists($instance, $property)) {
                $instance->{$property} = $value;
            }
        }

        return $instance;
    }

    /**
     * Determine if the rate is empty.
     */
    public function isEmpty(): bool
    {
        $data = Arr::except($this->toArray(), ['base', 'driver']);

        return empty(array_filter($data));
    }

    /**
     * Whether the rate data is considered fresh.
     */
    public function isFresh(): bool
    {
        if ($this->freshUntil === null) {
            return true;
        }

        return time() < $this->freshUntil;
    }

    /**
     * Whether the rate is stale but still usable (served from stale cache).
     */
    public function isStale(): bool
    {
        return $this->fromCache && ! $this->isFresh();
    }

    /**
     * Get the rate's last-updated time as a Carbon instance.
     *
     * Prefers the upstream timestamp, falling back to parsing the
     * ISO 8601 date when no timestamp is available.
     */
    public function updatedAt(): ?Carbon
    {
        if ($this->timestamp !== null) {
            return Carbon::createFromTimestamp($this->timestamp);
        }

        if ($this->date !== null) {
            return Carbon::parse($this->date);
        }

        return null;
    }

    /**
     * Get the exchange rate for a target currency.
     *
     * Returns null when the target isn't in the rate table.
     */
    public function rate(Currency|string $code): ?float
    {
        $code = $code instanceof Currency ? $code->value : Str::upper($code);

        return $this->rates[$code] ?? null;
    }

    /**
     * Start a conversion from this rate's base currency.
     *
     * When called with a target currency, returns the converted amount
     * directly. Without a target, returns a Conversion builder.
     */
    public function convert(float|int|string $amount, Currency|string|null $to = null): Conversion|string
    {
        $conversion = new Conversion($amount, $this->base, rate: $this);

        if ($to !== null) {
            return $conversion->to($to);
        }

        return $conversion;
    }

    /**
     * Convert an amount to multiple target currencies at once.
     */
    public function convertMany(float|int|string $amount, array $currencies): array
    {
        return (new Conversion($amount, $this->base, rate: $this))->toMany($currencies);
    }

    /**
     * Get the instance as an array.
     *
     * Cache metadata (cachedAt, freshUntil, fromCache) is intentionally
     * excluded — it's runtime state, not part of the rate's data.
     */
    public function toArray(): array
    {
        return [
            'base' => $this->base,
            'driver' => $this->driver,
            'provider' => $this->provider,
            'source' => $this->source,
            'date' => $this->date,
            'timestamp' => $this->timestamp,
            'rates' => $this->rates,
        ];
    }

    /**
     * Get the JSON serializable representation of the instance.
     */
    public function jsonSerialize(): mixed
    {
        return $this->toArray();
    }
}
