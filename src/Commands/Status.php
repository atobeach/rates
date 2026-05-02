<?php

declare(strict_types=1);

namespace AtoBeach\Rates\Commands;

use AtoBeach\Rates\Rate;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

final class Status extends Command
{
    /**
     * The signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rates:status
        {bases?* : Bases to inspect. Defaults to config("rates.bases").}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Display the cache state for each configured base currency.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $bases = $this->resolveBases();

        if ($bases === []) {
            $this->components->warn('No bases configured. Set "rates.bases" in config.');

            return self::SUCCESS;
        }

        if (! config('rates.cache.enabled', false)) {
            $this->components->warn('Caching is disabled — no state to report.');

            return self::SUCCESS;
        }

        $store = Cache::store(config('rates.cache.store'));
        $prefix = (string) config('rates.cache.prefix', 'rates');

        $rows = [];

        foreach ($bases as $base) {
            $cached = $store->get("{$prefix}:{$base}");

            if (! $cached instanceof Rate) {
                $rows[] = [$base, 'missing', '—', '—', '—', '—'];

                continue;
            }

            $rows[] = [
                $base,
                $cached->isFresh() ? 'fresh' : 'stale',
                $cached->driver !== '' ? class_basename($cached->driver) : '—',
                $cached->source ?? '—',
                $cached->cachedAt ? Carbon::createFromTimestamp($cached->cachedAt)->diffForHumans() : '—',
                $cached->freshUntil ? Carbon::createFromTimestamp($cached->freshUntil)->diffForHumans() : '—',
            ];
        }

        $this->table(['Base', 'State', 'Driver', 'Source', 'Cached', 'Fresh until'], $rows);

        return self::SUCCESS;
    }

    /**
     * Resolve the list of bases to inspect.
     *
     * @return array<int, string>
     */
    protected function resolveBases(): array
    {
        $args = (array) $this->argument('bases');

        if ($args !== []) {
            return array_values(array_map('strtoupper', $args));
        }

        $configured = config('rates.bases');

        return is_array($configured) ? array_values(array_filter($configured, 'is_string')) : [];
    }
}
