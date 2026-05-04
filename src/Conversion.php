<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

use AtoBeach\Rates\Exceptions\ConversionException;
use Illuminate\Support\Str;

class Conversion
{
    /**
     * Internal scale used for intermediate bcmath calculations.
     *
     * Set high enough to preserve the full precision of IEEE 754 doubles
     * (which is what we receive from JSON-decoded API responses).
     */
    public const SCALE = 14;

    /**
     * The amount to convert, stored as a string for bcmath precision.
     */
    private string $amount;

    /**
     * Create a new conversion instance.
     */
    public function __construct(
        float|int|string $amount,
        private Currency|string|null $from = null,
        private ?Rate $rate = null,
    ) {
        $this->amount = self::normalizeNumber($amount);
    }

    /**
     * Round a bcmath string to the given number of decimal places.
     *
     * bcmath truncates by default — this implements half-up rounding
     * which is the standard for financial calculations.
     */
    public static function bcround(string $value, int $precision): string
    {
        $value = self::normalizeNumber($value);

        if ($precision < 0) {
            $precision = 0;
        }

        $negative = bccomp($value, '0', self::SCALE) === -1;
        $abs = $negative ? bcmul($value, '-1', self::SCALE) : $value;

        // Add 0.5 at the target precision to implement half-up rounding.
        // e.g. precision=2 → increment = 5 / 1000 = 0.005
        $denominator = bcpow('10', (string) ($precision + 1), 0);
        $roundingIncrement = bcdiv('5', $denominator, self::SCALE);

        $rounded = bcadd($abs, $roundingIncrement, $precision);

        if ($negative) {
            return bcmul($rounded, '-1', $precision);
        }

        return $rounded;
    }

    /**
     * Set the source currency.
     */
    public function from(Currency|string $currency): static
    {
        $this->from = $currency;

        return $this;
    }

    /**
     * Convert the amount to the target currency.
     *
     * Returns a string for maximum precision. Cast to (float) if you
     * need a numeric type, but be aware of IEEE 754 limitations.
     *
     * @param  int|null  $precision  Decimal places for rounding (defaults to the target currency's minor units).
     */
    public function to(Currency|string $currency, ?int $precision = null): string
    {
        $rate = $this->resolveRate();
        $source = $this->resolveSource();

        $target = $currency instanceof Currency ? $currency->value : Str::upper($currency);

        if ($source === $target) {
            return self::bcround($this->amount, $precision ?? $this->resolvePrecision($currency));
        }

        $rates = [
            $rate->base => 1.0,
            ...$rate->rates,
        ];

        if (! isset($rates[$target])) {
            throw ConversionException::missingRate($target, $rate->base);
        }

        if (! isset($rates[$source])) {
            throw ConversionException::missingRate($source, $rate->base);
        }

        $exchangeRate = $source === $rate->base
            ? (string) $rates[$target]
            : bcdiv((string) $rates[$target], (string) $rates[$source], self::SCALE);

        $result = bcmul($this->amount, $exchangeRate, self::SCALE);

        $precision ??= $this->resolvePrecision($currency);

        return self::bcround($result, $precision);
    }

    /**
     * Convert the amount to multiple target currencies in one call.
     *
     * Returns an associative array keyed by uppercase currency code.
     */
    public function toMany(array $currencies): array
    {
        $result = [];

        foreach ($currencies as $currency) {
            $key = $currency instanceof Currency ? $currency->value : Str::upper($currency);
            $result[$key] = $this->to($currency);
        }

        return $result;
    }

    /**
     * Normalize input to the plain decimal format expected by bcmath.
     */
    private static function normalizeNumber(float|int|string $value): string
    {
        if (is_float($value)) {
            if (! is_finite($value)) {
                throw ConversionException::invalidAmount((string) $value);
            }

            $value = (string) Str::of(sprintf('%.14F', $value))->rtrim('0')->rtrim('.');
        }

        $value = (string) Str::of((string) $value)->trim();

        if ($value === '') {
            throw ConversionException::invalidAmount($value);
        }

        if (str_starts_with($value, '+')) {
            $value = mb_substr($value, 1);
        }

        if (str_starts_with($value, '.')) {
            $value = '0'.$value;
        } elseif (str_starts_with($value, '-.')) {
            $value = '-0'.mb_substr($value, 1);
        }

        if (! preg_match('/^-?(?:\d+|\d+\.\d+)$/', $value)) {
            throw ConversionException::invalidAmount($value);
        }

        return $value === '-0' ? '0' : $value;
    }

    /**
     * Resolve the Rate instance needed for conversion.
     *
     * The result is cached on the instance so that multiple to()
     * calls on the same Conversion reuse the same rate data.
     */
    private function resolveRate(): Rate
    {
        if ($this->rate !== null) {
            return $this->rate;
        }

        if ($this->from === null) {
            throw ConversionException::missingSource();
        }

        $base = $this->conversionBase() ?? $this->resolveSource();

        $rate = app(RatesManager::class)->get($base);

        if ($rate === null) {
            throw ConversionException::fetchFailed($base);
        }

        return $this->rate = $rate;
    }

    /**
     * Resolve the source currency code for this conversion.
     */
    private function resolveSource(): string
    {
        if ($this->from === null) {
            throw ConversionException::missingSource();
        }

        return $this->from instanceof Currency ? $this->from->value : Str::upper($this->from);
    }

    /**
     * Get the configured canonical conversion base, if one is set.
     */
    private function conversionBase(): ?string
    {
        $base = config('rates.conversion.base');

        return is_string($base) && $base !== '' ? Str::upper($base) : null;
    }

    /**
     * Determine the rounding precision for the target currency.
     */
    private function resolvePrecision(Currency|string $currency): int
    {
        if ($currency instanceof Currency) {
            return $currency->minorUnits();
        }

        $enum = Currency::tryFrom(Str::upper($currency));

        return $enum?->minorUnits() ?? 2;
    }
}
