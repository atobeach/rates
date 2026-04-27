<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

use AtoBeach\Rates\Exceptions\ConversionException;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\ForwardsCalls;
use PHPUnit\Framework\Assert as PHPUnit;

class RatesFake
{
    use ForwardsCalls;

    /**
     * Bases that have been requested via get().
     *
     * @var string[]
     */
    protected array $fetched = [];

    /**
     * Map of base currency to the FQCN of the driver that "produced" the
     * faked rate.
     *
     * @var array<string, string>
     */
    protected array $lastDriverByBase = [];

    /**
     * Constructor.
     */
    public function __construct(
        protected RatesManager $manager,
        protected array $requests = [],
    ) {}

    /**
     * Forward missing method calls to the rates manager.
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->forwardCallTo($this->manager, $method, $parameters);
    }

    /**
     * Get a fake rate instance.
     */
    public function get(Currency|string|null $base = null): ?Rate
    {
        $base = $base instanceof Currency ? $base->value : ($base ?? 'USD');

        $this->fetched[] = $base;

        foreach ($this->requests as $baseRequest => $rate) {
            if (Str::is($baseRequest, $base)) {
                $rate->base = $base;
                $this->lastDriverByBase[$base] = $rate->driver !== '' ? $rate->driver : 'fake';

                return $rate;
            }
        }

        return null;
    }

    /**
     * Get the FQCN of the driver that last produced a faked rate.
     *
     * @return class-string|string|null
     */
    public function lastDriverFor(Currency|string $base): ?string
    {
        $base = $base instanceof Currency ? $base->value : $base;

        return $this->lastDriverByBase[$base] ?? null;
    }

    /**
     * Start a conversion using the faked rates.
     */
    public function convert(
        float|int|string $amount,
        Currency|string|null $from = null,
        Currency|string|null $to = null,
    ): Conversion|string {
        $rate = null;

        if ($from !== null) {
            $base = $from instanceof Currency ? $from->value : $from;
            $resolved = $this->get($base);

            if ($resolved === null) {
                throw ConversionException::fetchFailed($base);
            }

            $rate = $resolved;
        }

        $conversion = new Conversion($amount, $from, rate: $rate);

        return $to !== null ? $conversion->to($to) : $conversion;
    }

    /**
     * Assert that rates were fetched for the given base currency.
     *
     * Pass a string or Currency to match an exact base, or a Closure
     * (string $base): bool to match against any recorded base.
     */
    public function assertGot(Currency|string|Closure $base): void
    {
        if ($base instanceof Closure) {
            PHPUnit::assertNotEmpty(
                array_filter($this->fetched, $base),
                'No rates were fetched matching the given truth test.',
            );

            return;
        }

        $base = $base instanceof Currency ? $base->value : $base;

        PHPUnit::assertContains(
            $base,
            $this->fetched,
            "Rates were not fetched for base [{$base}].",
        );
    }

    /**
     * Assert that rates were not fetched for the given base currency.
     *
     * Pass a string or Currency to match an exact base, or a Closure
     * (string $base): bool to match against any recorded base.
     */
    public function assertNotGot(Currency|string|Closure $base): void
    {
        if ($base instanceof Closure) {
            PHPUnit::assertEmpty(
                array_filter($this->fetched, $base),
                'Rates were unexpectedly fetched matching the given truth test.',
            );

            return;
        }

        $base = $base instanceof Currency ? $base->value : $base;

        PHPUnit::assertNotContains(
            $base,
            $this->fetched,
            "Rates were unexpectedly fetched for base [{$base}].",
        );
    }

    /**
     * Assert that no rates were fetched at all.
     */
    public function assertNothingFetched(): void
    {
        PHPUnit::assertEmpty(
            $this->fetched,
            'Rates were unexpectedly fetched: '.implode(', ', $this->fetched),
        );
    }

    /**
     * Assert that the rate for the given base was produced by a specific driver.
     */
    public function assertGotFromDriver(Currency|string $base, string $driverClass): void
    {
        $base = $base instanceof Currency ? $base->value : $base;
        $actual = $this->lastDriverByBase[$base] ?? null;

        PHPUnit::assertSame(
            $driverClass,
            $actual,
            "Expected base [{$base}] to be produced by [{$driverClass}], got ".($actual ?? 'null').'.',
        );
    }

    /**
     * Assert that any base was produced by the given driver — useful for
     * verifying that the chain fell back to a specific driver.
     */
    public function assertFellBackTo(string $driverClass): void
    {
        PHPUnit::assertContains(
            $driverClass,
            $this->lastDriverByBase,
            "No base was produced by driver [{$driverClass}].",
        );
    }
}
