<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Commands;

use AtoBeach\Rates\Facades\Rates;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class Refresh extends Command
{
    /**
     * The signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rates:refresh
        {bases?* : One or more base currency codes to refresh. Falls back to config("rates.bases").}
        {--if-empty : Only refresh bases not already in cache. Useful as a post-deploy or container-boot warmup.}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Re-fetch and cache rates for the configured bases.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $bases = $this->resolveBases();

        if ($bases === []) {
            $this->components->warn('No bases to refresh. Set "rates.bases" in config or pass bases as arguments.');

            return self::SUCCESS;
        }

        if ($this->option('if-empty')) {
            $bases = $this->filterMissing($bases);

            if ($bases === []) {
                $this->components->info('All configured bases are already cached. Nothing to refresh.');

                return self::SUCCESS;
            }
        }

        $failures = 0;

        foreach ($bases as $base) {
            $this->components->task($base, function () use ($base, &$failures): bool {
                if (Rates::refresh($base) !== null) {
                    return true;
                }

                $failures++;

                return false;
            });
        }

        $this->newLine();

        if ($failures > 0) {
            $this->components->error("{$failures} base(s) failed to refresh.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Filter the list down to bases not already cached.
     *
     * Skipped silently when caching is disabled — there's no cache
     * to consult, so every base is treated as missing.
     *
     * @param  array<int, string>  $bases
     * @return array<int, string>
     */
    protected function filterMissing(array $bases): array
    {
        if (! config('rates.cache.enabled', false)) {
            return $bases;
        }

        $store = $this->cacheStore();
        $prefix = (string) config('rates.cache.prefix', 'rates');

        return array_values(array_filter(
            $bases,
            fn (string $base): bool => ! $store->has("{$prefix}:{$base}"),
        ));
    }

    /**
     * Resolve the cache store used by the rates manager.
     */
    protected function cacheStore(): CacheRepository
    {
        return Cache::store(config('rates.cache.store'));
    }

    /**
     * Resolve the list of bases to refresh.
     *
     * @return array<int, string>
     */
    protected function resolveBases(): array
    {
        $args = (array) $this->argument('bases');

        if ($args !== []) {
            return $this->normalizeBases($args);
        }

        $configured = config('rates.bases');

        if (is_array($configured) && $configured !== []) {
            return $this->normalizeBases($configured);
        }

        $default = config('rates.base');

        return is_string($default) ? $this->normalizeBases([$default]) : [];
    }

    /**
     * Normalize base strings for cache-key consistency.
     *
     * @param  array<int, mixed>  $bases
     * @return array<int, string>
     */
    protected function normalizeBases(array $bases): array
    {
        return array_values(array_filter(
            array_map(
                fn (mixed $base): ?string => is_string($base) ? (string) Str::of($base)->trim()->upper() : null,
                $bases,
            ),
            fn (?string $base): bool => $base !== null && $base !== '',
        ));
    }
}
