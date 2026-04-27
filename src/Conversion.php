<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

use AtoBeach\Rates\Exceptions\ConversionException;
use Illuminate\Support\Str;

final class Conversion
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
        $this->amount = (string) $amount;
    }

    /**
     * Round a bcmath string to the given number of decimal places.
     *
     * bcmath truncates by default — this implements half-up rounding
     * which is the standard for financial calculations.
     */
    public static function bcround(string $value, int $precision): string
    {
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

        $target = $currency instanceof Currency ? $currency->value : Str::upper($currency);

        if (! isset($rate->rates[$target])) {
            throw ConversionException::missingRate($target, $rate->base);
        }

        $exchangeRate = (string) $rate->rates[$target];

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

        $base = $this->from instanceof Currency ? $this->from->value : $this->from;

        $rate = app(RatesManager::class)->get($base);

        if ($rate === null) {
            throw ConversionException::fetchFailed($base);
        }

        return $this->rate = $rate;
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
