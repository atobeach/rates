<?php

namespace AtoBeach\Rates;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Rate implements Arrayable
{
    /**
     * The base currency used to retrieve the rates.
     */
    public string $base;

    /**
     * The driver used for retrieving the rates.
     */
    public string $driver;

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
     * Create a new rate instance.
     */
    public static function make(array $attributes = []): static
    {
        $instance = new static;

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
        $data = Arr::except(
            $this->toArray(), ['base', 'driver']
        );

        return empty(array_filter($data));
    }

    /**
     * Transform the instance to an array.
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
